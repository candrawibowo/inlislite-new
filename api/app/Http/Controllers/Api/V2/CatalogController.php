<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\Catalog;
use App\Models\CatalogFile;
use App\Services\CatalogService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

        $query = Catalog::withCount(['collections', 'digitalFiles']);
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('Title', 'like', "%{$search}%")
                    ->orWhere('Author', 'like', "%{$search}%")
                    ->orWhere('BIBID', 'like', "%{$search}%")
                    ->orWhere('ISBN', 'like', "%{$search}%")
                    ->orWhere('CallNumber', 'like', "%{$search}%");
            });
        }
        if ($workflowStatus) {
            $query->where('WorkflowStatus', $workflowStatus);
        }

        $paginator = $query->orderByDesc('ID')->paginate($perPage);
        $paginator->getCollection()->transform(fn (Catalog $c) => [
            'id' => $c->ID,
            'bibid' => $c->BIBID,
            'control_number' => $c->ControlNumber,
            'title' => $c->Title,
            'author' => $c->Author,
            'publisher' => $c->Publisher,
            'publish_year' => $c->PublishYear,
            'isbn' => $c->ISBN,
            'subject' => $c->Subject,
            'dewey_no' => $c->DeweyNo,
            'call_number' => $c->CallNumber,
            'workflow_status' => $c->WorkflowStatus,
            'is_opac' => $c->IsOPAC,
            'collections_count' => $c->collections_count,
            'digital_files_count' => $c->digital_files_count,
        ]);

        return ApiResponse::paginated($paginator);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:255'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'publish_location' => ['nullable', 'string', 'max:120'],
            'publish_year' => ['nullable', 'string', 'max:16'],
            'isbn' => ['nullable', 'string', 'max:64'],
            'subject' => ['nullable', 'string', 'max:255'],
            'dewey_no' => ['nullable', 'string', 'max:64'],
            'call_number' => ['nullable', 'string', 'max:100'],
            'marc_tags' => ['nullable', 'array'],
        ]);

        $attrs = [
            'ControlNumber' => $this->catalogService->generateControlNumber(),
            'BIBID' => $this->catalogService->generateBibId(),
            'Title' => $data['title'],
            'Author' => $data['author'] ?? null,
            'Publisher' => $data['publisher'] ?? null,
            'PublishLocation' => $data['publish_location'] ?? null,
            'PublishYear' => $data['publish_year'] ?? null,
            'ISBN' => $data['isbn'] ?? null,
            'Subject' => $data['subject'] ?? null,
            'DeweyNo' => $data['dewey_no'] ?? null,
            'CallNumber' => $data['call_number'] ?? null,
            'WorkflowStatus' => Catalog::STATUS_CATALOGING,
            'IsOPAC' => false,
        ];
        $attrs['MarcTags'] = $data['marc_tags'] ?? Catalog::buildDefaultMarcTags($attrs);

        $catalog = Catalog::create($attrs);

        return ApiResponse::success([
            'id' => $catalog->ID,
            'bibid' => $catalog->BIBID,
            'title' => $catalog->Title,
            'workflow_status' => $catalog->WorkflowStatus,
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

        $data = $request->validate([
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

        if (array_key_exists('marc_tags', $data)) {
            $catalog->MarcTags = $data['marc_tags'];
        } else {
            $catalog->MarcTags = Catalog::buildDefaultMarcTags($catalog->toArray());
        }

        $catalog->save();

        return ApiResponse::success([
            'id' => $catalog->ID,
            'title' => $catalog->Title,
            'workflow_status' => $catalog->WorkflowStatus,
            'marc_tags' => $catalog->MarcTags,
        ], 'Metadata katalog berhasil diperbarui');
    }

    public function publish(int $id): JsonResponse
    {
        $catalog = Catalog::find($id);
        if (! $catalog) {
            return ApiResponse::error('CATALOG_NOT_FOUND', 'Katalog tidak ditemukan.', 404);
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
            'action' => ['required', 'string', 'in:send_to_cataloging,quarantine,restore,publish'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer'],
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
