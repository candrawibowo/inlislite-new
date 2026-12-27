<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\AcquisitionProposal;
use App\Models\AuditLog;
use App\Models\Catalog;
use App\Models\Collection;
use App\Services\CatalogService;
use App\Support\ApiResponse;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use RuntimeException;

class AcquisitionController extends Controller
{
    public function __construct(private readonly CatalogService $catalogService)
    {
    }

    public function listProposals(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 5), 100);
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');

        $likeOp = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $escapedSearch = addcslashes($search, '\\%_');
        $query = AcquisitionProposal::query();
        if ($search !== '') {
            $query->where(function ($q) use ($escapedSearch, $likeOp) {
                $q->where('Title', $likeOp, "%{$escapedSearch}%")
                    ->orWhere('Author', $likeOp, "%{$escapedSearch}%")
                    ->orWhere('Publisher', $likeOp, "%{$escapedSearch}%")
                    ->orWhere('ISBN', $likeOp, "%{$escapedSearch}%");
            });
        }
        if ($status) {
            $query->where('Status', $status);
        }

        $paginator = $query->orderByDesc('ID')->paginate($perPage);
        $paginator->getCollection()->transform(fn (AcquisitionProposal $p) => [
            'id' => $p->ID,
            'title' => $p->Title,
            'author' => $p->Author,
            'publisher' => $p->Publisher,
            'publish_year' => $p->PublishYear,
            'isbn' => $p->ISBN,
            'proposed_by' => $p->ProposedBy,
            'copies_requested' => $p->CopiesRequested,
            'status' => $p->Status,
            'notes' => $p->Notes,
            'catalog_id' => $p->Catalog_id,
            'created_at' => $p->CreateDate?->format('Y-m-d'),
        ]);

        return ApiResponse::paginated($paginator);
    }

    public function storeProposal(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:255'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'publish_year' => ['nullable', 'string', 'max:16'],
            'isbn' => ['nullable', 'string', 'max:64'],
            'proposed_by' => ['nullable', 'string', 'max:120'],
            'copies_requested' => ['nullable', 'integer', 'min:1', 'max:20'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $proposal = AcquisitionProposal::create([
            'Title' => $data['title'],
            'Author' => $data['author'] ?? null,
            'Publisher' => $data['publisher'] ?? null,
            'PublishYear' => $data['publish_year'] ?? null,
            'ISBN' => $data['isbn'] ?? null,
            'ProposedBy' => $data['proposed_by'] ?? ($request->user()?->name ?? 'Pustakawan'),
            'CopiesRequested' => (int) ($data['copies_requested'] ?? 1),
            'Status' => AcquisitionProposal::STATUS_PENDING,
            'Notes' => $data['notes'] ?? null,
        ]);

        return ApiResponse::success([
            'id' => $proposal->ID,
            'title' => $proposal->Title,
            'status' => $proposal->Status,
        ], 'Usulan koleksi berhasil dibuat', 201);
    }

    public function updateProposal(Request $request, int $id): JsonResponse
    {
        $proposal = AcquisitionProposal::find($id);
        if (! $proposal) {
            return ApiResponse::error('PROPOSAL_NOT_FOUND', 'Usulan koleksi tidak ditemukan.', 404);
        }

        $data = $request->validate([
            'action' => ['required', 'string', 'in:approve,reject,acquire'],
            'copies' => ['nullable', 'integer', 'min:1', 'max:20'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            if ($data['action'] === 'acquire') {
                $result = $this->catalogService->acquireProposal(
                    $proposal,
                    (int) ($data['copies'] ?? $proposal->CopiesRequested)
                );

                return ApiResponse::success([
                    'proposal_id' => $result['proposal']->ID,
                    'catalog_id' => $result['catalog']->ID,
                    'bibid' => $result['catalog']->BIBID,
                    'barcodes' => collect($result['collections'])->pluck('NomorBarcode')->all(),
                ], 'Usulan berhasil diterima ke Draft Akuisisi & barcode dibuat');
            }

            if ($proposal->Status === AcquisitionProposal::STATUS_ACQUIRED) {
                return ApiResponse::error(
                    'PROPOSAL_ALREADY_ACQUIRED',
                    'Usulan yang sudah diakuisisi tidak dapat diubah statusnya.',
                    422
                );
            }

            $proposal->update([
                'Status' => $data['action'] === 'approve'
                    ? AcquisitionProposal::STATUS_APPROVED
                    : AcquisitionProposal::STATUS_REJECTED,
                'Notes' => $data['notes'] ?? $proposal->Notes,
            ]);

            return ApiResponse::success([
                'id' => $proposal->ID,
                'status' => $proposal->Status,
            ], 'Status usulan diperbarui');
        } catch (RuntimeException $e) {
            [$code, $msg] = array_pad(explode(':', $e->getMessage(), 2), 2, $e->getMessage());

            return ApiResponse::error($code, $msg, 422);
        }
    }

    public function listCollections(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 5), 100);
        $search = trim((string) $request->query('search', ''));
        $sort = (string) $request->query('sort', 'ID');
        $dir = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $sortMap = [
            'ID' => 'ID',
            'NomorBarcode' => 'NomorBarcode',
            'TanggalPengadaan' => 'TanggalPengadaan',
            'NoInduk' => 'NoInduk',
            'DataBib' => 'Title',
            'Media_id' => 'MediaName',
            'Source_id' => 'SourceName',
            'Category_id' => 'CategoryName',
            'Rule_id' => 'RuleName',
            'Status_id' => 'Status_id',
            'Location_Library_id' => 'LocationLibraryName',
            'Location_id' => 'LocationName',
            'ISOPAC' => 'IsOPAC',
        ];
        $orderColumn = $sortMap[$sort] ?? 'ID';

        $query = Collection::with('catalog:ID,BIBID,Publisher,PublishYear,WorkflowStatus,Worksheet_id');
        if ($request->boolean('quarantined')) {
            $query->whereNotNull('QuarantinedAt');
        } else {
            $query->whereNull('QuarantinedAt');
        }
        $worksheetIdRaw = $request->query('worksheet_id');
        if ($worksheetIdRaw !== null && $worksheetIdRaw !== '') {
            $worksheetId = (int) $worksheetIdRaw;
            if ($worksheetId >= 1 && $worksheetId <= 6) {
                $query->whereHas('catalog', fn ($q) => $q->where('Worksheet_id', $worksheetId));
            }
        }
        $statusIdRaw = $request->query('status_id');
        if ($statusIdRaw !== null && $statusIdRaw !== '') {
            $query->where('Status_id', (int) $statusIdRaw);
        }
        $isOpacRaw = $request->query('is_opac');
        if (is_string($isOpacRaw) && $isOpacRaw !== '') {
            $normalizedOpac = strtolower(trim($isOpacRaw));
            if (in_array($normalizedOpac, ['1', 'true'], true)) {
                $query->where('IsOPAC', true);
            } elseif (in_array($normalizedOpac, ['0', 'false'], true)) {
                $query->where('IsOPAC', false);
            }
        }
        if ($search !== '') {
            $likeOp = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $escapedSearch = addcslashes($search, '\\%_');
            $query->where(function ($q) use ($escapedSearch, $likeOp) {
                $q->where('NomorBarcode', $likeOp, "%{$escapedSearch}%")
                    ->orWhere('NoInduk', $likeOp, "%{$escapedSearch}%")
                    ->orWhere('Title', $likeOp, "%{$escapedSearch}%")
                    ->orWhere('Author', $likeOp, "%{$escapedSearch}%")
                    ->orWhere('CallNumber', $likeOp, "%{$escapedSearch}%");
            });
        }

        $paginator = $query->orderBy($orderColumn, $dir)->paginate($perPage);
        $paginator->getCollection()->transform(fn (Collection $c) => [
            'id' => $c->ID,
            'barcode' => $c->NomorBarcode,
            'tanggal_pengadaan' => $c->TanggalPengadaan?->format('Y-m-d'),
            'no_induk' => $c->NoInduk,
            'title' => $c->Title,
            'author' => $c->Author,
            'publisher' => $c->catalog?->Publisher,
            'publish_year' => $c->catalog?->PublishYear,
            'call_number' => $c->CallNumber,
            'media_name' => $c->MediaName,
            'source_name' => $c->SourceName,
            'category_name' => $c->CategoryName,
            'rule_name' => $c->RuleName,
            'location_library_name' => $c->LocationLibraryName,
            'location_name' => $c->LocationName,
            'is_opac' => (bool) $c->IsOPAC,
            'catalog_id' => $c->Catalog_id,
            'quarantined_at' => $c->QuarantinedAt?->toIso8601String(),
            'worksheet_id' => $c->catalog?->Worksheet_id ?? 1,
            'worksheet_name' => $c->catalog?->worksheet_label ?? Catalog::WORKSHEET_MAP[1],
            'workflow_status' => $c->catalog?->WorkflowStatus ?? Catalog::STATUS_READY,
            'status_id' => $c->Status_id,
            'status_label' => $c->status_label,
            'loan_duration_days' => $c->LoanDurationDays,
        ]);

        return ApiResponse::paginated($paginator);
    }

    public function storeCollection(Request $request): JsonResponse
    {
        $data = $request->validate([
            'catalog_id' => ['nullable', 'integer', 'exists:catalogs,ID'],
            'worksheet_id' => ['nullable', 'integer', 'between:1,6'],
            'worksheet_name' => ['nullable', 'string', 'max:120'],
            'title' => ['required_without:catalog_id', 'string', 'max:255'],
            'title_prefix' => ['nullable', 'string', 'max:50'],
            'sub_title' => ['nullable', 'string', 'max:255'],
            'responsibility_statement' => ['nullable', 'string', 'max:255'],
            'former_title' => ['nullable', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:255'],
            'author_type' => ['nullable', 'string', 'max:60'],
            'additional_author' => ['nullable', 'string', 'max:255'],
            'additional_author_type' => ['nullable', 'string', 'max:60'],
            'edition' => ['nullable', 'string', 'max:100'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'publish_location' => ['nullable', 'string', 'max:120'],
            'publish_year' => ['nullable', 'string', 'max:20'],
            'current_frequency' => ['nullable', 'string', 'max:100'],
            'former_frequency' => ['nullable', 'string', 'max:100'],
            'physical_pages' => ['nullable', 'string', 'max:80'],
            'illustration_info' => ['nullable', 'string', 'max:120'],
            'dimensions' => ['nullable', 'string', 'max:80'],
            'accompanying_material' => ['nullable', 'string', 'max:120'],
            'isbn' => ['nullable', 'string', 'max:60'],
            'issn' => ['nullable', 'string', 'max:60'],
            'subject' => ['nullable', 'string', 'max:255'],
            'subject_type' => ['nullable', 'string', 'max:80'],
            'dewey_no' => ['nullable', 'string', 'max:60'],
            'call_number' => ['nullable', 'string', 'max:100'],
            'note_type' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string'],
            'online_location' => ['nullable', 'url:http,https', 'max:255'],
            'copies_count' => ['nullable', 'integer', 'min:1', 'max:50'],
            'barcode' => ['nullable', 'string', 'max:100', 'unique:collections,NomorBarcode'],
            'no_induk' => ['nullable', 'string', 'max:100'],
            'rfid' => ['nullable', 'string', 'max:120'],
            'tanggal_pengadaan' => ['nullable', 'date'],
            'source_name' => ['nullable', 'string', 'max:100'],
            'source_detail' => ['nullable', 'string', 'max:150'],
            'media_name' => ['nullable', 'string', 'max:100'],
            'category_name' => ['nullable', 'string', 'max:100'],
            'rule_name' => ['nullable', 'string', 'max:100'],
            'location_library_name' => ['nullable', 'string', 'max:120'],
            'location_name' => ['nullable', 'string', 'max:120'],
            'status_id' => ['nullable', 'integer', 'in:1,3'],
            'currency' => ['nullable', 'string', 'max:20'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'serial_edition' => ['nullable', 'string', 'max:120'],
            'serial_publish_date' => ['nullable', 'date'],
            'serial_accompanying_material' => ['nullable', 'string', 'max:150'],
            'serial_other_info' => ['nullable', 'string', 'max:255'],
            'is_opac' => ['nullable', 'boolean'],
            'loan_duration_days' => ['nullable', 'integer', 'min:1', 'max:60'],
        ]);

        $copies = max(1, (int) ($data['copies_count'] ?? 1));
        $isOpac = array_key_exists('is_opac', $data) ? (bool) $data['is_opac'] : true;
        $worksheetId = Catalog::resolveWorksheetId($data['worksheet_id'] ?? $data['worksheet_name'] ?? null);

        $result = DB::transaction(function () use ($request, $data, $copies, $isOpac, $worksheetId) {
            $catalog = isset($data['catalog_id']) ? Catalog::find($data['catalog_id']) : null;
            if (! $catalog) {
                $attrs = [
                    'ControlNumber' => $this->catalogService->generateControlNumber(),
                    'BIBID' => $this->catalogService->generateBibId(),
                    'Worksheet_id' => $worksheetId,
                    'Title' => $data['title'],
                    'TitlePrefix' => $data['title_prefix'] ?? null,
                    'SubTitle' => $data['sub_title'] ?? null,
                    'ResponsibilityStatement' => $data['responsibility_statement'] ?? null,
                    'FormerTitle' => $data['former_title'] ?? null,
                    'Author' => $data['author'] ?? null,
                    'AuthorType' => $data['author_type'] ?? null,
                    'AdditionalAuthor' => $data['additional_author'] ?? null,
                    'AdditionalAuthorType' => $data['additional_author_type'] ?? null,
                    'Publisher' => $data['publisher'] ?? null,
                    'PublishLocation' => $data['publish_location'] ?? null,
                    'PublishYear' => $data['publish_year'] ?? null,
                    'CurrentFrequency' => $data['current_frequency'] ?? null,
                    'FormerFrequency' => $data['former_frequency'] ?? null,
                    'PhysicalPages' => $data['physical_pages'] ?? null,
                    'IllustrationInfo' => $data['illustration_info'] ?? null,
                    'Dimensions' => $data['dimensions'] ?? null,
                    'AccompanyingMaterial' => $data['accompanying_material'] ?? null,
                    'ISBN' => $data['isbn'] ?? null,
                    'ISSN' => $data['issn'] ?? null,
                    'Subject' => $data['subject'] ?? null,
                    'SubjectType' => $data['subject_type'] ?? null,
                    'DeweyNo' => $data['dewey_no'] ?? null,
                    'CallNumber' => $data['call_number'] ?? null,
                    'NoteType' => $data['note_type'] ?? null,
                    'Notes' => $data['notes'] ?? null,
                    'OnlineLocation' => $data['online_location'] ?? null,
                    'WorkflowStatus' => $isOpac ? Catalog::STATUS_READY : Catalog::STATUS_DRAFT,
                    'IsOPAC' => $isOpac,
                ];
                $attrs['MarcTags'] = Catalog::buildDefaultMarcTags($attrs);
                $catalog = Catalog::create($attrs);
            }

            $created = [];
            for ($i = 0; $i < $copies; $i++) {
                $barcode = ($i === 0 && ! empty($data['barcode']))
                    ? $data['barcode']
                    : $this->catalogService->generateBarcode();
                $noInduk = ($i === 0 && ! empty($data['no_induk']))
                    ? $data['no_induk']
                    : $barcode;

                $collection = Collection::create([
                    'NomorBarcode' => $barcode,
                    'RFID' => $i === 0 ? ($data['rfid'] ?? null) : null,
                    'NoInduk' => $noInduk,
                    'TanggalPengadaan' => $data['tanggal_pengadaan'] ?? now()->format('Y-m-d'),
                    'Title' => $catalog->Title,
                    'Author' => $catalog->Author,
                    'CallNumber' => $data['call_number'] ?? $catalog->CallNumber ?? 'DRAFT',
                    'Catalog_id' => $catalog->ID,
                    'MediaName' => $data['media_name'] ?? 'Buku',
                    'SourceName' => $data['source_name'] ?? 'Pembelian',
                    'SourceDetail' => $data['source_detail'] ?? null,
                    'CategoryName' => $data['category_name'] ?? 'Koleksi Umum',
                    'RuleName' => $data['rule_name'] ?? 'Dapat dipinjam',
                    'LocationLibraryName' => $data['location_library_name'] ?? 'Pusat',
                    'LocationName' => $data['location_name'] ?? 'Ruang Layanan Utama',
                    'Currency' => $data['currency'] ?? 'IDR',
                    'Price' => $data['price'] ?? null,
                    'SerialEdition' => $data['serial_edition'] ?? null,
                    'SerialPublishDate' => $data['serial_publish_date'] ?? null,
                    'SerialAccompanyingMaterial' => $data['serial_accompanying_material'] ?? null,
                    'SerialOtherInfo' => $data['serial_other_info'] ?? null,
                    'IsOPAC' => $isOpac,
                    'Status_id' => (int) ($data['status_id'] ?? Collection::STATUS_AVAILABLE),
                    'LoanDurationDays' => (int) ($data['loan_duration_days'] ?? 7),
                ]);

                $this->recordCollectionAudit($request, 'collection.create', $collection->ID, [
                    'barcode' => $collection->NomorBarcode,
                    'worksheet' => Catalog::WORKSHEET_MAP[$worksheetId],
                ]);
                $created[] = $collection;
            }

            return ['catalog' => $catalog, 'collections' => $created];
        });

        $first = $result['collections'][0];

        return ApiResponse::success([
            'id' => $first->ID,
            'barcode' => $first->NomorBarcode,
            'no_induk' => $first->NoInduk,
            'barcodes' => array_map(fn (Collection $c) => $c->NomorBarcode, $result['collections']),
            'copies_created' => count($result['collections']),
            'catalog_id' => $result['catalog']->ID,
            'worksheet_id' => (int) ($result['catalog']->Worksheet_id ?: 1),
            'worksheet_name' => $result['catalog']->worksheet_label,
            'title' => $first->Title,
        ], count($result['collections']).' eksemplar koleksi berhasil ditambahkan', 201);
    }

    public function showCollection(int $id): JsonResponse
    {
        $collection = Collection::with('catalog.collections')->find($id);
        if (! $collection) {
            return ApiResponse::error('NOT_FOUND', 'Eksemplar koleksi tidak ditemukan.', 404);
        }

        return ApiResponse::success($this->formatCollectionDetail($collection));
    }

    public function updateCollection(Request $request, int $id): JsonResponse
    {
        $collection = Collection::with('catalog')->find($id);
        if (! $collection) {
            return ApiResponse::error('NOT_FOUND', 'Eksemplar koleksi tidak ditemukan.', 404);
        }

        if (! \App\Support\BranchAccess::canWrite($request->user(), $collection->branch_code ?? null)) {
            return ApiResponse::error(
                'BRANCH_READ_ONLY',
                'Akun Puslit Marihat hanya memiliki akses baca terhadap koleksi PPKS Medan.',
                403
            );
        }

        if ($collection->QuarantinedAt !== null) {
            return ApiResponse::error(
                'COLLECTION_QUARANTINED',
                'Koleksi di karantina tidak dapat diedit. Pulihkan terlebih dahulu.',
                422
            );
        }

        $data = $request->validate([
            'barcode' => ['required', 'string', 'max:100', Rule::unique('collections', 'NomorBarcode')->ignore($collection->ID, 'ID')],
            'worksheet_id' => ['nullable', 'integer', 'between:1,6'],
            'worksheet_name' => ['nullable', 'string', 'max:120'],
            'rfid' => ['nullable', 'string', 'max:120'],
            'no_induk' => ['required', 'string', 'max:100'],
            'tanggal_pengadaan' => ['nullable', 'date'],
            'media_name' => ['nullable', 'string', 'max:100'],
            'source_name' => ['nullable', 'string', 'max:100'],
            'source_detail' => ['nullable', 'string', 'max:150'],
            'category_name' => ['nullable', 'string', 'max:100'],
            'rule_name' => ['nullable', 'string', 'max:100'],
            'status_id' => ['required', 'integer', 'in:1,3'],
            'location_library_name' => ['nullable', 'string', 'max:120'],
            'location_name' => ['nullable', 'string', 'max:120'],
            'currency' => ['nullable', 'string', 'max:20'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'serial_edition' => ['nullable', 'string', 'max:120'],
            'serial_publish_date' => ['nullable', 'date'],
            'serial_accompanying_material' => ['nullable', 'string', 'max:150'],
            'serial_other_info' => ['nullable', 'string', 'max:255'],
            'is_opac' => ['required', 'boolean'],
            'loan_duration_days' => ['required', 'integer', 'min:1', 'max:365'],
            'title' => ['required', 'string', 'max:255'],
            'title_prefix' => ['nullable', 'string', 'max:50'],
            'sub_title' => ['nullable', 'string', 'max:255'],
            'responsibility_statement' => ['nullable', 'string', 'max:255'],
            'former_title' => ['nullable', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:255'],
            'author_type' => ['nullable', 'string', 'max:60'],
            'additional_author' => ['nullable', 'string', 'max:255'],
            'additional_author_type' => ['nullable', 'string', 'max:60'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'publish_location' => ['nullable', 'string', 'max:120'],
            'publish_year' => ['nullable', 'string', 'max:20'],
            'current_frequency' => ['nullable', 'string', 'max:100'],
            'former_frequency' => ['nullable', 'string', 'max:100'],
            'physical_pages' => ['nullable', 'string', 'max:80'],
            'illustration_info' => ['nullable', 'string', 'max:120'],
            'dimensions' => ['nullable', 'string', 'max:80'],
            'accompanying_material' => ['nullable', 'string', 'max:120'],
            'isbn' => ['nullable', 'string', 'max:60'],
            'issn' => ['nullable', 'string', 'max:60'],
            'subject' => ['nullable', 'string', 'max:255'],
            'subject_type' => ['nullable', 'string', 'max:80'],
            'dewey_no' => ['nullable', 'string', 'max:60'],
            'call_number' => ['nullable', 'string', 'max:100'],
            'note_type' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string'],
            'online_location' => ['nullable', 'url:http,https', 'max:255'],
            'workflow_status' => ['nullable', 'string', 'in:AKUISISI_DRAFT,KATALOGISASI,SIAP_LAYAN,KARANTINA'],
        ]);

        DB::transaction(function () use ($request, $collection, $data) {
            $catalog = $collection->catalog;
            if ($catalog) {
                $catalogAttrs = [
                    'Title' => $data['title'],
                    'TitlePrefix' => $data['title_prefix'] ?? null,
                    'SubTitle' => $data['sub_title'] ?? null,
                    'ResponsibilityStatement' => $data['responsibility_statement'] ?? null,
                    'FormerTitle' => $data['former_title'] ?? null,
                    'Author' => $data['author'] ?? null,
                    'AuthorType' => $data['author_type'] ?? null,
                    'AdditionalAuthor' => $data['additional_author'] ?? null,
                    'AdditionalAuthorType' => $data['additional_author_type'] ?? null,
                    'Publisher' => $data['publisher'] ?? null,
                    'PublishLocation' => $data['publish_location'] ?? null,
                    'PublishYear' => $data['publish_year'] ?? null,
                    'CurrentFrequency' => $data['current_frequency'] ?? null,
                    'FormerFrequency' => $data['former_frequency'] ?? null,
                    'PhysicalPages' => $data['physical_pages'] ?? null,
                    'IllustrationInfo' => $data['illustration_info'] ?? null,
                    'Dimensions' => $data['dimensions'] ?? null,
                    'AccompanyingMaterial' => $data['accompanying_material'] ?? null,
                    'ISBN' => $data['isbn'] ?? null,
                    'ISSN' => $data['issn'] ?? null,
                    'Subject' => $data['subject'] ?? null,
                    'SubjectType' => $data['subject_type'] ?? null,
                    'DeweyNo' => $data['dewey_no'] ?? null,
                    'CallNumber' => $data['call_number'] ?? null,
                    'NoteType' => $data['note_type'] ?? null,
                    'Notes' => $data['notes'] ?? null,
                    'OnlineLocation' => $data['online_location'] ?? null,
                    'WorkflowStatus' => $data['workflow_status'] ?? $catalog->WorkflowStatus,
                    'IsOPAC' => (bool) $data['is_opac'],
                ];
                if (
                    (array_key_exists('worksheet_id', $data) && $data['worksheet_id'] !== null)
                    || (array_key_exists('worksheet_name', $data) && trim((string) $data['worksheet_name']) !== '')
                ) {
                    $catalogAttrs['Worksheet_id'] = Catalog::resolveWorksheetId($data['worksheet_id'] ?? $data['worksheet_name'] ?? null);
                }
                $catalogAttrs['MarcTags'] = Catalog::buildDefaultMarcTags(array_merge($catalog->toArray(), $catalogAttrs));
                $catalog->update($catalogAttrs);
            }

            $collection->update([
                'NomorBarcode' => $data['barcode'],
                'RFID' => $data['rfid'] ?? null,
                'NoInduk' => $data['no_induk'],
                'TanggalPengadaan' => $data['tanggal_pengadaan'] ?? $collection->TanggalPengadaan,
                'MediaName' => $data['media_name'] ?? $collection->MediaName,
                'SourceName' => $data['source_name'] ?? $collection->SourceName,
                'SourceDetail' => $data['source_detail'] ?? null,
                'CategoryName' => $data['category_name'] ?? $collection->CategoryName,
                'RuleName' => $data['rule_name'] ?? $collection->RuleName,
                'Status_id' => (int) $data['status_id'],
                'LocationLibraryName' => $data['location_library_name'] ?? $collection->LocationLibraryName,
                'LocationName' => $data['location_name'] ?? $collection->LocationName,
                'Currency' => $data['currency'] ?? 'IDR',
                'Price' => $data['price'] ?? null,
                'SerialEdition' => $data['serial_edition'] ?? null,
                'SerialPublishDate' => $data['serial_publish_date'] ?? null,
                'SerialAccompanyingMaterial' => $data['serial_accompanying_material'] ?? null,
                'SerialOtherInfo' => $data['serial_other_info'] ?? null,
                'IsOPAC' => (bool) $data['is_opac'],
                'LoanDurationDays' => (int) $data['loan_duration_days'],
                'Title' => $data['title'],
                'Author' => $data['author'] ?? null,
                'CallNumber' => $data['call_number'] ?? $collection->CallNumber,
            ]);

            $this->recordCollectionAudit($request, 'collection.update', $collection->ID, [
                'barcode' => $collection->NomorBarcode,
                'title' => $collection->Title,
                'is_opac' => $collection->IsOPAC,
            ]);
        });

        $collection->refresh()->load('catalog.collections');

        return ApiResponse::success(
            $this->formatCollectionDetail($collection),
            'Data koleksi dan bibliografis berhasil diperbarui.'
        );
    }

    public function batchActionCollections(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer', 'min:1'],
            'action' => ['required', 'string', 'in:opac_show,opac_hide,quarantine,restore,delete_permanent'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $data['ids'])));
        $action = $data['action'];

        $existingIds = Collection::whereIn('ID', $ids)->pluck('ID')->map(fn ($v) => (int) $v)->all();
        $missingIds = array_diff($ids, $existingIds);
        if (! empty($missingIds)) {
            return ApiResponse::error(
                'COLLECTION_NOT_FOUND',
                'Sebagian koleksi tidak ditemukan: '.implode(', ', $missingIds).'.',
                404
            );
        }

        if ($action === 'quarantine' || $action === 'delete_permanent') {
            $boundBarcodes = Collection::whereIn('ID', $ids)
                ->whereNotNull('IDJILID')
                ->pluck('NomorBarcode')
                ->all();

            if (! empty($boundBarcodes)) {
                return ApiResponse::error(
                    'COLLECTION_BOUND',
                    'Koleksi berikut masih tergabung dalam jilid fisik dan harus dilepas terlebih dahulu: '.implode(', ', $boundBarcodes).'.',
                    422
                );
            }
        }

        if ($action === 'quarantine') {
            $loanedBarcodes = Collection::whereIn('ID', $ids)
                ->where('Status_id', Collection::STATUS_LOANED)
                ->pluck('NomorBarcode')
                ->all();

            if (! empty($loanedBarcodes)) {
                $barcodeList = implode(', ', $loanedBarcodes);

                return ApiResponse::error(
                    'COLLECTION_LOANED',
                    "Koleksi berikut sedang dipinjam dan tidak dapat dikarantina: {$barcodeList}.",
                    422
                );
            }
        }

        if ($action === 'delete_permanent') {
            $activeBarcodes = Collection::whereIn('ID', $ids)
                ->whereNull('QuarantinedAt')
                ->pluck('NomorBarcode')
                ->all();

            if (! empty($activeBarcodes)) {
                return ApiResponse::error(
                    'NOT_QUARANTINED',
                    'Hapus permanen hanya diperbolehkan untuk koleksi yang sudah berada di karantina: '.implode(', ', $activeBarcodes).'.',
                    422
                );
            }
        }

        $count = DB::transaction(function () use ($request, $ids, $action) {
            if ($action === 'opac_show') {
                $affected = Collection::whereIn('ID', $ids)
                    ->whereNull('QuarantinedAt')
                    ->update(['IsOPAC' => true]);
                $messageAction = 'collection.batch_opac_show';
            } elseif ($action === 'opac_hide') {
                $affected = Collection::whereIn('ID', $ids)->update(['IsOPAC' => false]);
                $messageAction = 'collection.batch_opac_hide';
            } elseif ($action === 'restore') {
                $affected = Collection::whereIn('ID', $ids)
                    ->whereNotNull('QuarantinedAt')
                    ->update([
                        'QuarantinedAt' => null,
                        'IsOPAC' => true,
                        'Status_id' => Collection::STATUS_AVAILABLE,
                    ]);
                $messageAction = 'collection.batch_restore';
            } elseif ($action === 'delete_permanent') {
                $affected = Collection::whereIn('ID', $ids)
                    ->whereNotNull('QuarantinedAt')
                    ->delete();
                $messageAction = 'collection.batch_delete_permanent';
            } else {
                $affected = Collection::whereIn('ID', $ids)->update([
                    'QuarantinedAt' => now(),
                    'IsOPAC' => false,
                    'Status_id' => Collection::STATUS_DAMAGED,
                ]);
                $messageAction = 'collection.batch_quarantine';
            }

            AuditLogger::record($request, $messageAction, 'collection', null, [
                'ids' => $ids,
                'action' => $action,
                'affected' => $affected,
            ]);

            return $affected;
        });

        $message = match ($action) {
            'opac_show' => "{$count} eksemplar berhasil ditampilkan di OPAC.",
            'opac_hide' => "{$count} eksemplar berhasil disembunyikan dari OPAC.",
            'quarantine' => "{$count} eksemplar berhasil dipindahkan ke karantina.",
            'restore' => "{$count} eksemplar berhasil dipulihkan dari karantina.",
            'delete_permanent' => "{$count} eksemplar berhasil dihapus permanen.",
        };

        return ApiResponse::success(['affected' => $count], $message);
    }

    public function quarantineCollection(Request $request, int $id): JsonResponse
    {
        $collection = Collection::with('catalog')->find($id);
        if (! $collection) {
            return ApiResponse::error('NOT_FOUND', 'Eksemplar koleksi tidak ditemukan.', 404);
        }

        if (! \App\Support\BranchAccess::canWrite($request->user(), $collection->branch_code ?? null)) {
            return ApiResponse::error(
                'BRANCH_READ_ONLY',
                'Akun Puslit Marihat hanya memiliki akses baca terhadap koleksi PPKS Medan.',
                403
            );
        }

        if ($collection->Status_id === Collection::STATUS_LOANED) {
            return ApiResponse::error('COLLECTION_LOANED', 'Koleksi sedang dipinjam dan tidak dapat dikarantina.', 422);
        }

        if ($collection->IDJILID !== null) {
            return ApiResponse::error('COLLECTION_BOUND', 'Koleksi masih tergabung dalam jilid fisik dan harus dilepas terlebih dahulu.', 422);
        }

        DB::transaction(function () use ($request, $collection) {
            $collection->update([
                'QuarantinedAt' => now(),
                'IsOPAC' => false,
                'Status_id' => Collection::STATUS_DAMAGED,
            ]);

            $this->recordCollectionAudit($request, 'collection.quarantine', $collection->ID, [
                'barcode' => $collection->NomorBarcode,
            ]);
        });

        $collection->refresh()->load('catalog.collections');

        return ApiResponse::success(
            $this->formatCollectionDetail($collection),
            'Eksemplar koleksi berhasil dipindahkan ke karantina.'
        );
    }

    public function restoreCollection(Request $request, int $id): JsonResponse
    {
        $collection = Collection::with('catalog')->find($id);
        if (! $collection) {
            return ApiResponse::error('NOT_FOUND', 'Eksemplar koleksi tidak ditemukan.', 404);
        }

        DB::transaction(function () use ($request, $collection) {
            $collection->update([
                'QuarantinedAt' => null,
                'IsOPAC' => true,
                'Status_id' => Collection::STATUS_AVAILABLE,
            ]);

            $this->recordCollectionAudit($request, 'collection.restore', $collection->ID, [
                'barcode' => $collection->NomorBarcode,
            ]);
        });

        $collection->refresh()->load('catalog.collections');

        return ApiResponse::success(
            $this->formatCollectionDetail($collection),
            'Eksemplar koleksi berhasil dipulihkan dari karantina.'
        );
    }

    public function changeCollectionTitle(Request $request, int $id): JsonResponse
    {
        $collection = Collection::find($id);
        if (! $collection) {
            return ApiResponse::error('NOT_FOUND', 'Eksemplar koleksi tidak ditemukan.', 404);
        }

        if ($collection->QuarantinedAt !== null) {
            return ApiResponse::error(
                'COLLECTION_QUARANTINED',
                'Koleksi di karantina tidak dapat diedit. Pulihkan terlebih dahulu.',
                422
            );
        }

        $data = $request->validate([
            'catalog_id' => ['required', 'integer', 'exists:catalogs,ID'],
        ]);

        $newCatalog = Catalog::findOrFail($data['catalog_id']);

        DB::transaction(function () use ($request, $collection, $newCatalog) {
            $collection->update([
                'Catalog_id' => $newCatalog->ID,
                'Title' => $newCatalog->Title,
                'Author' => $newCatalog->Author,
                'CallNumber' => $newCatalog->CallNumber ?? $collection->CallNumber,
            ]);

            $this->recordCollectionAudit($request, 'collection.change_title', $collection->ID, [
                'barcode' => $collection->NomorBarcode,
                'new_catalog_id' => $newCatalog->ID,
                'new_title' => $newCatalog->Title,
            ]);
        });

        $collection->refresh()->load('catalog.collections');

        return ApiResponse::success(
            $this->formatCollectionDetail($collection),
            'Judul bibliografis eksemplar berhasil diganti.'
        );
    }

    private function formatCollectionDetail(Collection $collection): array
    {
        $catalog = $collection->catalog;
        $history = AuditLog::where('resource', 'collection')
            ->where('resource_id', (string) $collection->ID)
            ->orderByDesc('created_at')
            ->limit(15)
            ->get()
            ->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'user_name' => $log->user_name ?? 'Sistem',
                'action' => $log->action,
                'payload' => $log->payload,
                'created_at' => $log->created_at?->toIso8601String(),
            ])
            ->values();

        return [
            'id' => $collection->ID,
            'barcode' => $collection->NomorBarcode,
            'rfid' => $collection->RFID,
            'no_induk' => $collection->NoInduk,
            'tanggal_pengadaan' => $collection->TanggalPengadaan?->format('Y-m-d'),
            'media_name' => $collection->MediaName,
            'source_name' => $collection->SourceName,
            'source_detail' => $collection->SourceDetail,
            'category_name' => $collection->CategoryName,
            'rule_name' => $collection->RuleName,
            'status_id' => $collection->Status_id,
            'status_label' => $collection->status_label,
            'location_library_name' => $collection->LocationLibraryName,
            'location_name' => $collection->LocationName,
            'currency' => $collection->Currency ?? 'IDR',
            'price' => $collection->Price,
            'serial_edition' => $collection->SerialEdition,
            'serial_publish_date' => $collection->SerialPublishDate?->format('Y-m-d'),
            'serial_accompanying_material' => $collection->SerialAccompanyingMaterial,
            'serial_other_info' => $collection->SerialOtherInfo,
            'is_opac' => (bool) $collection->IsOPAC,
            'loan_duration_days' => $collection->LoanDurationDays,
            'quarantined_at' => $collection->QuarantinedAt?->toIso8601String(),
            'catalog_id' => $collection->Catalog_id,
            'catalog' => $catalog ? [
                'id' => $catalog->ID,
                'bibid' => $catalog->BIBID,
                'control_number' => $catalog->ControlNumber,
                'worksheet_id' => (int) ($catalog->Worksheet_id ?: 1),
                'worksheet_name' => $catalog->worksheet_label,
                'title' => $catalog->Title,
                'title_prefix' => $catalog->TitlePrefix,
                'sub_title' => $catalog->SubTitle,
                'responsibility_statement' => $catalog->ResponsibilityStatement,
                'former_title' => $catalog->FormerTitle,
                'author' => $catalog->Author,
                'author_type' => $catalog->AuthorType,
                'additional_author' => $catalog->AdditionalAuthor,
                'additional_author_type' => $catalog->AdditionalAuthorType,
                'publisher' => $catalog->Publisher,
                'publish_location' => $catalog->PublishLocation,
                'publish_year' => $catalog->PublishYear,
                'current_frequency' => $catalog->CurrentFrequency,
                'former_frequency' => $catalog->FormerFrequency,
                'physical_pages' => $catalog->PhysicalPages,
                'illustration_info' => $catalog->IllustrationInfo,
                'dimensions' => $catalog->Dimensions,
                'accompanying_material' => $catalog->AccompanyingMaterial,
                'isbn' => $catalog->ISBN,
                'issn' => $catalog->ISSN,
                'subject' => $catalog->Subject,
                'subject_type' => $catalog->SubjectType,
                'dewey_no' => $catalog->DeweyNo,
                'call_number' => $catalog->CallNumber,
                'note_type' => $catalog->NoteType,
                'notes' => $catalog->Notes,
                'online_location' => $catalog->OnlineLocation,
                'workflow_status' => $catalog->WorkflowStatus,
                'is_opac' => (bool) $catalog->IsOPAC,
                'cover_url' => $catalog->CoverURL,
                'marc_tags' => $catalog->MarcTags ?? [],
                'collections_count' => $catalog->collections->count(),
                'available_count' => $catalog->collections->where('Status_id', Collection::STATUS_AVAILABLE)->count(),
            ] : null,
            'history' => $history,
        ];
    }

    private function recordCollectionAudit(Request $request, string $action, int $collectionId, array $payload): void
    {
        $user = $request->user();
        AuditLog::create([
            'user_id' => $user?->id,
            'user_name' => $user?->name ?? 'Pustakawan',
            'action' => $action,
            'resource' => 'collection',
            'resource_id' => (string) $collectionId,
            'ip_address' => $request->ip(),
            'payload' => $payload,
            'created_at' => now(),
        ]);
    }
}
