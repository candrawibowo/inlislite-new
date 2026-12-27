<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\Catalog;
use App\Models\CatalogFile;
use App\Models\Collection;
use App\Services\CatalogService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CatalogController extends Controller
{
    public function __construct(private readonly CatalogService $catalogService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 5), 100);
        $search = trim((string) $request->query('search', ''));
        $workflowStatus = $request->query('workflow_status');
        $compact = $request->boolean('compact');

        $columns = [
            'ID',
            'BIBID',
            'ControlNumber',
            'Title',
            'Author',
            'PublishLocation',
            'Publisher',
            'PublishYear',
            'PhysicalPages',
            'IllustrationInfo',
            'Dimensions',
            'AccompanyingMaterial',
            'ISBN',
            'Subject',
            'DeweyNo',
            'CallNumber',
            'Worksheet_id',
            'WorkflowStatus',
            'IsOPAC',
        ];

        $likeOp = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $query = Catalog::query()->select($columns);
        if (! $compact) {
            $query->withCount(['collections', 'digitalFiles']);
        }
        if ($request->boolean('has_digital')) {
            $query->whereHas('digitalFiles');
        }
        if ($search !== '') {
            $escaped = addcslashes($search, '\\%_');
            $query->where(function ($q) use ($escaped, $likeOp) {
                $q->where('Title', $likeOp, "%{$escaped}%")
                    ->orWhere('Author', $likeOp, "%{$escaped}%")
                    ->orWhere('BIBID', $likeOp, "%{$escaped}%")
                    ->orWhere('ISBN', $likeOp, "%{$escaped}%")
                    ->orWhere('Subject', $likeOp, "%{$escaped}%")
                    ->orWhere('CallNumber', $likeOp, "%{$escaped}%");
            });
        }
        if ($workflowStatus) {
            $query->where('WorkflowStatus', $workflowStatus);
        }

        $paginator = $query->orderByDesc('ID')->paginate($perPage);
        $paginator->getCollection()->transform(function (Catalog $c) use ($compact) {
            $physParts = array_filter([
                $c->PhysicalPages,
                $c->IllustrationInfo,
                $c->Dimensions,
                $c->AccompanyingMaterial ? "+ {$c->AccompanyingMaterial}" : null,
            ], fn ($v) => is_string($v) && trim($v) !== '');

            return [
                'id' => $c->ID,
                'bibid' => $c->BIBID,
                'control_number' => $c->ControlNumber,
                'title' => $c->Title,
                'author' => $c->Author,
                'publish_location' => $c->PublishLocation,
                'publisher' => $c->Publisher,
                'publish_year' => $c->PublishYear,
                'physical_description' => $physParts ? implode(' ; ', $physParts) : null,
                'isbn' => $c->ISBN,
                'subject' => $c->Subject,
                'dewey_no' => $c->DeweyNo,
                'call_number' => $c->CallNumber,
                'worksheet_id' => (int) ($c->Worksheet_id ?: 1),
                'worksheet_name' => $c->worksheet_label,
                'workflow_status' => $c->WorkflowStatus,
                'is_opac' => $c->IsOPAC,
                'collections_count' => $compact ? 0 : ($c->collections_count ?? 0),
                'digital_files_count' => $compact ? 0 : ($c->digital_files_count ?? 0),
            ];
        });

        return ApiResponse::paginated($paginator);
    }

    public function listDigitalFiles(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 5), 100);
        $search = trim((string) $request->query('search', ''));

        $likeOp = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $query = CatalogFile::with('catalog')->orderByDesc('ID');
        if ($search !== '') {
            $escaped = addcslashes($search, '\\%_');
            $query->where(function ($q) use ($escaped, $likeOp) {
                $q->where('FileName', $likeOp, "%{$escaped}%")
                    ->orWhere('FileType', $likeOp, "%{$escaped}%")
                    ->orWhereHas('catalog', fn ($cq) => $cq->where('Title', $likeOp, "%{$escaped}%")->orWhere('BIBID', $likeOp, "%{$escaped}%"));
            });
        }

        $paginator = $query->paginate($perPage);
        $paginator->getCollection()->transform(fn (CatalogFile $f) => [
            'id' => $f->ID,
            'catalog_id' => $f->Catalog_id,
            'bibid' => $f->catalog?->BIBID,
            'catalog_title' => $f->catalog?->Title ?? '-',
            'file_name' => $f->FileName,
            'file_url' => $f->FileURL,
            'file_type' => $f->FileType,
            'file_size' => $f->FileSize,
            'is_publish' => (bool) $f->IsPublish,
            'created_at' => $f->CreateDate?->format('Y-m-d H:i'),
        ]);

        return ApiResponse::paginated($paginator);
    }

    public function destroyDigitalFile(Request $request, int $id): JsonResponse
    {
        $file = CatalogFile::find($id);
        if (! $file) {
            return ApiResponse::error('DIGITAL_FILE_NOT_FOUND', 'Konten digital tidak ditemukan.', 404);
        }

        $fileName = $file->FileName;
        $catalogId = $file->Catalog_id;
        $file->delete();

        \App\Support\AuditLogger::record($request, 'catalog.digital_file_delete', 'catalog_files', $id, [
            'catalog_id' => $catalogId,
            'file_name' => $fileName,
        ]);

        return ApiResponse::success(['id' => $id], "Konten digital \"{$fileName}\" berhasil dihapus.");
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'worksheet_id' => ['nullable', 'integer', 'between:1,6'],
            'worksheet_name' => ['nullable', 'string', 'max:120'],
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
            'isbn' => ['nullable', 'string', 'max:64'],
            'issn' => ['nullable', 'string', 'max:64'],
            'subject' => ['nullable', 'string', 'max:255'],
            'subject_type' => ['nullable', 'string', 'max:80'],
            'dewey_no' => ['nullable', 'string', 'max:64'],
            'call_number' => ['nullable', 'string', 'max:100'],
            'note_type' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string'],
            'online_location' => ['nullable', 'string', 'max:255'],
            'is_opac' => ['nullable', 'boolean'],
            'marc_tags' => ['nullable', 'array'],
            'copies_count' => ['nullable', 'integer', 'min:0', 'max:50'],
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
            'status_id' => ['nullable', 'integer', 'in:1,3,5'],
            'currency' => ['nullable', 'string', 'max:20'],
            'price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $isOpac = (bool) ($data['is_opac'] ?? false);
        $copies = max(0, (int) ($data['copies_count'] ?? 0));
        $worksheetId = Catalog::resolveWorksheetId($data['worksheet_id'] ?? $data['worksheet_name'] ?? null);

        $result = DB::transaction(function () use ($data, $isOpac, $copies, $worksheetId) {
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
                'WorkflowStatus' => $isOpac ? Catalog::STATUS_READY : Catalog::STATUS_CATALOGING,
                'IsOPAC' => $isOpac,
            ];
            $attrs['MarcTags'] = $data['marc_tags'] ?? Catalog::buildDefaultMarcTags($attrs);
            $catalog = Catalog::create($attrs);

            $barcodes = [];
            for ($i = 0; $i < $copies; $i++) {
                $barcode = ($i === 0 && ! empty($data['barcode']))
                    ? $data['barcode']
                    : $this->catalogService->generateBarcode();
                $noInduk = ($i === 0 && ! empty($data['no_induk']))
                    ? $data['no_induk']
                    : $barcode;

                Collection::create([
                    'NomorBarcode' => $barcode,
                    'RFID' => $i === 0 ? ($data['rfid'] ?? null) : null,
                    'NoInduk' => $noInduk,
                    'TanggalPengadaan' => $data['tanggal_pengadaan'] ?? now()->format('Y-m-d'),
                    'Title' => $catalog->Title,
                    'Author' => $catalog->Author,
                    'CallNumber' => $catalog->CallNumber ?? 'DRAFT',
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
                    'IsOPAC' => $isOpac,
                    'Status_id' => (int) ($data['status_id'] ?? Collection::STATUS_AVAILABLE),
                    'LoanDurationDays' => 7,
                ]);
                $barcodes[] = $barcode;
            }

            return ['catalog' => $catalog, 'barcodes' => $barcodes];
        });

        return ApiResponse::success([
            'id' => $result['catalog']->ID,
            'bibid' => $result['catalog']->BIBID,
            'worksheet_id' => (int) ($result['catalog']->Worksheet_id ?: 1),
            'worksheet_name' => $result['catalog']->worksheet_label,
            'title' => $result['catalog']->Title,
            'workflow_status' => $result['catalog']->WorkflowStatus,
            'barcodes' => $result['barcodes'],
        ], 'Katalog berhasil dibuat', 201);
    }

    public function show(int $id): JsonResponse
    {
        $catalog = Catalog::with(['collections', 'digitalFiles'])->find($id);
        if (! $catalog) {
            return ApiResponse::error('CATALOG_NOT_FOUND', 'Katalog tidak ditemukan.', 404);
        }

        return ApiResponse::success([
            'id' => $catalog->ID,
            'bibid' => $catalog->BIBID,
            'control_number' => $catalog->ControlNumber,
            'worksheet_id' => (int) ($catalog->Worksheet_id ?: 1),
            'worksheet_name' => $catalog->worksheet_label,
            'title' => $catalog->Title,
            'author' => $catalog->Author,
            'publisher' => $catalog->Publisher,
            'publish_location' => $catalog->PublishLocation,
            'publish_year' => $catalog->PublishYear,
            'isbn' => $catalog->ISBN,
            'subject' => $catalog->Subject,
            'dewey_no' => $catalog->DeweyNo,
            'call_number' => $catalog->CallNumber,
            'workflow_status' => $catalog->WorkflowStatus,
            'is_opac' => $catalog->IsOPAC,
            'cover_url' => $catalog->CoverURL,
            'marc_tags' => $catalog->MarcTags ?? Catalog::buildDefaultMarcTags($catalog->toArray()),
            'collections' => $catalog->collections->map(fn ($col) => [
                'id' => $col->ID,
                'barcode' => $col->NomorBarcode,
                'no_induk' => $col->NoInduk,
                'call_number' => $col->CallNumber,
                'status_label' => $col->status_label,
            ]),
            'digital_files' => $catalog->digitalFiles->map(fn (CatalogFile $f) => [
                'id' => $f->ID,
                'file_name' => $f->FileName,
                'file_url' => $f->FileURL,
                'file_type' => $f->FileType,
                'is_publish' => $f->IsPublish,
            ]),
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $catalog = Catalog::find($id);
        if (! $catalog) {
            return ApiResponse::error('CATALOG_NOT_FOUND', 'Katalog tidak ditemukan.', 404);
        }

        if (! \App\Support\BranchAccess::canWrite($request->user(), $catalog->branch_code ?? null)) {
            return ApiResponse::error(
                'BRANCH_READ_ONLY',
                'Akun Puslit Marihat hanya memiliki akses baca terhadap katalog PPKS Medan.',
                403
            );
        }

        $data = $request->validate([
            'worksheet_id' => ['sometimes', 'nullable', 'integer', 'between:1,6'],
            'worksheet_name' => ['sometimes', 'nullable', 'string', 'max:120'],
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'author' => ['sometimes', 'nullable', 'string', 'max:255'],
            'publisher' => ['sometimes', 'nullable', 'string', 'max:255'],
            'publish_location' => ['sometimes', 'nullable', 'string', 'max:120'],
            'publish_year' => ['sometimes', 'nullable', 'string', 'max:16'],
            'isbn' => ['sometimes', 'nullable', 'string', 'max:64'],
            'subject' => ['sometimes', 'nullable', 'string', 'max:255'],
            'dewey_no' => ['sometimes', 'nullable', 'string', 'max:64'],
            'call_number' => ['sometimes', 'nullable', 'string', 'max:100'],
            'workflow_status' => ['sometimes', 'string', 'in:AKUISISI_DRAFT,KATALOGISASI,SIAP_LAYAN,KARANTINA'],
            'marc_tags' => ['sometimes', 'array'],
        ]);

        $map = [
            'title' => 'Title',
            'author' => 'Author',
            'publisher' => 'Publisher',
            'publish_location' => 'PublishLocation',
            'publish_year' => 'PublishYear',
            'isbn' => 'ISBN',
            'subject' => 'Subject',
            'dewey_no' => 'DeweyNo',
            'call_number' => 'CallNumber',
            'workflow_status' => 'WorkflowStatus',
        ];

        foreach ($map as $input => $column) {
            if (array_key_exists($input, $data)) {
                $catalog->{$column} = $data[$input];
            }
        }

        if (
            (array_key_exists('worksheet_id', $data) && $data['worksheet_id'] !== null)
            || (array_key_exists('worksheet_name', $data) && trim((string) $data['worksheet_name']) !== '')
        ) {
            $catalog->Worksheet_id = Catalog::resolveWorksheetId($data['worksheet_id'] ?? $data['worksheet_name'] ?? null);
        }

        if (array_key_exists('marc_tags', $data)) {
            $catalog->MarcTags = $data['marc_tags'];
        } else {
            $catalog->MarcTags = Catalog::buildDefaultMarcTags($catalog->toArray());
        }

        $catalog->save();

        return ApiResponse::success([
            'id' => $catalog->ID,
            'worksheet_id' => (int) ($catalog->Worksheet_id ?: 1),
            'worksheet_name' => $catalog->worksheet_label,
            'title' => $catalog->Title,
            'workflow_status' => $catalog->WorkflowStatus,
            'marc_tags' => $catalog->MarcTags,
        ], 'Metadata katalog berhasil diperbarui');
    }

    public function publish(Request $request, int $id): JsonResponse
    {
        $catalog = Catalog::find($id);
        if (! $catalog) {
            return ApiResponse::error('CATALOG_NOT_FOUND', 'Katalog tidak ditemukan.', 404);
        }

        if (! \App\Support\BranchAccess::canWrite($request->user(), $catalog->branch_code ?? null)) {
            return ApiResponse::error(
                'BRANCH_READ_ONLY',
                'Akun Puslit Marihat hanya memiliki akses baca terhadap katalog PPKS Medan.',
                403
            );
        }

        try {
            $published = $this->catalogService->publishCatalog($catalog);

            return ApiResponse::success([
                'id' => $published->ID,
                'workflow_status' => $published->WorkflowStatus,
                'is_opac' => $published->IsOPAC,
            ], 'Katalog berhasil dipublikasikan ke Siap Layan & OPAC');
        } catch (RuntimeException $e) {
            [$code, $msg] = array_pad(explode(':', $e->getMessage(), 2), 2, $e->getMessage());

            return ApiResponse::error($code, $msg, 422);
        }
    }

    public function storeDigitalAsset(Request $request, int $id): JsonResponse
    {
        $catalog = Catalog::find($id);
        if (! $catalog) {
            return ApiResponse::error('CATALOG_NOT_FOUND', 'Katalog tidak ditemukan.', 404);
        }

        if (! \App\Support\BranchAccess::canWrite($request->user(), $catalog->branch_code ?? null)) {
            return ApiResponse::error(
                'BRANCH_READ_ONLY',
                'Akun Puslit Marihat hanya memiliki akses baca terhadap katalog PPKS Medan.',
                403
            );
        }

        $data = $request->validate([
            'file_name' => ['required', 'string', 'max:255'],
            'file_url' => ['required', 'string', 'max:500'],
            'file_type' => ['nullable', 'string', 'max:64'],
            'is_publish' => ['nullable', 'boolean'],
        ]);

        $file = CatalogFile::create([
            'Catalog_id' => $catalog->ID,
            'FileName' => $data['file_name'],
            'FileURL' => $data['file_url'],
            'FileType' => strtoupper($data['file_type'] ?? 'PDF'),
            'FileSize' => 0,
            'IsPublish' => (bool) ($data['is_publish'] ?? true),
            'CreateDate' => now(),
        ]);

        return ApiResponse::success([
            'id' => $file->ID,
            'file_name' => $file->FileName,
            'file_url' => $file->FileURL,
            'file_type' => $file->FileType,
            'is_publish' => $file->IsPublish,
        ], 'Konten digital berhasil ditautkan', 201);
    }

    public function batchAction(Request $request): JsonResponse
    {
        $data = $request->validate([
            'action' => ['required', 'string', 'in:opac_show,opac_hide,send_to_cataloging,quarantine,restore,delete_permanent,publish'],
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['required', 'integer', 'min:1'],
        ]);

        $affected = $this->catalogService->batchAction($data['action'], $data['ids']);

        return ApiResponse::success([
            'action' => $data['action'],
            'affected_count' => $affected,
        ], "{$affected} katalog berhasil diproses");
    }

    public function suggestAuthority(Request $request): JsonResponse
    {
        $q = (string) $request->query('q', '');

        return ApiResponse::success($this->catalogService->suggestAuthority($q));
    }
}
