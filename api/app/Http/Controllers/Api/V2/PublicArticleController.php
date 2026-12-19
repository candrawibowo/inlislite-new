<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\Catalog;
use App\Models\CatalogArticle;
use App\Models\CatalogFile;
use App\Support\ApiResponse;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PublicArticleController extends Controller
{
    public function search(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 10), 1), 50);
        $q = trim((string) $request->query('q', ''));
        $ruas = trim((string) $request->query('ruas', 'Judul'));
        $catalogId = (int) $request->query('catalog_id', 0);

        $query = $this->baseArticleQuery();

        if ($catalogId > 0) {
            $query->where('catalog_articles.Catalog_id', $catalogId);
        }

        if ($q !== '') {
            $this->applyFieldFilter($query, $ruas, $q, 'di dalam', 'and');
        }

        $criteriaRaw = $request->query('criteria');
        if (is_string($criteriaRaw) && $criteriaRaw !== '') {
            $criteria = json_decode($criteriaRaw, true);
            if (is_array($criteria)) {
                foreach ($criteria as $idx => $row) {
                    $term = trim((string) ($row['q'] ?? ''));
                    if ($term === '') {
                        continue;
                    }
                    $field = (string) ($row['ruas'] ?? 'Judul');
                    $match = (string) ($row['match'] ?? 'di dalam');
                    $op = $idx === 0 ? 'and' : (string) ($row['op'] ?? 'dan');
                    $this->applyFieldFilter($query, $field, $term, $match, $op);
                }
            }
        }

        $facetMap = [
            'fAuthor' => 'catalog_articles.Author',
            'fSubject' => 'catalog_articles.Subject',
            'fPublishYear' => 'catalog_articles.PublishYear',
            'fPublisher' => 'catalogs.Publisher',
            'fPublishLoc' => 'catalogs.PublishLocation',
        ];
        foreach ($facetMap as $param => $col) {
            $val = trim((string) $request->query($param, ''));
            if ($val !== '') {
                $query->where($col, $val);
            }
        }

        $facetCacheKey = 'art_facets_v1_' . md5((string) $request->getQueryString());
        $facets = Cache::remember($facetCacheKey, 60, fn () => $this->computeFacets(clone $query));

        $paginator = $query
            ->orderByDesc('catalog_articles.ID')
            ->paginate($perPage, [
                'catalog_articles.ID as id',
                'catalog_articles.Catalog_id as catalog_id',
                'catalog_articles.Title as title',
                'catalog_articles.Author as author',
                'catalog_articles.Subject as subject',
                'catalog_articles.Pages as pages',
                'catalog_articles.PublishYear as publish_year',
                'catalog_articles.Abstract as abstract',
                'catalogs.Title as catalog_title',
                'catalogs.BIBID as bibid',
                'catalogs.Publisher as publisher',
                'catalogs.PublishLocation as publish_location',
                'catalogs.CoverURL as cover_url',
            ]);

        return ApiResponse::success([
            'items' => $paginator->items(),
            'meta' => [
                'page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'total_pages' => $paginator->lastPage(),
            ],
            'facets' => $facets,
        ]);
    }

    public function browse(Request $request): JsonResponse
    {
        $tag = trim((string) $request->query('tag', 'Author'));
        $allowedTags = [
            'Author' => 'catalog_articles.Author',
            'Subject' => 'catalog_articles.Subject',
            'PublishYear' => 'catalog_articles.PublishYear',
            'Publisher' => 'catalogs.Publisher',
            'PublishLocation' => 'catalogs.PublishLocation',
        ];
        $column = $allowedTags[$tag] ?? 'catalog_articles.Author';
        $prefix = trim((string) $request->query('prefix', ''));

        $query = $this->baseArticleQuery()
            ->whereNotNull($column)
            ->where($column, '!=', '');

        if ($prefix !== '') {
            $likeOp = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where($column, $likeOp, $prefix . '%');
        }

        $items = $query
            ->select($column . ' as label', DB::raw('COUNT(*) as total'))
            ->groupBy($column)
            ->orderByDesc('total')
            ->limit(100)
            ->get();

        return ApiResponse::success([
            'tag' => $tag,
            'items' => $items,
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $article = CatalogArticle::where('ID', $id)->first();
        if (! $article) {
            return ApiResponse::error('ARTICLE_NOT_FOUND', 'Data artikel tidak ditemukan.', 404);
        }

        $catalog = Catalog::where('ID', $article->Catalog_id)->first([
            'ID', 'BIBID', 'Title', 'Author', 'Publisher', 'PublishLocation',
            'PublishYear', 'CallNumber', 'CoverURL', 'MarcTags',
        ]);

        $digitalFiles = $catalog
            ? CatalogFile::where('Catalog_id', $catalog->ID)
                ->where('IsPublish', true)
                ->orderBy('ID')
                ->get(['ID', 'FileName', 'FileURL', 'FileType', 'FileSize'])
                ->map(fn (CatalogFile $f) => [
                    'id' => $f->ID,
                    'file_name' => $f->FileName,
                    'file_url' => $f->FileURL,
                    'file_type' => $f->FileType,
                    'file_size' => $f->FileSize,
                ])
                ->values()
            : [];

        return ApiResponse::success([
            'id' => $article->ID,
            'catalog_id' => $article->Catalog_id,
            'title' => $article->Title,
            'author' => $article->Author,
            'subject' => $article->Subject,
            'pages' => $article->Pages,
            'publish_year' => $article->PublishYear,
            'abstract' => $article->Abstract,
            'created_at' => $article->CreateDate?->format('Y-m-d'),
            'catalog' => $catalog ? [
                'id' => $catalog->ID,
                'bibid' => $catalog->BIBID,
                'title' => $catalog->Title,
                'publisher' => $catalog->Publisher,
                'publish_location' => $catalog->PublishLocation,
                'publish_year' => $catalog->PublishYear,
                'call_number' => $catalog->CallNumber,
                'cover_url' => $catalog->CoverURL,
                'marc_tags' => $catalog->MarcTags ?? [],
            ] : null,
            'digital_files' => $digitalFiles,
        ]);
    }

    private function baseArticleQuery(): QueryBuilder
    {
        return DB::table('catalog_articles')
            ->join('catalogs', 'catalogs.ID', '=', 'catalog_articles.Catalog_id')
            ->where('catalogs.IsOPAC', true);
    }

    private function applyFieldFilter(
        QueryBuilder $query,
        string $ruas,
        string $term,
        string $match,
        string $op
    ): void {
        $likeOp = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $pattern = match ($match) {
            'di awal' => $term . '%',
            'di akhir' => '%' . $term,
            default => '%' . $term . '%',
        };

        $cols = match ($ruas) {
            'Judul' => ['catalog_articles.Title'],
            'Pengarang' => ['catalog_articles.Author'],
            'Subyek' => ['catalog_articles.Subject'],
            default => [
                'catalog_articles.Title',
                'catalog_articles.Author',
                'catalog_articles.Subject',
                'catalog_articles.Abstract',
                'catalogs.Title',
            ],
        };

        $method = $op === 'atau' ? 'orWhere' : 'where';
        $isNot = $op === 'selain';

        $query->{$method}(function (QueryBuilder $sub) use ($cols, $likeOp, $pattern, $isNot) {
            foreach ($cols as $idx => $col) {
                if ($isNot) {
                    $sub->where(function (QueryBuilder $n) use ($col, $likeOp, $pattern) {
                        $n->whereNull($col)->orWhere($col, 'not ' . $likeOp, $pattern);
                    });
                } elseif ($idx === 0) {
                    $sub->where($col, $likeOp, $pattern);
                } else {
                    $sub->orWhere($col, $likeOp, $pattern);
                }
            }
        });
    }

    /**
     * @return array<string, array<int, array{label: string, total: int}>>
     */
    private function computeFacets(QueryBuilder $baseQuery): array
    {
        $facetCols = [
            'authors' => 'catalog_articles.Author',
            'subjects' => 'catalog_articles.Subject',
            'publish_years' => 'catalog_articles.PublishYear',
            'publishers' => 'catalogs.Publisher',
            'publish_locations' => 'catalogs.PublishLocation',
        ];

        $result = [];
        foreach ($facetCols as $key => $col) {
            $result[$key] = (clone $baseQuery)
                ->whereNotNull($col)
                ->where($col, '!=', '')
                ->select($col . ' as label', DB::raw('COUNT(*) as total'))
                ->groupBy($col)
                ->orderByDesc('total')
                ->limit(15)
                ->get()
                ->map(fn ($r) => ['label' => (string) $r->label, 'total' => (int) $r->total])
                ->all();
        }

        return $result;
    }
}
