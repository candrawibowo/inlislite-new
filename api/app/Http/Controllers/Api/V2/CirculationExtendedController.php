<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\CollectionBooking;
use App\Models\CollectionLoan;
use App\Models\CollectionLoanItem;
use App\Models\CollectionTransfer;
use App\Models\Member;
use App\Models\Pelanggaran;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Services\CirculationService;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CirculationExtendedController extends Controller
{
    public function __construct(private readonly CirculationService $circulationService)
    {
    }

    // --- PERPANJANGAN ---
    public function renewLoan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'barcode' => ['required', 'string', 'max:64'],
            'extend_days' => ['nullable', 'integer', 'min:1', 'max:30'],
        ]);

        $days = (int) ($data['extend_days'] ?? 7);

        try {
            $result = DB::transaction(function () use ($data, $days) {
                $collection = Collection::where('NomorBarcode', trim($data['barcode'], "* \t\r\n"))
                    ->lockForUpdate()
                    ->first();
                if (! $collection) {
                    throw new RuntimeException('COLLECTION_NOT_FOUND:Barcode koleksi tidak ditemukan.:404');
                }

                $loanItem = CollectionLoanItem::where('Collection_id', $collection->ID)
                    ->where('LoanStatus', 'Loan')
                    ->lockForUpdate()
                    ->latest('ID')
                    ->first();

                if (! $loanItem) {
                    throw new RuntimeException('NO_ACTIVE_LOAN:Koleksi ini tidak sedang dipinjam.:422');
                }

                $currentDue = Carbon::parse($loanItem->DueDate)->startOfDay();
                $baseDate = $currentDue->gt(Carbon::today()) ? $currentDue : Carbon::today();
                $newDueDate = $baseDate->addDays($days);

                $loanItem->update(['DueDate' => $newDueDate]);
                CollectionLoan::where('ID', $loanItem->CollectionLoan_id)->increment('ExtendCount');

                return [
                    'loan_item_id' => $loanItem->ID,
                    'barcode' => $collection->NomorBarcode,
                    'title' => $collection->Title,
                    'new_due_date' => $newDueDate->format('Y-m-d'),
                ];
            });

            return ApiResponse::success($result, "Perpanjangan berhasil hingga {$result['new_due_date']}");
        } catch (RuntimeException $e) {
            [$code, $msg, $status] = array_pad(explode(':', $e->getMessage(), 3), 3, '422');

            return ApiResponse::error($code, $msg, (int) $status);
        }
    }

    // --- BOOKING / KOLEKSI DIPESAN ---
    public function listBookings(): JsonResponse
    {
        $items = CollectionBooking::query()
            ->with(['member:ID,MemberNo,Fullname', 'collection:ID,NomorBarcode,Title,Catalog_id,LocationName', 'collection.catalog:ID,Publisher'])
            ->orderByDesc('ID')
            ->limit(100)
            ->get()
            ->map(fn (CollectionBooking $b) => [
                'id' => $b->ID,
                'member_no' => $b->member?->MemberNo,
                'member_name' => $b->member?->Fullname,
                'barcode' => $b->collection?->NomorBarcode,
                'title' => $b->collection?->Title,
                'publisher' => $b->collection?->catalog?->Publisher,
                'location_name' => $b->collection?->LocationName,
                'booked_at' => $b->BookedAt?->format('Y-m-d H:i'),
                'expires_at' => $b->ExpiresAt?->format('Y-m-d H:i'),
                'status' => $b->Status,
            ]);

        return ApiResponse::success($items);
    }

    public function deleteBooking(int $id): JsonResponse
    {
        $booking = CollectionBooking::find($id);
        if (! $booking) {
            return ApiResponse::error('BOOKING_NOT_FOUND', 'Data pesanan koleksi tidak ditemukan.', 404);
        }
        $booking->delete();

        return ApiResponse::success(['id' => $id], 'Data pesanan koleksi berhasil dihapus.');
    }

    public function createBooking(Request $request): JsonResponse
    {
        $data = $request->validate([
            'member_no' => ['required', 'string'],
            'barcode' => ['required', 'string'],
        ]);

        $member = Member::where('MemberNo', trim($data['member_no']))->first();
        $collection = Collection::where('NomorBarcode', trim($data['barcode']))->first();

        if (! $member) {
            return ApiResponse::error('MEMBER_NOT_FOUND', 'Nomor anggota tidak ditemukan.', 404);
        }
        if (! $collection) {
            return ApiResponse::error('COLLECTION_NOT_FOUND', 'Barcode koleksi tidak ditemukan.', 404);
        }

        $exists = CollectionBooking::where('Member_id', $member->ID)
            ->where('Collection_id', $collection->ID)
            ->where('Status', 'PENDING')
            ->exists();

        if ($exists) {
            return ApiResponse::error('BOOKING_EXISTS', 'Anggota ini sudah memesan koleksi yang sama dan masih menunggu diproses.', 422);
        }

        $booking = CollectionBooking::create([
            'Member_id' => $member->ID,
            'Collection_id' => $collection->ID,
            'BookedAt' => now(),
            'ExpiresAt' => now()->addHours(48),
            'Status' => 'PENDING',
        ]);

        return ApiResponse::success(['id' => $booking->ID], 'Pesanan koleksi berhasil dicatat.', 201);
    }

    public function fulfillBooking(Request $request, int $id): JsonResponse
    {
        try {
            $result = DB::transaction(function () use ($request, $id) {
                $booking = CollectionBooking::with(['member', 'collection'])
                    ->lockForUpdate()
                    ->find($id);

                if (! $booking || $booking->Status !== 'PENDING') {
                    throw new RuntimeException('BOOKING_INVALID:Pesanan koleksi tidak ditemukan atau sudah diproses.');
                }

                if ($booking->ExpiresAt && now()->gt($booking->ExpiresAt)) {
                    $booking->update(['Status' => 'EXPIRED']);
                    throw new RuntimeException('BOOKING_EXPIRED:Batas waktu pengambilan pesanan sudah berakhir.');
                }

                if (! $booking->member || ! $booking->collection) {
                    throw new RuntimeException('BOOKING_INVALID:Data anggota atau koleksi pada pesanan tidak lengkap.');
                }

                $loan = $this->circulationService->createLoan(
                    $booking->member->MemberNo,
                    [$booking->collection->NomorBarcode],
                    $request->user()?->id
                );
                $booking->update(['Status' => 'FULFILLED']);

                return [
                    'booking_id' => $booking->ID,
                    'loan_id' => $loan['loan_id'],
                ];
            });

            return ApiResponse::success($result, 'Pesanan koleksi berhasil diproses menjadi peminjaman.');
        } catch (RuntimeException $e) {
            [$code, $msg] = array_pad(explode(':', $e->getMessage(), 2), 2, $e->getMessage());

            return ApiResponse::error($code, $msg, 422);
        }
    }

    // --- STOCK OPNAME ---
    public function listStockOpnames(): JsonResponse
    {
        $totalCollections = Collection::count();

        $sessions = StockOpname::withCount('items')->orderByDesc('ID')->get()->map(fn (StockOpname $s) => [
            'id' => $s->ID,
            'session_code' => $s->SessionCode,
            'name' => $s->Name,
            'status' => $s->Status,
            'started_at' => $s->StartedAt?->format('Y-m-d H:i'),
            'completed_at' => $s->CompletedAt?->format('Y-m-d H:i'),
            'scanned_count' => $s->items_count,
            'total_collections' => $totalCollections,
            'missing_count' => max(0, $totalCollections - $s->items_count),
        ]);

        return ApiResponse::success($sessions);
    }

    public function createStockOpname(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $session = StockOpname::create([
            'SessionCode' => 'SO-'.date('Ymd-His'),
            'Name' => $data['name'],
            'StartedAt' => now(),
            'Status' => 'OPEN',
        ]);

        return ApiResponse::success(['id' => $session->ID, 'session_code' => $session->SessionCode], 'Sesi stock opname dibuat', 201);
    }

    public function scanStockOpname(Request $request, int $id): JsonResponse
    {
        $session = StockOpname::find($id);
        if (! $session || $session->Status !== 'OPEN') {
            return ApiResponse::error('SESSION_CLOSED', 'Sesi stock opname tidak ditemukan atau sudah ditutup.', 422);
        }

        $data = $request->validate([
            'barcode' => ['required', 'string'],
            'condition' => ['nullable', 'string', 'in:BAIK,RUSAK'],
        ]);

        $collection = Collection::where('NomorBarcode', trim($data['barcode'], '* '))->first();
        if (! $collection) {
            return ApiResponse::error('COLLECTION_NOT_FOUND', 'Barcode koleksi tidak ditemukan.', 404);
        }

        $item = StockOpnameItem::updateOrCreate(
            ['StockOpname_id' => $session->ID, 'Collection_id' => $collection->ID],
            ['ScannedAt' => now(), 'Condition' => $data['condition'] ?? 'BAIK']
        );

        return ApiResponse::success([
            'id' => $item->ID,
            'barcode' => $collection->NomorBarcode,
            'title' => $collection->Title,
            'condition' => $item->Condition,
            'scanned_total' => $session->items()->count(),
        ], "Koleksi {$collection->NomorBarcode} tercatat dalam stock opname");
    }

    public function closeStockOpname(int $id): JsonResponse
    {
        $session = StockOpname::find($id);
        if (! $session) {
            return ApiResponse::error('SESSION_NOT_FOUND', 'Sesi stock opname tidak ditemukan.', 404);
        }

        $session->update(['Status' => 'CLOSED', 'CompletedAt' => now()]);

        return ApiResponse::success(['id' => $session->ID, 'status' => 'CLOSED'], 'Sesi stock opname ditutup');
    }

    // --- PEMINJAMAN SUSULAN ---
    public function storeLoanContinues(Request $request): JsonResponse
    {
        $data = $request->validate([
            'member_no' => ['required', 'string', 'max:64'],
            'barcodes' => ['required', 'array', 'min:1', 'max:50'],
            'barcodes.*' => ['required', 'string', 'max:64'],
            'loan_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:loan_date'],
        ]);

        try {
            $result = DB::transaction(function () use ($data, $request) {
                $loanResult = $this->circulationService->createLoan(
                    $data['member_no'],
                    $data['barcodes'],
                    $request->user()?->id
                );

                if (! empty($data['loan_date']) || ! empty($data['due_date'])) {
                    $updates = [];
                    if (! empty($data['loan_date'])) {
                        $updates['LoanDate'] = Carbon::parse($data['loan_date'])->format('Y-m-d');
                    }
                    if (! empty($data['due_date'])) {
                        $updates['DueDate'] = Carbon::parse($data['due_date'])->format('Y-m-d');
                    }
                    if ($updates !== []) {
                        CollectionLoanItem::where('CollectionLoan_id', $loanResult['loan_id'])->update($updates);
                    }
                }

                return $loanResult;
            });

            return ApiResponse::success($result, 'Entri peminjaman susulan berhasil disimpan', 201);
        } catch (RuntimeException $e) {
            [$code, $msg] = array_pad(explode(':', $e->getMessage(), 2), 2, $e->getMessage());

            return ApiResponse::error($code, $msg, 422);
        }
    }

    // --- DATA PELANGGARAN ---
    public function listViolations(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 5), 100);
        $search = trim((string) $request->query('search', ''));
        $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        $query = Pelanggaran::query()
            ->select([
                'ID',
                'CollectionLoan_id',
                'JenisPelanggaran_id',
                'JumlahDenda',
                'JumlahSuspend',
                'Paid',
                'Notes',
                'Member_id',
                'Collection_id',
                'CreateDate',
            ])
            ->with([
                'member:ID,MemberNo,Fullname',
                'collection:ID,NomorBarcode,Title',
            ])
            ->orderByDesc('ID');

        if ($search !== '') {
            $query->where(function ($q) use ($search, $likeOp) {
                $q->where('CollectionLoan_id', $likeOp, "%{$search}%")
                    ->orWhereHas('member', fn ($mq) => $mq->where('MemberNo', $likeOp, "%{$search}%")->orWhere('Fullname', $likeOp, "%{$search}%"))
                    ->orWhereHas('collection', fn ($cq) => $cq->where('NomorBarcode', $likeOp, "%{$search}%")->orWhere('Title', $likeOp, "%{$search}%"));
            });
        }

        $paginator = $query->paginate($perPage);
        $paginator->getCollection()->transform(fn (Pelanggaran $p) => [
            'id' => $p->ID,
            'loan_id' => $p->CollectionLoan_id,
            'member_no' => $p->member?->MemberNo,
            'member_name' => $p->member?->Fullname,
            'barcode' => $p->collection?->NomorBarcode,
            'title' => $p->collection?->Title,
            'violation_type' => $p->JenisPelanggaran_id === 1 ? 'Keterlambatan' : 'Kerusakan / Lainnya',
            'fine_amount' => (float) $p->JumlahDenda,
            'suspend_days' => (int) $p->JumlahSuspend,
            'paid' => (bool) $p->Paid,
            'notes' => $p->Notes,
            'created_at' => $p->CreateDate?->format('Y-m-d'),
        ]);

        return ApiResponse::paginated($paginator);
    }

    public function payViolation(int $id): JsonResponse
    {
        $violation = Pelanggaran::find($id);
        if (! $violation) {
            return ApiResponse::error('VIOLATION_NOT_FOUND', 'Data pelanggaran tidak ditemukan.', 404);
        }
        $violation->Paid = true;
        $violation->save();

        return ApiResponse::success(['id' => $violation->ID, 'paid' => true], 'Denda pelanggaran ditandai lunas.');
    }

    public function createViolation(Request $request): JsonResponse
    {
        $data = $request->validate([
            'loan_id' => ['nullable', 'string', 'max:64'],
            'member_no' => ['required', 'string'],
            'barcode' => ['required', 'string'],
            'violation_type_id' => ['required', 'integer', 'in:1,2'],
            'fine_amount' => ['nullable', 'numeric', 'min:0'],
            'suspend_days' => ['nullable', 'integer', 'min:0'],
            'paid' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $member = Member::where('MemberNo', trim($data['member_no']))->first();
        if (! $member) {
            return ApiResponse::error('MEMBER_NOT_FOUND', 'Nomor anggota tidak ditemukan.', 404);
        }

        $collection = Collection::where('NomorBarcode', trim($data['barcode'], '* '))->first();
        if (! $collection) {
            return ApiResponse::error('COLLECTION_NOT_FOUND', 'Nomor barcode koleksi tidak ditemukan.', 404);
        }

        $violation = Pelanggaran::create([
            'CollectionLoan_id' => $data['loan_id'] ?: ('PLG-'.now()->format('YmdHis')),
            'CollectionLoanItem_id' => 0,
            'JenisPelanggaran_id' => (int) $data['violation_type_id'],
            'JumlahDenda' => (float) ($data['fine_amount'] ?? 0),
            'JumlahSuspend' => (int) ($data['suspend_days'] ?? 0),
            'Paid' => (bool) ($data['paid'] ?? false),
            'Notes' => $data['notes'] ?? null,
            'Member_id' => $member->ID,
            'Collection_id' => $collection->ID,
            'CreateDate' => now(),
        ]);

        return ApiResponse::success(['id' => $violation->ID], 'Data pelanggaran berhasil ditambahkan.', 201);
    }

    public function deleteViolation(int $id): JsonResponse
    {
        $violation = Pelanggaran::find($id);
        if (! $violation) {
            return ApiResponse::error('VIOLATION_NOT_FOUND', 'Data pelanggaran tidak ditemukan.', 404);
        }
        $violation->delete();

        return ApiResponse::success(['id' => $id], 'Data pelanggaran berhasil dihapus.');
    }

    public function stockOpnameDetail(int $id): JsonResponse
    {
        $session = StockOpname::find($id);
        if (! $session) {
            return ApiResponse::error('SESSION_NOT_FOUND', 'Sesi stock opname tidak ditemukan.', 404);
        }

        $scanned = StockOpnameItem::query()
            ->with(['collection:ID,NomorBarcode,NoInduk,Title,Author,LocationName,Status_id,RuleName'])
            ->where('StockOpname_id', $session->ID)
            ->orderByDesc('ID')
            ->limit(100)
            ->get();

        $unscanned = Collection::query()
            ->select(['ID', 'NomorBarcode', 'NoInduk', 'Title', 'Author', 'LocationName', 'Status_id', 'RuleName'])
            ->whereNull('QuarantinedAt')
            ->whereNotIn('ID', function ($q) use ($session) {
                $q->select('Collection_id')
                    ->from('stock_opname_items')
                    ->where('StockOpname_id', $session->ID);
            })
            ->orderBy('ID')
            ->limit(100)
            ->get();

        return ApiResponse::success([
            'session' => [
                'id' => $session->ID,
                'session_code' => $session->SessionCode,
                'name' => $session->Name,
                'status' => $session->Status,
                'started_at' => $session->StartedAt?->format('Y-m-d'),
            ],
            'scanned_items' => $scanned->map(fn (StockOpnameItem $item) => [
                'id' => $item->ID,
                'checked_at' => $item->ScannedAt?->format('Y-m-d H:i'),
                'barcode' => $item->collection?->NomorBarcode,
                'no_induk' => $item->collection?->NoInduk,
                'title' => $item->collection?->Title,
                'author' => $item->collection?->Author,
                'location' => $item->collection?->LocationName,
                'status' => $item->collection?->status_label,
                'condition' => $item->Condition,
            ])->values(),
            'unscanned_items' => $unscanned->map(fn (Collection $col) => [
                'id' => $col->ID,
                'barcode' => $col->NomorBarcode,
                'no_induk' => $col->NoInduk,
                'title' => $col->Title,
                'author' => $col->Author,
                'location' => $col->LocationName,
                'status' => $col->status_label,
            ])->values(),
        ]);
    }

    public function deleteStockOpname(int $id): JsonResponse
    {
        $session = StockOpname::find($id);
        if (! $session) {
            return ApiResponse::error('SESSION_NOT_FOUND', 'Sesi stock opname tidak ditemukan.', 404);
        }

        DB::transaction(function () use ($session) {
            StockOpnameItem::where('StockOpname_id', $session->ID)->delete();
            $session->delete();
        });

        return ApiResponse::success(['id' => $id], 'Proyek stock opname berhasil dihapus.');
    }

    public function verifyShipmentByBarcode(Request $request): JsonResponse
    {
        $data = $request->validate([
            'barcode' => ['required', 'string'],
        ]);

        $barcode = trim($data['barcode'], '* ');
        $collection = Collection::where('NomorBarcode', $barcode)->first();
        if (! $collection) {
            return ApiResponse::error('COLLECTION_NOT_FOUND', 'Barcode koleksi tidak ditemukan.', 404);
        }

        $transfer = CollectionTransfer::where('Collection_id', $collection->ID)
            ->where('Status', 'IN_TRANSIT')
            ->latest('ID')
            ->first();

        DB::transaction(function () use ($collection, $transfer, $request) {
            if ($transfer) {
                $transfer->update([
                    'Status' => 'RECEIVED',
                    'ReceivedBy' => $request->user()?->name ?? 'Petugas',
                    'ReceivedAt' => now(),
                ]);
            }
            $collection->update(['Status_id' => Collection::STATUS_AVAILABLE]);
        });

        return ApiResponse::success([
            'barcode' => $collection->NomorBarcode,
            'title' => $collection->Title,
            'status' => 'Tersedia (Siap Layan)',
        ], "Koleksi {$collection->NomorBarcode} berhasil diverifikasi siap layan.");
    }
}
