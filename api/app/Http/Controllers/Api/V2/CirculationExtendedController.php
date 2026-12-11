<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\CollectionBooking;
use App\Models\CollectionLoan;
use App\Models\CollectionLoanItem;
use App\Models\Member;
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
            'barcode' => ['required', 'string'],
            'extend_days' => ['nullable', 'integer', 'min:1', 'max:30'],
        ]);

        $collection = Collection::where('NomorBarcode', trim($data['barcode'], '* '))->first();
        if (! $collection) {
            return ApiResponse::error('COLLECTION_NOT_FOUND', 'Barcode koleksi tidak ditemukan.', 404);
        }

        $loanItem = CollectionLoanItem::where('Collection_id', $collection->ID)
            ->where('LoanStatus', 'Loan')
            ->latest('ID')
            ->first();

        if (! $loanItem) {
            return ApiResponse::error('NO_ACTIVE_LOAN', 'Koleksi ini tidak sedang dipinjam.', 422);
        }

        $days = (int) ($data['extend_days'] ?? 7);
        $newDueDate = Carbon::parse($loanItem->DueDate)->addDays($days);

        DB::transaction(function () use ($loanItem, $newDueDate) {
            $loanItem->update(['DueDate' => $newDueDate]);
            CollectionLoan::where('ID', $loanItem->CollectionLoan_id)->increment('ExtendCount');
        });

        return ApiResponse::success([
            'loan_item_id' => $loanItem->ID,
            'barcode' => $collection->NomorBarcode,
            'title' => $collection->Title,
            'new_due_date' => $newDueDate->format('Y-m-d'),
        ], "Perpanjangan berhasil hingga {$newDueDate->format('Y-m-d')}");
    }

    // --- BOOKING / KOLEKSI DIPESAN ---
    public function listBookings(): JsonResponse
    {
        $items = CollectionBooking::with(['member', 'collection'])
            ->orderByDesc('ID')
            ->limit(50)
            ->get()
            ->map(fn (CollectionBooking $b) => [
                'id' => $b->ID,
                'member_no' => $b->member?->MemberNo,
                'member_name' => $b->member?->Fullname,
                'barcode' => $b->collection?->NomorBarcode,
                'title' => $b->collection?->Title,
                'booked_at' => $b->BookedAt?->format('Y-m-d H:i'),
                'expires_at' => $b->ExpiresAt?->format('Y-m-d H:i'),
                'status' => $b->Status,
            ]);

        return ApiResponse::success($items);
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

        $booking = CollectionBooking::create([
            'Member_id' => $member->ID,
            'Collection_id' => $collection->ID,
            'BookedAt' => now(),
            'ExpiresAt' => now()->addHours(48),
            'Status' => 'PENDING',
        ]);

        return ApiResponse::success(['id' => $booking->ID], 'Booking koleksi berhasil dicatat', 201);
    }

    public function fulfillBooking(Request $request, int $id): JsonResponse
    {
        $booking = CollectionBooking::with(['member', 'collection'])->find($id);
        if (! $booking || $booking->Status !== 'PENDING') {
            return ApiResponse::error('BOOKING_INVALID', 'Booking tidak ditemukan atau sudah diproses.', 422);
        }

        try {
            $loan = $this->circulationService->createLoan(
                $booking->member->MemberNo,
                [$booking->collection->NomorBarcode],
                $request->user()?->id
            );
            $booking->update(['Status' => 'FULFILLED']);

            return ApiResponse::success([
                'booking_id' => $booking->ID,
                'loan_id' => $loan['loan_id'],
            ], 'Booking berhasil dikonversi menjadi peminjaman');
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
}
