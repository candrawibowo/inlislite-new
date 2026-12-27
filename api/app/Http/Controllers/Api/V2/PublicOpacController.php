<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\Catalog;
use App\Models\Collection;
use App\Models\SearchHistory;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PublicOpacController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 12), 6), 48);
        $page = max((int) $request->integer('page', 1), 1);
        $search = trim((string) $request->query('search', ''));
        $field = (string) $request->query('field', 'all');
        $category = trim((string) $request->query('category', ''));
        $year = trim((string) $request->query('year', ''));
        $authorFilter = trim((string) $request->query('author', ''));
        $subjectFilter = trim((string) $request->query('subject', ''));
        $publisherFilter = trim((string) $request->query('publisher', ''));
        $locationFilter = trim((string) $request->query('publish_location', ''));
        $alphaFilter = trim((string) $request->query('alpha', ''));
        $rulesJson = (string) $request->query('rules', '');
        $availableOnly = $request->boolean('available_only');
        $sort = (string) $request->query('sort', 'popular');
        $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        $isDefaultListing = $search === ''
            && $category === ''
            && $year === ''
            && $authorFilter === ''
            && $subjectFilter === ''
            && $publisherFilter === ''
            && $locationFilter === ''
            && $alphaFilter === ''
            && $rulesJson === ''
            && ! $availableOnly
            && $sort === 'popular'
            && $page === 1
            && $perPage === 12;

        if ($isDefaultListing) {
            $cached = Cache::get('public_opac_default_page_1_v1');
            if (is_array($cached)) {
                return response()->json($cached);
            }
        }

        $query = Catalog::query()
            ->select([
                'ID',
                'BIBID',
                'Title',
                'SubTitle',
                'Author',
                'Publisher',
                'PublishLocation',
                'PublishYear',
                'ISBN',
                'ISSN',
                'Subject',
                'DeweyNo',
                'CallNumber',
                'PhysicalPages',
                'OnlineLocation',
                'CoverURL',
                'WorkflowStatus',
                'IsOPAC',
            ])
            ->with(['collections' => function ($q) {
                $q->select(['ID', 'Catalog_id', 'CategoryName', 'MediaName', 'Status_id', 'QuarantinedAt', 'LocationName'])
                    ->whereNull('QuarantinedAt');
            }])
            ->where('IsOPAC', true)
            ->where('WorkflowStatus', '!=', Catalog::STATUS_QUARANTINE);

        if ($search !== '') {
            $query->where(function ($q) use ($search, $field, $likeOp) {
                match ($field) {
                    'title' => $q->where('Title', $likeOp, "%{$search}%")->orWhere('SubTitle', $likeOp, "%{$search}%"),
                    'author' => $q->where('Author', $likeOp, "%{$search}%"),
                    'publisher' => $q->where('Publisher', $likeOp, "%{$search}%"),
                    'subject' => $q->where('Subject', $likeOp, "%{$search}%"),
                    'isbn' => $q->where('ISBN', $likeOp, "%{$search}%")->orWhere('ISSN', $likeOp, "%{$search}%"),
                    'call_number' => $q->where('CallNumber', $likeOp, "%{$search}%")->orWhere('DeweyNo', $likeOp, "%{$search}%"),
                    default => $q->where('Title', $likeOp, "%{$search}%")
                        ->orWhere('SubTitle', $likeOp, "%{$search}%")
                        ->orWhere('Author', $likeOp, "%{$search}%")
                        ->orWhere('Publisher', $likeOp, "%{$search}%")
                        ->orWhere('Subject', $likeOp, "%{$search}%")
                        ->orWhere('ISBN', $likeOp, "%{$search}%")
                        ->orWhere('CallNumber', $likeOp, "%{$search}%"),
                };
            });
        }

        if ($category !== '') {
            $query->whereHas('collections', function ($q) use ($category) {
                $q->whereNull('QuarantinedAt')
                    ->where(function ($sub) use ($category) {
                        $sub->where('CategoryName', $category)
                            ->orWhere('MediaName', $category);
                    });
            });
        }

        if ($year !== '') {
            $query->where('PublishYear', $year);
        }

        if ($authorFilter !== '') {
            $query->where('Author', $authorFilter);
        }

        if ($subjectFilter !== '') {
            $query->where('Subject', $subjectFilter);
        }

        if ($publisherFilter !== '') {
            $query->where('Publisher', $publisherFilter);
        }

        if ($locationFilter !== '') {
            $query->where('PublishLocation', $locationFilter);
        }

        if ($alphaFilter !== '') {
            $query->where('Title', $likeOp, $alphaFilter.'%');
        }

        if ($rulesJson !== '') {
            $rules = json_decode($rulesJson, true);
            if (is_array($rules)) {
                foreach ($rules as $rule) {
                    $val = trim((string) ($rule['value'] ?? ''));
                    $rField = (string) ($rule['field'] ?? 'all');
                    $logic = strtoupper((string) ($rule['logic'] ?? 'AND'));
                    if ($val === '') {
                        continue;
                    }
                    $method = $logic === 'OR' ? 'orWhere' : 'where';
                    $query->{$method}(function ($q) use ($val, $rField, $likeOp) {
                        match ($rField) {
                            'title' => $q->where('Title', $likeOp, "%{$val}%")->orWhere('SubTitle', $likeOp, "%{$val}%"),
                            'author' => $q->where('Author', $likeOp, "%{$val}%"),
                            'publisher' => $q->where('Publisher', $likeOp, "%{$val}%"),
                            'subject' => $q->where('Subject', $likeOp, "%{$val}%"),
                            'isbn' => $q->where('ISBN', $likeOp, "%{$val}%")->orWhere('ISSN', $likeOp, "%{$val}%"),
                            'call_number' => $q->where('CallNumber', $likeOp, "%{$val}%")->orWhere('DeweyNo', $likeOp, "%{$val}%"),
                            default => $q->where('Title', $likeOp, "%{$val}%")
                                ->orWhere('Author', $likeOp, "%{$val}%")
                                ->orWhere('Subject', $likeOp, "%{$val}%")
                                ->orWhere('Publisher', $likeOp, "%{$val}%"),
                        };
                    });
                }
            }
        }

        if ($availableOnly) {
            $query->whereHas('collections', function ($q) {
                $q->whereNull('QuarantinedAt')->where('Status_id', Collection::STATUS_AVAILABLE);
            });
        }

        if ($sort === 'title') {
            $query->orderBy('Title');
        } elseif ($sort === 'latest') {
            $query->orderByDesc('ID');
        } else {
            // Sort by borrow count descending, then newest
            $query->withCount(['collections as loan_activity_count' => function ($q) {
                $q->join('collectionloanitems', 'collectionloanitems.Collection_id', '=', 'collections.ID');
            }])->orderByDesc('loan_activity_count')->orderByDesc('ID');
        }

        $paginator = $query->paginate($perPage);
        $loansByCatalog = [];
        if ($sort === 'title' || $sort === 'latest') {
            $catalogIds = $paginator->getCollection()->pluck('ID')->all();
            if ($catalogIds !== []) {
                $loansByCatalog = DB::table('collectionloanitems')
                    ->join('collections', 'collections.ID', '=', 'collectionloanitems.Collection_id')
                    ->whereIn('collections.Catalog_id', $catalogIds)
                    ->select('collections.Catalog_id as catalog_id', DB::raw('COUNT(*) as total'))
                    ->groupBy('collections.Catalog_id')
                    ->pluck('total', 'catalog_id')
                    ->all();
            }
        }

        if ($search !== '') {
            try {
                $searchModeParam = strtoupper((string) $request->query('search_mode', ''));
                $resolvedMode = in_array($searchModeParam, ['SIMPLE', 'ADVANCED', 'BROWSE'], true)
                    ? $searchModeParam
                    : (($request->filled('bahasa') || $request->filled('bentuk_karya') || $request->filled('target_pembaca')) ? 'ADVANCED' : 'SIMPLE');

                SearchHistory::create([
                    'Channel' => 'OPAC',
                    'SearchMode' => $resolvedMode,
                    'QueryText' => mb_substr($search, 0, 255),
                    'ResultCount' => $paginator->total(),
                    'IpAddress' => $request->ip(),
                    'SearchedAt' => now(),
                    'UserId' => $request->user()?->name ?? 'Guest',
                    'JenisBahan' => mb_substr((string) ($request->query('media_type') ?: $request->query('bahan') ?: 'Semua Jenis Bahan'), 0, 120),
                    'Bahasa' => $request->filled('bahasa') ? mb_substr((string) $request->query('bahasa'), 0, 100) : null,
                    'BentukKarya' => $request->filled('bentuk_karya') ? mb_substr((string) $request->query('bentuk_karya'), 0, 120) : null,
                    'TargetPembaca' => $request->filled('target_pembaca') ? mb_substr((string) $request->query('target_pembaca'), 0, 120) : null,
                    'SearchUrl' => '/opac?q=' . urlencode($search),
                ]);
            } catch (\Throwable) {
                // Non-blocking telemetry
            }
        }

        $paginator->getCollection()->transform(function (Catalog $c) use ($loansByCatalog, $sort) {
            $cols = $c->collections;
            $availableCount = $cols->where('Status_id', Collection::STATUS_AVAILABLE)->count();
            $categories = $cols->pluck('CategoryName')->filter()->unique()->values()->all();
            $mediaTypes = $cols->pluck('MediaName')->filter()->unique()->values()->all();
            $loansCount = ($sort === 'title' || $sort === 'latest')
                ? (int) ($loansByCatalog[$c->ID] ?? 0)
                : (int) ($c->loan_activity_count ?? 0);

            return [
                'id' => $c->ID,
                'bibid' => $c->BIBID,
                'title' => $c->Title,
                'sub_title' => $c->SubTitle,
                'author' => $c->Author,
                'publisher' => $c->Publisher,
                'publish_location' => $c->PublishLocation,
                'publish_year' => $c->PublishYear,
                'isbn' => $c->ISBN,
                'issn' => $c->ISSN,
                'subject' => $c->Subject,
                'dewey_no' => $c->DeweyNo,
                'call_number' => $c->CallNumber,
                'physical_pages' => $c->PhysicalPages,
                'online_location' => $c->OnlineLocation,
                'cover_url' => $c->CoverURL,
                'categories' => $categories,
                'media_types' => $mediaTypes,
                'total_copies' => $cols->count(),
                'available_copies' => $availableCount,
                'loans_count' => $loansCount,
            ];
        });

        $categoryFacets = Cache::remember('public_opac_category_facets_v1', 300, function () {
            return DB::table('collections')
                ->join('catalogs', 'catalogs.ID', '=', 'collections.Catalog_id')
                ->where('catalogs.IsOPAC', true)
                ->where('catalogs.WorkflowStatus', '!=', Catalog::STATUS_QUARANTINE)
                ->whereNull('collections.QuarantinedAt')
                ->whereNotNull('collections.CategoryName')
                ->where('collections.CategoryName', '!=', '')
                ->select('collections.CategoryName as name', DB::raw('COUNT(DISTINCT catalogs."ID") as total'))
                ->groupBy('collections.CategoryName')
                ->orderByDesc('total')
                ->get()
                ->map(fn ($row) => ['name' => $row->name, 'total' => (int) $row->total])
                ->values();
        });

        $payload = ApiResponse::paginated($paginator)->getData(true);
        $payload['facets'] = [
            'categories' => $categoryFacets,
        ];

        if ($isDefaultListing) {
            Cache::put('public_opac_default_page_1_v1', $payload, 60);
        }

        return response()->json($payload);
    }

    public function browse(Request $request): JsonResponse
    {
        $tag = (string) $request->query('tag', 'Subject');
        $allowed = ['Author', 'Subject', 'Publisher', 'PublishLocation', 'PublishYear', 'Alphabetical'];
        if (! in_array($tag, $allowed, true)) {
            return ApiResponse::error('INVALID_BROWSE_TAG', 'Kategori browse tidak valid.', 422);
        }

        $items = Cache::remember("public_opac_browse_{$tag}_v1", 120, function () use ($tag) {
            if ($tag === 'Alphabetical') {
                $titles = Catalog::query()
                    ->where('IsOPAC', true)
                    ->where('WorkflowStatus', '!=', Catalog::STATUS_QUARANTINE)
                    ->whereNotNull('Title')
                    ->where('Title', '!=', '')
                    ->pluck('Title');

                $counts = [];
                foreach ($titles as $title) {
                    $first = mb_strtoupper(mb_substr(trim((string) $title), 0, 1));
                    if ($first !== '' && preg_match('/^[A-Z0-9]$/', $first)) {
                        $counts[$first] = ($counts[$first] ?? 0) + 1;
                    }
                }
                ksort($counts);

                return collect($counts)
                    ->map(fn ($total, $letter) => ['label' => (string) $letter, 'total' => (int) $total])
                    ->values()
                    ->all();
            }

            return Catalog::query()
                ->where('IsOPAC', true)
                ->where('WorkflowStatus', '!=', Catalog::STATUS_QUARANTINE)
                ->whereNotNull($tag)
                ->where($tag, '!=', '')
                ->select("{$tag} as label", DB::raw('COUNT(*) as total'))
                ->groupBy($tag)
                ->orderByDesc('total')
                ->orderBy($tag)
                ->limit(60)
                ->get()
                ->map(fn ($row) => ['label' => (string) $row->label, 'total' => (int) $row->total])
                ->values()
                ->all();
        });

        return ApiResponse::success([
            'tag' => $tag,
            'items' => $items,
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $hasCatalogBranch = Schema::hasColumn('catalogs', 'branch_code');
        $hasCollectionBranch = Schema::hasColumn('collections', 'branch_code');

        $catalogColumns = [
            'ID',
            'BIBID',
            'Title',
            'SubTitle',
            'ResponsibilityStatement',
            'Author',
            'AdditionalAuthor',
            'Publisher',
            'PublishLocation',
            'PublishYear',
            'ISBN',
            'ISSN',
            'Subject',
            'DeweyNo',
            'CallNumber',
            'PhysicalPages',
            'IllustrationInfo',
            'Dimensions',
            'AccompanyingMaterial',
            'Notes',
            'OnlineLocation',
            'CoverURL',
            'MarcTags',
            'WorkflowStatus',
            'IsOPAC',
        ];
        if ($hasCatalogBranch) {
            $catalogColumns[] = 'branch_code';
        }

        $collectionColumns = [
            'ID',
            'Catalog_id',
            'NomorBarcode',
            'NoInduk',
            'CallNumber',
            'MediaName',
            'CategoryName',
            'RuleName',
            'LocationLibraryName',
            'LocationName',
            'Status_id',
        ];
        if ($hasCollectionBranch) {
            $collectionColumns[] = 'branch_code';
        }

        $catalog = Catalog::query()
            ->select($catalogColumns)
            ->with([
                'collections' => fn ($q) => $q->select($collectionColumns)
                    ->whereNull('QuarantinedAt')
                    ->orderBy('ID'),
                'digitalFiles' => fn ($q) => $q->select([
                    'ID',
                    'Catalog_id',
                    'FileName',
                    'FileURL',
                    'FileType',
                    'FileSize',
                ])->where('IsPublish', true)->orderByDesc('ID'),
            ])
            ->where('IsOPAC', true)
            ->where('WorkflowStatus', '!=', Catalog::STATUS_QUARANTINE)
            ->find($id);

        if (! $catalog) {
            return ApiResponse::error('CATALOG_NOT_FOUND', 'Katalog OPAC tidak ditemukan.', 404);
        }

        $loansCount = (int) DB::table('collectionloanitems')
            ->join('collections', 'collections.ID', '=', 'collectionloanitems.Collection_id')
            ->where('collections.Catalog_id', $catalog->ID)
            ->count();

        $marcTags = is_array($catalog->MarcTags) ? $catalog->MarcTags : [];
        $edition = null;
        $language = 'Indonesia';
        $literaryForm = 'Bukan fiksi atau tidak didefinisikan';
        $targetAudience = 'Tidak diketahui / tidak ditentukan';

        foreach ($marcTags as $tag) {
            $code = (string) ($tag['tag'] ?? '');
            $val = trim((string) ($tag['value'] ?? ''));
            if ($code === '250' && $val !== '') {
                $edition = trim((string) preg_replace('/^\$[a-z0-9]\s*/i', '', $val));
            }
            if ($code === '041' && $val !== '') {
                $language = trim((string) preg_replace('/^\$[a-z0-9]\s*/i', '', $val));
            }
            if ($code === '008' && $val !== '') {
                if (preg_match('/Bahasa:\s*([^|]+)/i', $val, $m)) {
                    $language = trim($m[1]);
                }
                if (preg_match('/Bentuk Karya Tulis:\s*([^|]+)/i', $val, $m)) {
                    $literaryForm = trim($m[1]);
                }
                if (preg_match('/Kelompok Sasaran:\s*([^|]+)/i', $val, $m)) {
                    $targetAudience = trim($m[1]);
                }
            }
        }

        $relatedQuery = Catalog::query()
            ->select(['ID', 'BIBID', 'Title', 'Author', 'Publisher', 'PublishYear', 'DeweyNo', 'CallNumber'])
            ->where('IsOPAC', true)
            ->where('WorkflowStatus', '!=', Catalog::STATUS_QUARANTINE)
            ->where('ID', '!=', $catalog->ID);

        if ($catalog->Subject || $catalog->Author || $catalog->DeweyNo) {
            $relatedQuery->where(function ($q) use ($catalog, $likeOp) {
                if ($catalog->Subject) {
                    $q->orWhere('Subject', $likeOp, '%'.mb_substr($catalog->Subject, 0, 30).'%');
                }
                if ($catalog->Author) {
                    $q->orWhere('Author', $catalog->Author);
                }
                if ($catalog->DeweyNo) {
                    $q->orWhere('DeweyNo', $likeOp, mb_substr($catalog->DeweyNo, 0, 3).'%');
                }
            });
        }

        $relatedWorks = $relatedQuery->orderByDesc('ID')->limit(5)->get()->map(fn (Catalog $r) => [
            'id' => $r->ID,
            'bibid' => $r->BIBID,
            'title' => $r->Title,
            'author' => $r->Author,
            'publisher' => $r->Publisher,
            'publish_year' => $r->PublishYear,
            'dewey_no' => $r->DeweyNo,
            'call_number' => $r->CallNumber,
        ])->values();

        return ApiResponse::success([
            'id' => $catalog->ID,
            'bibid' => $catalog->BIBID,
            'jenis_bahan' => $catalog->worksheet_label ?? 'Monograf (Buku, dll)',
            'title' => $catalog->Title,
            'sub_title' => $catalog->SubTitle,
            'responsibility_statement' => $catalog->ResponsibilityStatement,
            'author' => $catalog->Author,
            'additional_author' => $catalog->AdditionalAuthor,
            'edition' => $edition,
            'publisher' => $catalog->Publisher,
            'publish_location' => $catalog->PublishLocation,
            'publish_year' => $catalog->PublishYear,
            'isbn' => $catalog->ISBN,
            'issn' => $catalog->ISSN,
            'language' => $language,
            'literary_form' => $literaryForm,
            'target_audience' => $targetAudience,
            'subject' => $catalog->Subject,
            'dewey_no' => $catalog->DeweyNo,
            'call_number' => $catalog->CallNumber,
            'physical_pages' => $catalog->PhysicalPages,
            'illustration_info' => $catalog->IllustrationInfo,
            'dimensions' => $catalog->Dimensions,
            'accompanying_material' => $catalog->AccompanyingMaterial,
            'notes' => $catalog->Notes,
            'online_location' => $catalog->OnlineLocation,
            'cover_url' => $catalog->CoverURL,
            'loans_count' => $loansCount,
            'branch_code' => $catalog->branch_code ?? 'medan',
            'branch_label' => \App\Support\BranchAccess::label($catalog->branch_code ?? 'medan'),
            'available_branches' => $catalog->collections
                ->map(fn (Collection $col) => \App\Support\BranchAccess::label($col->branch_code ?? $catalog->branch_code ?? 'medan'))
                ->unique()
                ->values()
                ->all() ?: [\App\Support\BranchAccess::label($catalog->branch_code ?? 'medan')],
            'marc_tags' => $marcTags,
            'digital_files' => $catalog->digitalFiles->map(fn ($f) => [
                'id' => $f->ID,
                'file_name' => $f->FileName,
                'file_url' => $f->FileURL,
                'file_type' => $f->FileType,
                'file_size' => $f->FileSize,
            ]),
            'collections' => $catalog->collections->map(fn (Collection $col) => [
                'id' => $col->ID,
                'barcode' => $col->NomorBarcode,
                'no_induk' => $col->NoInduk,
                'call_number' => $col->CallNumber,
                'media_name' => $col->MediaName,
                'category_name' => $col->CategoryName,
                'rule_name' => $col->RuleName,
                'location_library_name' => $col->LocationLibraryName,
                'location_name' => $col->LocationName,
                'branch_code' => $col->branch_code ?? $catalog->branch_code ?? 'medan',
                'branch_label' => \App\Support\BranchAccess::label($col->branch_code ?? $catalog->branch_code ?? 'medan'),
                'status_id' => $col->Status_id,
                'status_label' => $col->status_label,
            ]),
            'related_works' => $relatedWorks,
        ]);
    }
}
