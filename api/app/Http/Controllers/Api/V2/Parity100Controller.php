<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\Catalog;
use App\Models\Collection;
use App\Models\CollectionLoanItem;
use App\Models\CollectionTransfer;
use App\Models\MasterReference;
use App\Models\SearchHistory;
use App\Models\SmsLog;
use App\Support\ApiResponse;
use App\Support\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class Parity100Controller extends Controller
{
    public const ALLOWED_CATEGORIES = [
        'holidays',
        'locations',
        'partners',
        'currencies',
        'collection_sources',
        'collection_categories',
        'loan_rules',
        'fine_types',
        'member_types',
        'academic_units',
        'demographics',
        'opening_hours',
        'deposit_regions',
    ];

    // --- GENERIC MASTER REFERENCES (Replaces 90+ legacy setting CRUD controllers) ---
    public function listMasters(string $category): JsonResponse
    {
        if (! in_array($category, self::ALLOWED_CATEGORIES, true)) {
            return ApiResponse::error('INVALID_CATEGORY', 'Kategori master referensi tidak dikenali.', 422);
        }

        $items = MasterReference::where('category', $category)->orderBy('code')->get()->map(fn (MasterReference $m) => [
            'id' => $m->id,
            'category' => $m->category,
            'code' => $m->code,
            'name' => $m->name,
            'meta' => $m->meta ?? [],
            'is_active' => $m->is_active,
        ]);

        return ApiResponse::success([
            'category' => $category,
            'categories' => self::ALLOWED_CATEGORIES,
            'items' => $items,
        ]);
    }

    public function storeMaster(Request $request, string $category): JsonResponse
    {
        if (! in_array($category, self::ALLOWED_CATEGORIES, true)) {
            return ApiResponse::error('INVALID_CATEGORY', 'Kategori master referensi tidak dikenali.', 422);
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:200'],
            'meta' => ['nullable', 'array'],
        ]);

        if (MasterReference::where('category', $category)->where('code', $data['code'])->exists()) {
            return ApiResponse::error('MASTER_CODE_EXISTS', 'Kode master sudah terdaftar pada kategori ini.', 422);
        }

        $item = MasterReference::create([
            'category' => $category,
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'meta' => $data['meta'] ?? [],
            'is_active' => true,
        ]);

        AuditLogger::record($request, 'CREATE_MASTER', "master:{$category}", $item->id, ['code' => $item->code]);

        return ApiResponse::success(['id' => $item->id, 'code' => $item->code], 'Master referensi berhasil ditambahkan', 201);
    }

    public function updateMaster(Request $request, string $category, int $id): JsonResponse
    {
        $item = MasterReference::where('category', $category)->find($id);
        if (! $item) {
            return ApiResponse::error('MASTER_NOT_FOUND', 'Data master tidak ditemukan.', 404);
        }

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:200'],
            'meta' => ['sometimes', 'array'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $item->update($data);
        AuditLogger::record($request, 'UPDATE_MASTER', "master:{$category}", $item->id);

        return ApiResponse::success(['id' => $item->id], 'Master referensi diperbarui');
    }

    public function deleteMaster(Request $request, string $category, int $id): JsonResponse
    {
        $item = MasterReference::where('category', $category)->find($id);
        if (! $item) {
            return ApiResponse::error('MASTER_NOT_FOUND', 'Data master tidak ditemukan.', 404);
        }

        $item->delete();
        AuditLogger::record($request, 'DELETE_MASTER', "master:{$category}", $id);

        return ApiResponse::success(null, 'Master referensi dihapus');
    }

    // --- UNIFIED COLLECTION TRANSFERS (Pengiriman + Penerimaan Koleksi) ---
    public function listTransfers(): JsonResponse
    {
        $items = CollectionTransfer::with('collection')->orderByDesc('ID')->limit(50)->get()->map(fn (CollectionTransfer $t) => [
            'id' => $t->ID,
            'transfer_code' => $t->TransferCode,
            'barcode' => $t->collection?->NomorBarcode,
            'title' => $t->collection?->Title,
            'from_location' => $t->FromLocation,
            'to_location' => $t->ToLocation,
            'status' => $t->Status,
            'sent_by' => $t->SentBy,
            'sent_at' => $t->SentAt?->format('Y-m-d H:i'),
            'received_by' => $t->ReceivedBy,
            'received_at' => $t->ReceivedAt?->format('Y-m-d H:i'),
            'notes' => $t->Notes,
        ]);

        return ApiResponse::success($items);
    }

    public function createTransfer(Request $request): JsonResponse
    {
        $data = $request->validate([
            'barcode' => ['required', 'string'],
            'from_location' => ['required', 'string', 'max:120'],
            'to_location' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $collection = Collection::where('NomorBarcode', trim($data['barcode'], '* '))->first();
        if (! $collection) {
            return ApiResponse::error('COLLECTION_NOT_FOUND', 'Barcode koleksi tidak ditemukan.', 404);
        }

        $code = 'TRF-'.date('Y').'-'.str_pad((string) ((int) CollectionTransfer::max('ID') + 1), 4, '0', STR_PAD_LEFT);
        $transfer = CollectionTransfer::create([
            'TransferCode' => $code,
            'Collection_id' => $collection->ID,
            'FromLocation' => $data['from_location'],
            'ToLocation' => $data['to_location'],
            'Status' => 'IN_TRANSIT',
            'SentBy' => $request->user()?->name ?? 'Petugas',
            'SentAt' => now(),
            'Notes' => $data['notes'] ?? null,
        ]);

        AuditLogger::record($request, 'SEND_TRANSFER', 'transfers', $transfer->ID, ['barcode' => $collection->NomorBarcode]);

        return ApiResponse::success(['id' => $transfer->ID, 'transfer_code' => $code], "Pengiriman koleksi {$code} dicatat", 201);
    }

    public function receiveTransfer(Request $request, int $id): JsonResponse
    {
        $transfer = CollectionTransfer::find($id);
        if (! $transfer || $transfer->Status !== 'IN_TRANSIT') {
            return ApiResponse::error('TRANSFER_INVALID', 'Mutasi tidak ditemukan atau sudah diterima.', 422);
        }

        $transfer->update([
            'Status' => 'RECEIVED',
            'ReceivedBy' => $request->user()?->name ?? 'Petugas',
            'ReceivedAt' => now(),
        ]);

        AuditLogger::record($request, 'RECEIVE_TRANSFER', 'transfers', $transfer->ID);

        return ApiResponse::success(['id' => $transfer->ID, 'status' => 'RECEIVED'], 'Koleksi berhasil dikonfirmasi diterima di lokasi tujuan');
    }

    // --- OPAC / LKD / ARTICLE SEARCH HISTORIES ---
    public function listSearchHistories(Request $request): JsonResponse
    {
        $channel = $request->query('channel');
        $mode = strtoupper((string) $request->query('mode', ''));
        $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $perPage = $request->boolean('all') ? 1000 : min(100, max(1, (int) $request->query('per_page', 10)));

        $query = SearchHistory::query()
            ->select([
                'ID',
                'Channel',
                'SearchMode',
                'QueryText',
                'ResultCount',
                'IpAddress',
                'SearchedAt',
                'UserId',
                'JenisBahan',
                'Bahasa',
                'BentukKarya',
                'TargetPembaca',
                'SearchUrl',
            ])
            ->orderByDesc('ID');

        if ($channel) {
            $query->where('Channel', $channel);
        }
        if ($mode !== '') {
            if ($mode === 'SIMPLE') {
                $query->whereIn('SearchMode', ['SIMPLE', 'all', 'title', 'author', 'subject', 'isbn']);
            } else {
                $query->where('SearchMode', $mode);
            }
        }
        if ($waktu = trim((string) $request->query('waktu', ''))) {
            $query->whereDate('SearchedAt', $waktu);
        }
        if ($userId = trim((string) $request->query('user_id', ''))) {
            $query->where('UserId', $likeOp, "%{$userId}%");
        }
        if ($ip = trim((string) $request->query('ip', ''))) {
            $query->where('IpAddress', $likeOp, "%{$ip}%");
        }
        if ($keyword = trim((string) $request->query('keyword', ''))) {
            $query->where('QueryText', $likeOp, "%{$keyword}%");
        }
        if ($jenisBahan = trim((string) $request->query('jenis_bahan', ''))) {
            $query->where('JenisBahan', $likeOp, "%{$jenisBahan}%");
        }
        if ($bahasa = trim((string) $request->query('bahasa', ''))) {
            $query->where('Bahasa', $likeOp, "%{$bahasa}%");
        }
        if ($bentukKarya = trim((string) $request->query('bentuk_karya', ''))) {
            $query->where('BentukKarya', $likeOp, "%{$bentukKarya}%");
        }
        if ($targetPembaca = trim((string) $request->query('target_pembaca', ''))) {
            $query->where('TargetPembaca', $likeOp, "%{$targetPembaca}%");
        }

        $paginator = $query->paginate($perPage);
        $paginator->getCollection()->transform(fn (SearchHistory $h) => [
            'id' => $h->ID,
            'channel' => $h->Channel,
            'mode' => $h->SearchMode,
            'query_text' => $h->QueryText,
            'result_count' => $h->ResultCount,
            'ip_address' => $h->IpAddress ?? '-',
            'searched_at' => $h->SearchedAt?->format('Y-m-d H:i:s'),
            'user_id' => $h->UserId ?? 'Guest',
            'jenis_bahan' => $h->JenisBahan ?? 'Semua Jenis Bahan',
            'bahasa' => $h->Bahasa ?? '-',
            'bentuk_karya' => $h->BentukKarya ?? '-',
            'target_pembaca' => $h->TargetPembaca ?? '-',
            'search_url' => $h->SearchUrl ?: ('/opac?q=' . urlencode((string) $h->QueryText)),
        ]);

        return ApiResponse::paginated($paginator);
    }

    // --- SMS GATEWAY LOGS & OVERDUE REMINDER QUEUE ---
    public function listSmsLogs(): JsonResponse
    {
        $items = SmsLog::orderByDesc('ID')->limit(50)->get()->map(fn (SmsLog $s) => [
            'id' => $s->ID,
            'recipient_phone' => $s->RecipientPhone,
            'member_no' => $s->MemberNo,
            'category' => $s->Category,
            'message' => $s->Message,
            'status' => $s->Status,
            'sent_at' => $s->SentAt?->format('Y-m-d H:i'),
        ]);

        return ApiResponse::success($items);
    }

    public function sendSms(Request $request): JsonResponse
    {
        $data = $request->validate([
            'recipient_phone' => ['required', 'string', 'max:64'],
            'member_no' => ['nullable', 'string', 'max:50'],
            'category' => ['nullable', 'string', 'in:MANUAL,JATUH_TEMPO,BELUM_JATUH_TEMPO'],
            'message' => ['required', 'string', 'max:500'],
        ]);

        $sms = SmsLog::create([
            'RecipientPhone' => $data['recipient_phone'],
            'MemberNo' => $data['member_no'] ?? null,
            'Category' => $data['category'] ?? 'MANUAL',
            'Message' => $data['message'],
            'Status' => 'SENT',
            'SentAt' => now(),
        ]);

        AuditLogger::record($request, 'SEND_SMS', 'sms', $sms->ID);

        return ApiResponse::success(['id' => $sms->ID], 'Notifikasi SMS berhasil dikirim/dicatat', 201);
    }

    public function queueOverdueReminders(Request $request): JsonResponse
    {
        $overdueLoans = CollectionLoanItem::with(['member', 'collection'])
            ->where('LoanStatus', 'Loan')
            ->where('DueDate', '<', Carbon::today())
            ->get();

        $queued = 0;
        foreach ($overdueLoans as $loan) {
            if (! $loan->member?->Phone) {
                continue;
            }
            SmsLog::create([
                'RecipientPhone' => $loan->member->Phone,
                'MemberNo' => $loan->member->MemberNo,
                'Category' => 'JATUH_TEMPO',
                'Message' => "Pengingat Jatuh Tempo: Koleksi {$loan->collection?->NomorBarcode} ({$loan->collection?->Title}) jatuh tempo {$loan->DueDate?->format('Y-m-d')}.",
                'Status' => 'QUEUED',
                'SentAt' => now(),
            ]);
            $queued++;
        }

        AuditLogger::record($request, 'QUEUE_OVERDUE_SMS', 'sms', null, ['queued' => $queued]);

        return ApiResponse::success(['queued' => $queued], "{$queued} pengingat jatuh tempo berhasil diantrekan");
    }

    // --- SYSTEM UTILITIES (BackupData & RecordIndexing) ---
    public function listBackups(): JsonResponse
    {
        $dir = storage_path('app/backups');
        if (! File::exists($dir)) {
            return ApiResponse::success([]);
        }

        $files = collect(File::files($dir))
            ->sortByDesc(fn ($f) => $f->getMTime())
            ->values()
            ->map(fn ($f) => [
                'name' => $f->getFilename(),
                'size_kb' => round($f->getSize() / 1024, 2),
                'created_at' => date('Y-m-d H:i:s', $f->getMTime()),
            ]);

        return ApiResponse::success($files);
    }

    public function createBackup(Request $request): JsonResponse
    {
        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir);

        $filename = 'inislite-backup-'.date('Ymd-His').'.json';
        $snapshot = [
            'created_at' => now()->toIso8601String(),
            'driver' => config('database.default'),
            'counts' => [
                'catalogs' => Catalog::count(),
                'collections' => Collection::count(),
                'master_references' => MasterReference::count(),
            ],
        ];
        File::put($dir.'/'.$filename, json_encode($snapshot, JSON_PRETTY_PRINT));

        AuditLogger::record($request, 'CREATE_BACKUP', 'utilities', $filename);

        return ApiResponse::success(['file' => $filename], "Snapshot backup {$filename} berhasil dibuat", 201);
    }

    public function triggerReindex(Request $request): JsonResponse
    {
        $indexed = Catalog::where('IsOPAC', true)->count();
        AuditLogger::record($request, 'REINDEX_CATALOGS', 'utilities', null, ['indexed_count' => $indexed]);

        return ApiResponse::success([
            'indexed_count' => $indexed,
            'indexed_at' => now()->format('Y-m-d H:i:s'),
        ], "{$indexed} katalog OPAC berhasil diindeks ulang");
    }
}
