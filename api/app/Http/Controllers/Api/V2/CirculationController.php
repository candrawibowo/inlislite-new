<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\CollectionLoanItem;
use App\Services\CirculationService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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
            'member_no' => ['required', 'string'],
            'barcodes' => ['required', 'array', 'min:1'],
            'barcodes.*' => ['required', 'string'],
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
            'barcodes' => ['required', 'array', 'min:1'],
            'barcodes.*' => ['required', 'string'],
        ]);

        try {
            $result = $this->circulationService->previewReturn($payload['barcodes']);

            return ApiResponse::success($result);
        } catch (RuntimeException $e) {
            [$code, $msg] = array_pad(explode(':', $e->getMessage(), 2), 2, $e->getMessage());

            return ApiResponse::error($code, $msg, 422);
        }
    }

    public function commitReturn(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.barcode' => ['required', 'string'],
            'items.*.fine_amount' => ['nullable', 'numeric', 'min:0'],
            'items.*.suspend_days' => ['nullable', 'integer', 'min:0'],
            'items.*.paid' => ['nullable', 'boolean'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $result = $this->circulationService->commitReturn(
                $payload['items'],
                $request->user()?->id
            );

            return ApiResponse::success($result, 'Pengembalian berhasil diproses secara atomik');
        } catch (RuntimeException $e) {
            [$code, $msg] = array_pad(explode(':', $e->getMessage(), 2), 2, $e->getMessage());

            return ApiResponse::error($code, $msg, 422);
        }
    }

    public function recentLoans(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 5), 100);
        $status = $request->query('status');

        $query = CollectionLoanItem::with(['member', 'collection'])->orderByDesc('ID');
        if ($status && in_array($status, ['Loan', 'Return'], true)) {
            $query->where('LoanStatus', $status);
        }

        $paginator = $query->paginate($perPage);
        $paginator->getCollection()->transform(fn (CollectionLoanItem $item) => [
            'id' => $item->ID,
            'loan_id' => $item->CollectionLoan_id,
            'member_no' => $item->member?->MemberNo,
            'member_name' => $item->member?->Fullname,
            'barcode' => $item->collection?->NomorBarcode,
            'title' => $item->collection?->Title,
            'loan_date' => $item->LoanDate?->format('Y-m-d'),
            'due_date' => $item->DueDate?->format('Y-m-d'),
            'actual_return' => $item->ActualReturn?->format('Y-m-d'),
            'late_days' => $item->LateDays,
            'status' => $item->LoanStatus,
        ]);

        return ApiResponse::paginated($paginator);
    }
}
