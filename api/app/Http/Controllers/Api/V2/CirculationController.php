<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\CollectionLoanItem;
use App\Services\CirculationService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CirculationController extends Controller
{
    public function __construct(private readonly CirculationService $circulationService)
    {
    }

    public function memberEligibility(string $memberNo): JsonResponse
    {
        try {
            $result = $this->circulationService->evaluateMemberEligibility($memberNo);

            return ApiResponse::success($result);
        } catch (RuntimeException $e) {
            return ApiResponse::error('MEMBER_NOT_FOUND', 'Anggota dengan nomor tersebut tidak ditemukan.', 404);
        }
    }

    public function checkCollection(string $barcode): JsonResponse
    {
        try {
            $result = $this->circulationService->checkCollection($barcode);

            return ApiResponse::success($result);
        } catch (RuntimeException $e) {
            return ApiResponse::error('COLLECTION_NOT_FOUND', 'Koleksi dengan barcode tersebut tidak ditemukan.', 404);
        }
    }

    public function storeLoan(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'member_no' => ['required', 'string', 'max:64'],
            'barcodes' => ['required', 'array', 'min:1', 'max:50'],
            'barcodes.*' => ['required', 'string', 'max:64'],
        ]);

        try {
            $result = $this->circulationService->createLoan(
                $payload['member_no'],
                $payload['barcodes'],
                $request->user()?->id
            );

            return ApiResponse::success($result, 'Transaksi peminjaman berhasil disimpan', 201);
        } catch (RuntimeException $e) {
            [$code, $msg] = array_pad(explode(':', $e->getMessage(), 2), 2, $e->getMessage());

            return ApiResponse::error($code, $msg, 422);
        }
    }

    public function previewReturn(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'barcodes' => ['required', 'array', 'min:1', 'max:50'],
            'barcodes.*' => ['required', 'string', 'max:64'],
            'return_date' => ['nullable', 'date'],
        ]);

        try {
            $result = $this->circulationService->previewReturn(
                $payload['barcodes'],
                $payload['return_date'] ?? null
            );

            return ApiResponse::success($result);
        } catch (RuntimeException $e) {
            [$code, $msg] = array_pad(explode(':', $e->getMessage(), 2), 2, $e->getMessage());

            return ApiResponse::error($code, $msg, 422);
        }
    }

    public function commitReturn(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.barcode' => ['required', 'string', 'max:64'],
            'items.*.fine_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.suspend_days' => ['nullable', 'integer', 'min:0'],
            'items.*.paid' => ['nullable', 'boolean'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
            'return_date' => ['nullable', 'date'],
        ]);

        try {
            $result = $this->circulationService->commitReturn(
                $payload['items'],
                $request->user()?->id,
                $payload['return_date'] ?? null
            );

            return ApiResponse::success($result, 'Pengembalian berhasil disimpan');
        } catch (RuntimeException $e) {
            [$code, $msg] = array_pad(explode(':', $e->getMessage(), 2), 2, $e->getMessage());

            return ApiResponse::error($code, $msg, 422);
        }
    }

    public function recentLoans(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 5), 100);
        $status = $request->query('status');
        $search = trim((string) $request->query('search', ''));
        $criteria = (string) $request->query('criteria', 'all');
        $extendedOnly = $request->boolean('extended_only');
        $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        $query = CollectionLoanItem::query()
            ->select([
                'ID',
                'CollectionLoan_id',
                'member_id',
                'Collection_id',
                'LoanDate',
                'DueDate',
                'ActualReturn',
                'LateDays',
                'LoanStatus',
            ])
            ->with([
                'member:ID,MemberNo,Fullname',
                'collection:ID,NomorBarcode,Title,Author,Catalog_id,LocationLibraryName',
                'collection.catalog:ID,Publisher',
                'loan:ID,ExtendCount',
            ])
            ->orderByDesc('ID');

        if ($status && in_array($status, ['Loan', 'Return'], true)) {
            $query->where('LoanStatus', $status);
        }

        if ($extendedOnly) {
            $query->whereHas('loan', fn ($q) => $q->where('ExtendCount', '>', 0));
        }

        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped, $criteria, $likeOp) {
                match ($criteria) {
                    'member_no' => $q->whereHas('member', fn ($mq) => $mq->where('MemberNo', $likeOp, "%{$escaped}%")),
                    'member_name' => $q->whereHas('member', fn ($mq) => $mq->where('Fullname', $likeOp, "%{$escaped}%")),
                    'loan_id' => $q->where('CollectionLoan_id', $likeOp, "%{$escaped}%"),
                    'barcode' => $q->whereHas('collection', fn ($cq) => $cq->where('NomorBarcode', $likeOp, "%{$escaped}%")),
                    'title' => $q->whereHas('collection', fn ($cq) => $cq->where('Title', $likeOp, "%{$escaped}%")),
                    default => $q->where('CollectionLoan_id', $likeOp, "%{$escaped}%")
                        ->orWhereHas('member', fn ($mq) => $mq->where('MemberNo', $likeOp, "%{$escaped}%")->orWhere('Fullname', $likeOp, "%{$escaped}%"))
                        ->orWhereHas('collection', fn ($cq) => $cq->where('NomorBarcode', $likeOp, "%{$search}%")->orWhere('Title', $likeOp, "%{$search}%")),
                };
            });
        }

        $paginator = $query->paginate($perPage);
        $paginator->getCollection()->transform(fn (CollectionLoanItem $item) => [
            'id' => $item->ID,
            'loan_id' => $item->CollectionLoan_id,
            'member_no' => $item->member?->MemberNo,
            'member_name' => $item->member?->Fullname,
            'barcode' => $item->collection?->NomorBarcode,
            'title' => $item->collection?->Title,
            'author' => $item->collection?->Author,
            'publisher' => $item->collection?->catalog?->Publisher,
            'location_library' => $item->collection?->LocationLibraryName,
            'loan_date' => $item->LoanDate?->format('Y-m-d'),
            'due_date' => $item->DueDate?->format('Y-m-d'),
            'actual_return' => $item->ActualReturn?->format('Y-m-d'),
            'late_days' => $item->LateDays,
            'extend_count' => (int) ($item->loan?->ExtendCount ?? 0),
            'status' => $item->LoanStatus,
        ]);

        return ApiResponse::paginated($paginator);
    }

    public function destroyLoanItem(int $id): JsonResponse
    {
        $item = CollectionLoanItem::find($id);
        if (! $item) {
            return ApiResponse::error('LOAN_ITEM_NOT_FOUND', 'Transaksi sirkulasi tidak ditemukan.', 404);
        }

        DB::transaction(function () use ($item) {
            if ($item->LoanStatus === 'Loan' && $item->Collection_id) {
                Collection::where('ID', $item->Collection_id)->update(['Status_id' => Collection::STATUS_AVAILABLE]);
            }
            $item->delete();
        });

        return ApiResponse::success(['id' => $id], 'Item transaksi sirkulasi berhasil dihapus.');
    }
}
