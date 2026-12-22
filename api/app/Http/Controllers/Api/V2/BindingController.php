<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Support\ApiResponse;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BindingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $query = Collection::query()
            ->with('catalog:ID,BIBID,Title,Author,Publisher,PublishYear')
            ->whereNotNull('IDJILID')
            ->whereNull('QuarantinedAt');

        if ($search !== '') {
            $likeOp = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $escaped = addcslashes($search, '\\%_');
            $query->where(function ($q) use ($escaped, $likeOp) {
                $q->where('IDJILID', $likeOp, "%{$escaped}%")
                    ->orWhere('NOMORPANGGILJILID', $likeOp, "%{$escaped}%")
                    ->orWhere('Title', $likeOp, "%{$escaped}%")
                    ->orWhere('NomorBarcode', $likeOp, "%{$escaped}%");
            });
        }

        $rows = $query->orderByDesc('TGLENTRYJILID')->orderByDesc('ID')->get();

        $bundles = $rows
            ->groupBy('IDJILID')
            ->map(function ($group, $idJilid) {
                /** @var Collection $first */
                $first = $group->first();

                return [
                    'id_jilid' => (string) $idJilid,
                    'tahun_jilid' => $first->TahunJilid ?: $this->extractYear((string) $idJilid),
                    'nomor_panggil_jilid' => $first->NOMORPANGGILJILID,
                    'location_name' => $first->LocationName,
                    'catalog_id' => $first->Catalog_id,
                    'bibid' => $first->catalog?->BIBID,
                    'title' => $first->catalog?->Title ?: $first->Title,
                    'author' => $first->catalog?->Author ?: $first->Author,
                    'publisher' => $first->catalog?->Publisher,
                    'publish_year' => $first->catalog?->PublishYear,
                    'eksemplar' => $group->count(),
                    'created_at' => $first->TGLENTRYJILID?->format('Y-m-d H:i'),
                    'created_by' => $first->JILIDCREATEBY,
                ];
            })
            ->values();

        return ApiResponse::success($bundles);
    }

    public function show(string $idJilid): JsonResponse
    {
        $rows = Collection::query()
            ->with('catalog:ID,BIBID,Title,Author,Publisher,PublishYear')
            ->where('IDJILID', $idJilid)
            ->whereNull('QuarantinedAt')
            ->orderBy('ID')
            ->get();

        if ($rows->isEmpty()) {
            return ApiResponse::error('BINDING_NOT_FOUND', "Data jilid {$idJilid} tidak ditemukan.", 404);
        }

        /** @var Collection $first */
        $first = $rows->first();

        return ApiResponse::success([
            'id_jilid' => $first->IDJILID,
            'tahun_jilid' => $first->TahunJilid ?: $this->extractYear((string) $first->IDJILID),
            'nomor_panggil_jilid' => $first->NOMORPANGGILJILID,
            'location_name' => $first->LocationName,
            'catalog_id' => $first->Catalog_id,
            'bibid' => $first->catalog?->BIBID,
            'title' => $first->catalog?->Title ?: $first->Title,
            'eksemplar' => $rows->count(),
            'created_at' => $first->TGLENTRYJILID?->format('Y-m-d H:i'),
            'created_by' => $first->JILIDCREATEBY,
            'items' => $rows->map(fn (Collection $c) => [
                'id' => $c->ID,
                'barcode' => $c->NomorBarcode,
                'no_induk' => $c->NoInduk,
                'title' => $c->Title,
                'author' => $c->Author,
                'serial_edition' => $c->SerialEdition,
                'serial_publish_date' => $c->SerialPublishDate?->format('Y-m-d'),
                'location_name' => $c->LocationName,
                'call_number' => $c->CallNumber,
            ])->values(),
        ]);
    }

    public function candidates(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $serialOnly = $request->boolean('serial_only', false);

        $query = Collection::query()
            ->with('catalog:ID,BIBID,Worksheet_id')
            ->whereNull('IDJILID')
            ->whereNull('QuarantinedAt');

        if ($serialOnly) {
            $query->whereHas('catalog', fn ($q) => $q->where('Worksheet_id', 2));
        }

        if ($search !== '') {
            $likeOp = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $escaped = addcslashes($search, '\\%_');
            $query->where(function ($q) use ($escaped, $likeOp) {
                $q->where('NomorBarcode', $likeOp, "%{$escaped}%")
                    ->orWhere('NoInduk', $likeOp, "%{$escaped}%")
                    ->orWhere('Title', $likeOp, "%{$escaped}%")
                    ->orWhere('SerialEdition', $likeOp, "%{$escaped}%")
                    ->orWhere('CallNumber', $likeOp, "%{$escaped}%");
            });
        }

        $items = $query->orderByDesc('ID')->limit(40)->get()->map(fn (Collection $c) => [
            'id' => $c->ID,
            'barcode' => $c->NomorBarcode,
            'no_induk' => $c->NoInduk,
            'title' => $c->Title,
            'author' => $c->Author,
            'serial_edition' => $c->SerialEdition,
            'serial_publish_date' => $c->SerialPublishDate?->format('Y-m-d'),
            'location_name' => $c->LocationName,
            'call_number' => $c->CallNumber,
            'worksheet_id' => $c->catalog?->Worksheet_id ?? 1,
        ]);

        return ApiResponse::success($items);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tahun_jilid' => ['nullable', 'string', 'regex:/^\d{4}$/'],
            'nomor_panggil_jilid' => ['required', 'string', 'max:120'],
            'location_name' => ['nullable', 'string', 'max:120'],
            'collection_ids' => ['required', 'array', 'min:1', 'max:200'],
            'collection_ids.*' => ['integer', 'min:1'],
        ]);

        $callNo = trim($data['nomor_panggil_jilid']);
        $ids = array_values(array_unique(array_map('intval', $data['collection_ids'])));
        $year = trim((string) ($data['tahun_jilid'] ?? '')) ?: date('Y');
        $userName = $request->user()?->name ?? 'Pustakawan';

        $result = DB::transaction(function () use ($year, $callNo, $data, $ids, $userName) {
            $existsCall = Collection::where('NOMORPANGGILJILID', $callNo)
                ->whereNotNull('IDJILID')
                ->lockForUpdate()
                ->exists();
            if ($existsCall) {
                return ['error' => 'BINDING_CALL_NUMBER_EXISTS', 'message' => "Nomor Panggil Jilid \"{$callNo}\" sudah digunakan."];
            }

            $rows = Collection::whereIn('ID', $ids)->lockForUpdate()->get(['ID', 'NomorBarcode', 'IDJILID', 'QuarantinedAt']);
            if ($rows->count() !== count($ids)) {
                return ['error' => 'COLLECTION_NOT_FOUND', 'message' => 'Sebagian eksemplar yang dipilih tidak ditemukan.'];
            }

            $quarantined = $rows->whereNotNull('QuarantinedAt')->pluck('NomorBarcode')->all();
            if ($quarantined !== []) {
                return ['error' => 'COLLECTION_QUARANTINED', 'message' => 'Eksemplar di karantina tidak dapat dijilid: '.implode(', ', $quarantined)];
            }

            $alreadyBound = $rows->whereNotNull('IDJILID')->pluck('NomorBarcode')->all();
            if ($alreadyBound !== []) {
                return ['error' => 'COLLECTION_ALREADY_BOUND', 'message' => 'Sebagian eksemplar sudah tergabung di jilid lain: '.implode(', ', $alreadyBound)];
            }

            $nextCode = $this->generateIdJilid($year);
            $updates = [
                'IDJILID' => $nextCode,
                'TahunJilid' => $year,
                'NOMORPANGGILJILID' => $callNo,
                'TGLENTRYJILID' => now(),
                'JILIDCREATEBY' => $userName,
            ];
            if (! empty($data['location_name'])) {
                $updates['LocationName'] = trim($data['location_name']);
            }

            Collection::whereIn('ID', $ids)
                ->whereNull('IDJILID')
                ->whereNull('QuarantinedAt')
                ->update($updates);

            return ['id_jilid' => $nextCode];
        });

        if (isset($result['error'])) {
            return ApiResponse::error($result['error'], $result['message'], 422);
        }

        $idJilid = $result['id_jilid'];

        AuditLogger::record($request, 'binding.create', 'collection', null, [
            'id_jilid' => $idJilid,
            'nomor_panggil_jilid' => $callNo,
            'collection_ids' => $ids,
        ]);

        return ApiResponse::success([
            'id_jilid' => $idJilid,
            'eksemplar' => count($ids),
        ], "Jilid baru {$idJilid} berhasil dibuat dengan ".count($ids).' eksemplar.', 201);
    }

    public function update(Request $request, string $idJilid): JsonResponse
    {
        $exists = Collection::where('IDJILID', $idJilid)->whereNull('QuarantinedAt')->exists();
        if (! $exists) {
            return ApiResponse::error('BINDING_NOT_FOUND', "Data jilid {$idJilid} tidak ditemukan.", 404);
        }

        $data = $request->validate([
            'nomor_panggil_jilid' => ['required', 'string', 'max:120'],
            'location_name' => ['nullable', 'string', 'max:120'],
        ]);

        $callNo = trim($data['nomor_panggil_jilid']);
        $dupCall = Collection::where('NOMORPANGGILJILID', $callNo)
            ->where('IDJILID', '!=', $idJilid)
            ->whereNotNull('IDJILID')
            ->exists();
        if ($dupCall) {
            return ApiResponse::error('BINDING_CALL_NUMBER_EXISTS', "Nomor Panggil Jilid \"{$callNo}\" sudah digunakan oleh jilid lain.", 422);
        }

        $updates = ['NOMORPANGGILJILID' => $callNo];
        if (! empty($data['location_name'])) {
            $updates['LocationName'] = trim($data['location_name']);
        }

        $affected = Collection::where('IDJILID', $idJilid)->update($updates);

        AuditLogger::record($request, 'binding.update', 'collection', null, [
            'id_jilid' => $idJilid,
            'nomor_panggil_jilid' => $callNo,
            'affected' => $affected,
        ]);

        return ApiResponse::success(['id_jilid' => $idJilid, 'affected' => $affected], "Data jilid {$idJilid} berhasil diperbarui.");
    }

    public function addItems(Request $request, string $idJilid): JsonResponse
    {
        /** @var Collection|null $first */
        $first = Collection::where('IDJILID', $idJilid)->whereNull('QuarantinedAt')->first();
        if (! $first) {
            return ApiResponse::error('BINDING_NOT_FOUND', "Data jilid {$idJilid} tidak ditemukan.", 404);
        }

        $data = $request->validate([
            'collection_ids' => ['required', 'array', 'min:1', 'max:200'],
            'collection_ids.*' => ['integer', 'min:1'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $data['collection_ids'])));
        $updates = [
            'IDJILID' => $first->IDJILID,
            'TahunJilid' => $first->TahunJilid ?: $this->extractYear((string) $first->IDJILID),
            'NOMORPANGGILJILID' => $first->NOMORPANGGILJILID,
            'TGLENTRYJILID' => now(),
            'JILIDCREATEBY' => $request->user()?->name ?? 'Pustakawan',
        ];
        if ($first->LocationName) {
            $updates['LocationName'] = $first->LocationName;
        }

        $txResult = DB::transaction(function () use ($ids, $updates) {
            $rows = Collection::whereIn('ID', $ids)->lockForUpdate()->get(['ID', 'NomorBarcode', 'IDJILID', 'QuarantinedAt']);
            if ($rows->count() !== count($ids)) {
                return ['error' => 'COLLECTION_NOT_FOUND', 'message' => 'Sebagian eksemplar yang dipilih tidak ditemukan.'];
            }
            $quarantined = $rows->whereNotNull('QuarantinedAt')->pluck('NomorBarcode')->all();
            if ($quarantined !== []) {
                return ['error' => 'COLLECTION_QUARANTINED', 'message' => 'Eksemplar di karantina tidak dapat dijilid: '.implode(', ', $quarantined)];
            }
            $alreadyBound = $rows->whereNotNull('IDJILID')->pluck('NomorBarcode')->all();
            if ($alreadyBound !== []) {
                return ['error' => 'COLLECTION_ALREADY_BOUND', 'message' => 'Sebagian eksemplar sudah tergabung di jilid lain: '.implode(', ', $alreadyBound)];
            }

            $affected = Collection::whereIn('ID', $ids)
                ->whereNull('IDJILID')
                ->whereNull('QuarantinedAt')
                ->update($updates);

            return ['affected' => $affected];
        });

        if (isset($txResult['error'])) {
            return ApiResponse::error($txResult['error'], $txResult['message'], 422);
        }

        $added = (int) ($txResult['affected'] ?? 0);

        AuditLogger::record($request, 'binding.add_items', 'collection', null, [
            'id_jilid' => $idJilid,
            'collection_ids' => $ids,
            'added' => $added,
        ]);

        return ApiResponse::success(['added' => $added], "{$added} eksemplar berhasil ditambahkan ke jilid {$idJilid}.");
    }

    public function removeItem(Request $request, string $idJilid, int $collectionId): JsonResponse
    {
        $item = Collection::where('ID', $collectionId)->where('IDJILID', $idJilid)->first();
        if (! $item) {
            return ApiResponse::error('COLLECTION_NOT_FOUND', 'Eksemplar tidak ditemukan di jilid ini.', 404);
        }

        $item->update([
            'IDJILID' => null,
            'TahunJilid' => null,
            'NOMORPANGGILJILID' => null,
            'TGLENTRYJILID' => null,
            'JILIDCREATEBY' => null,
        ]);

        $remaining = Collection::where('IDJILID', $idJilid)->count();

        AuditLogger::record($request, 'binding.remove_item', 'collection', $collectionId, [
            'id_jilid' => $idJilid,
            'remaining' => $remaining,
        ]);

        return ApiResponse::success(
            ['remaining' => $remaining],
            $remaining === 0
                ? "Eksemplar terakhir dilepas. Jilid {$idJilid} otomatis dibubarkan."
                : "Eksemplar {$item->NomorBarcode} berhasil dilepas dari jilid {$idJilid}."
        );
    }

    public function destroy(Request $request, string $idJilid): JsonResponse
    {
        $affected = Collection::where('IDJILID', $idJilid)->update([
            'IDJILID' => null,
            'TahunJilid' => null,
            'NOMORPANGGILJILID' => null,
            'TGLENTRYJILID' => null,
            'JILIDCREATEBY' => null,
        ]);

        if ($affected === 0) {
            return ApiResponse::error('BINDING_NOT_FOUND', "Data jilid {$idJilid} tidak ditemukan.", 404);
        }

        AuditLogger::record($request, 'binding.delete', 'collection', null, [
            'id_jilid' => $idJilid,
            'affected' => $affected,
        ]);

        return ApiResponse::success(['affected' => $affected], "Jilid {$idJilid} berhasil dihapus ({$affected} eksemplar dilepas).");
    }

    private function generateIdJilid(string $year): string
    {
        $existing = Collection::where('IDJILID', 'like', "%-{$year}")
            ->distinct()
            ->pluck('IDJILID');

        $maxSeq = 0;
        foreach ($existing as $code) {
            if (preg_match('/^(\d+)-'.preg_quote($year, '/').'$/', (string) $code, $m)) {
                $maxSeq = max($maxSeq, (int) $m[1]);
            }
        }

        return str_pad((string) ($maxSeq + 1), 4, '0', STR_PAD_LEFT)."-{$year}";
    }

    private function extractYear(string $idJilid): ?string
    {
        return preg_match('/(\d{4})/', $idJilid, $m) ? $m[1] : null;
    }
}
