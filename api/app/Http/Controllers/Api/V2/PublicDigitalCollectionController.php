<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\Catalog;
use App\Models\CatalogFile;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PublicDigitalCollectionController extends Controller
{
    /**
     * Halaman awal Layanan Koleksi Digital:
     * format file tersedia, koleksi unggulan, populer, dan terbaru (hanya yg punya konten digital).
     */
    public function home(): JsonResponse
    {
        $payload = Cache::remember('public_digital_collection_home_v1', 120, function () {
            $formats = CatalogFile::query()
                ->where('IsPublish', true)
                ->whereNotNull('FileType')
                ->select('FileType')
                ->distinct()
                ->orderBy('FileType')
                ->pluck('FileType')
                ->filter()
                ->values();

            $baseColumns = [
                'ID', 'BIBID', 'Title', 'Author', 'Publisher',
                'PublishLocation', 'PublishYear', 'CoverURL',
            ];

            $latest = $this->baseDigitalCatalogQuery()
                ->orderByDesc('ID')
                ->limit(10)
                ->get($baseColumns)
                ->map(fn (Catalog $c) => $this->formatSummary($c));

            $popular = $this->baseDigitalCatalogQuery()
                ->withCount(['digitalFiles as published_files_count' => fn (Builder $q) => $q->where('IsPublish', true)])
                ->orderByDesc('published_files_count')
                ->orderByDesc('ID')
                ->limit(10)
                ->get($baseColumns)
                ->map(fn (Catalog $c) => $this->formatSummary($c));

            $featured = $this->baseDigitalCatalogQuery()
                ->orderBy('Title')
                ->limit(10)
                ->get($baseColumns)
                ->map(fn (Catalog $c) => $this->formatSummary($c));

            return [
                'formats' => $formats,
                'latest' => $latest,
                'popular' => $popular,
                'featured' => $featured,
            ];
        });

        return ApiResponse::success($payload);
    }

    /**
     * Pencarian Sederhana & Pencarian Lanjutan Layanan Koleksi Digital.
     */
    public function search(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 10), 1), 50);
        $q = trim((string) $request->query('q', ''));
        $ruas = trim((string) $request->query('ruas', 'Judul'));
        $format = trim((string) $request->query('format', ''));

        $query = $this->baseDigitalCatalogQuery();

        if ($format !== '' && $format !== 'Semua Format File') {
            $query->whereHas('digitalFiles', function (Builder $sub) use ($format) {
                $sub->where('IsPublish', true)->where('FileType', $format);
            });
        }

        if ($q !== '') {
            $this->applyFieldFilter($query, $ruas, $q, 'di dalam', 'and');
        }

        // Pencarian lanjutan multi-kriteria (JSON array of { op, q, ruas, match })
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

        // Facet filters ("Lebih Spesifik")
        $facetMap = [
            'fAuthor' => 'Author',
            'fPublisher' => 'Publisher',
            'fPublishLoc' => 'PublishLocation',
            'fPublishYear' => 'PublishYear',
            'fSubject' => 'Subject',
        ];
        foreach ($facetMap as $param => $col) {
            $val = trim((string) $request->query($param, ''));
            if ($val !== '') {
                $query->where($col, $val);
            }
        }

        $facetCacheKey = 'dc_facets_v1_' . md5((string) $request->getQueryString());
        $facets = Cache::remember($facetCacheKey, 60, fn () => $this->computeFacets(clone $query));

        $paginator = $query
            ->with(['digitalFiles' => fn ($f) => $f->where('IsPublish', true)->orderBy('ID')])
            ->orderByDesc('ID')
            ->paginate($perPage, [
                'ID', 'BIBID', 'Title', 'Author', 'Publisher', 'PublishLocation',
                'PublishYear', 'Subject', 'ISBN', 'ISSN', 'CallNumber', 'CoverURL',
            ]);

        $paginator->getCollection()->transform(function (Catalog $c) {
            return [
                ...$this->formatSummary($c),
                'isbn' => $c->ISBN,
                'issn' => $c->ISSN,
                'call_number' => $c->CallNumber,
                'subject' => $c->Subject,
                'files' => $c->digitalFiles->map(fn (CatalogFile $f) => [
                    'id' => $f->ID,
                    'file_name' => $f->FileName,
                    'file_url' => $f->FileURL,
                    'file_type' => $f->FileType,
                    'file_size' => $f->FileSize,
                ])->values(),
            ];
        });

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

    /**
     * Browse bertingkat (Author, Subject, Publisher, PublishLocation, PublishYear).
     */
    public function browse(Request $request): JsonResponse
    {
        $tag = trim((string) $request->query('tag', 'Author'));
        $allowedTags = [
            'Author' => 'Author',
            'Subject' => 'Subject',
            'Publisher' => 'Publisher',
            'PublishLocation' => 'PublishLocation',
            'PublishYear' => 'PublishYear',
        ];
        $column = $allowedTags[$tag] ?? 'Author';
        $prefix = trim((string) $request->query('prefix', ''));

        $query = $this->baseDigitalCatalogQuery()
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

    private function baseDigitalCatalogQuery(): Builder
    {
        return Catalog::query()
            ->where('IsOPAC', true)
            ->whereHas('digitalFiles', fn (Builder $q) => $q->where('IsPublish', true));
    }

    private function applyFieldFilter(
        Builder $query,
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
            'Judul' => ['Title'],
            'Pengarang' => ['Author'],
            'Penerbitan' => ['Publisher', 'PublishLocation'],
            'Subyek' => ['Subject'],
            'Nomor Panggil' => ['CallNumber'],
            'ISBN' => ['ISBN'],
            'ISSN' => ['ISSN'],
            default => ['Title', 'Author', 'Publisher', 'Subject', 'ISBN', 'CallNumber'],
        };

        $method = $op === 'atau' ? 'orWhere' : 'where';
        $isNot = $op === 'selain';

        $query->{$method}(function (Builder $sub) use ($cols, $likeOp, $pattern, $isNot) {
            foreach ($cols as $idx => $col) {
                if ($isNot) {
                    $sub->where(function (Builder $n) use ($col, $likeOp, $pattern) {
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
    private function computeFacets(Builder $baseQuery): array
    {
        $facetCols = [
            'authors' => 'Author',
            'publishers' => 'Publisher',
            'publish_locations' => 'PublishLocation',
            'publish_years' => 'PublishYear',
            'subjects' => 'Subject',
        ];

        $result = ['languages' => []];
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

    /**
     * @return array<string, mixed>
     */
    private function formatSummary(Catalog $c): array
    {
        return [
            'id' => $c->ID,
            'bibid' => $c->BIBID,
            'title' => $c->Title,
            'author' => $c->Author,
            'publisher' => $c->Publisher,
            'publish_location' => $c->PublishLocation,
            'publish_year' => $c->PublishYear,
            'worksheet_name' => $c->WorksheetName ?? 'Monograf',
            'cover_url' => $c->CoverURL,
        ];
    }
}
