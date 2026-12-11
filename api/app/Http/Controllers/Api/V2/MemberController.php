<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 5), 100);
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');

        $query = Member::withCount(['activeLoans']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('MemberNo', 'like', "%{$search}%")
                    ->orWhere('Fullname', 'like', "%{$search}%")
                    ->orWhere('IdentityNo', 'like', "%{$search}%")
                    ->orWhere('Email', 'like', "%{$search}%");
            });
        }

        if ($status !== null && $status !== '') {
            $query->where('StatusAnggota_id', (int) $status);
        }

        $paginator = $query->orderByDesc('ID')->paginate($perPage);

        $paginator->getCollection()->transform(fn (Member $member) => [
            'id' => $member->ID,
            'member_no' => $member->MemberNo,
            'fullname' => $member->Fullname,
            'identity_no' => $member->IdentityNo,
            'email' => $member->Email,
            'phone' => $member->Phone,
            'address' => $member->Address,
            'photo_url' => $member->PhotoUrl,
            'status_id' => $member->StatusAnggota_id,
            'status_label' => $member->status_label,
            'register_date' => $member->RegisterDate?->format('Y-m-d'),
            'end_date' => $member->EndDate?->format('Y-m-d'),
            'max_quota' => $member->MaxLoanQuota,
            'active_loans_count' => $member->active_loans_count,
            'suspend_until' => $member->SuspendUntil?->format('Y-m-d'),
        ]);

        return ApiResponse::paginated($paginator);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'fullname' => ['required', 'string', 'max:255'],
            'identity_no' => ['required', 'string', 'max:100', 'unique:members,IdentityNo'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'max_quota' => ['nullable', 'integer', 'min:1', 'max:20'],
            'duration_months' => ['nullable', 'integer', 'min:1', 'max:60'],
        ]);

        $now = Carbon::today();
        $memberNo = 'MBR'.$now->format('Ym').str_pad((string) (Member::count() + 1), 4, '0', STR_PAD_LEFT);

        $member = Member::create([
            'MemberNo' => $memberNo,
            'Fullname' => $data['fullname'],
            'IdentityNo' => $data['identity_no'],
            'Email' => $data['email'] ?? null,
            'Phone' => $data['phone'] ?? null,
            'Address' => $data['address'] ?? null,
            'JenisAnggota_id' => 1,
            'StatusAnggota_id' => Member::STATUS_ACTIVE,
            'RegisterDate' => $now->format('Y-m-d'),
            'EndDate' => $now->copy()->addMonths((int) ($data['duration_months'] ?? 12))->format('Y-m-d'),
            'MaxLoanQuota' => (int) ($data['max_quota'] ?? 3),
        ]);

        return ApiResponse::success([
            'id' => $member->ID,
            'member_no' => $member->MemberNo,
            'fullname' => $member->Fullname,
            'status_id' => $member->StatusAnggota_id,
            'status_label' => $member->status_label,
            'end_date' => $member->EndDate?->format('Y-m-d'),
        ], 'Anggota berhasil didaftarkan', 201);
    }

    public function show(int $id): JsonResponse
    {
        $member = Member::with(['activeLoans.collection', 'pelanggaran.collection'])->find($id);

        if (! $member) {
            return ApiResponse::error('MEMBER_NOT_FOUND', 'Data anggota tidak ditemukan.', 404);
        }

        return ApiResponse::success([
            'id' => $member->ID,
            'member_no' => $member->MemberNo,
            'fullname' => $member->Fullname,
            'identity_no' => $member->IdentityNo,
            'email' => $member->Email,
            'phone' => $member->Phone,
            'address' => $member->Address,
            'photo_url' => $member->PhotoUrl,
            'status_id' => $member->StatusAnggota_id,
            'status_label' => $member->status_label,
            'register_date' => $member->RegisterDate?->format('Y-m-d'),
            'end_date' => $member->EndDate?->format('Y-m-d'),
            'max_quota' => $member->MaxLoanQuota,
            'suspend_until' => $member->SuspendUntil?->format('Y-m-d'),
            'active_loans' => $member->activeLoans->map(fn ($item) => [
                'loan_item_id' => $item->ID,
                'barcode' => $item->collection?->NomorBarcode,
                'title' => $item->collection?->Title,
                'due_date' => $item->DueDate?->format('Y-m-d'),
            ]),
            'violations' => $member->pelanggaran->map(fn ($p) => [
                'id' => $p->ID,
                'barcode' => $p->collection?->NomorBarcode,
                'title' => $p->collection?->Title,
                'fine' => $p->JumlahDenda,
                'paid' => $p->Paid,
                'notes' => $p->Notes,
                'date' => $p->CreateDate?->format('Y-m-d'),
            ]),
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $member = Member::find($id);

        if (! $member) {
            return ApiResponse::error('MEMBER_NOT_FOUND', 'Data anggota tidak ditemukan.', 404);
        }

        $data = $request->validate([
            'fullname' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:100'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status_id' => ['sometimes', 'integer', 'in:1,3,5'],
            'extend_months' => ['sometimes', 'integer', 'min:1', 'max:60'],
            'clear_suspend' => ['sometimes', 'boolean'],
        ]);

        if (isset($data['fullname'])) {
            $member->Fullname = $data['fullname'];
        }
        if (array_key_exists('email', $data)) {
            $member->Email = $data['email'];
        }
        if (array_key_exists('phone', $data)) {
            $member->Phone = $data['phone'];
        }
        if (array_key_exists('address', $data)) {
            $member->Address = $data['address'];
        }
        if (isset($data['status_id'])) {
            $member->StatusAnggota_id = $data['status_id'];
        }
        if (isset($data['extend_months'])) {
            $base = $member->EndDate && Carbon::today()->lt($member->EndDate)
                ? Carbon::parse($member->EndDate)
                : Carbon::today();
            $member->EndDate = $base->addMonths($data['extend_months'])->format('Y-m-d');
            $member->StatusAnggota_id = Member::STATUS_ACTIVE;
        }
        if (! empty($data['clear_suspend'])) {
            $member->SuspendUntil = null;
            if ($member->StatusAnggota_id === Member::STATUS_SUSPENDED) {
                $member->StatusAnggota_id = Member::STATUS_ACTIVE;
            }
        }

        $member->save();

        return ApiResponse::success([
            'id' => $member->ID,
            'member_no' => $member->MemberNo,
            'fullname' => $member->Fullname,
            'status_id' => $member->StatusAnggota_id,
            'status_label' => $member->status_label,
            'end_date' => $member->EndDate?->format('Y-m-d'),
            'suspend_until' => $member->SuspendUntil?->format('Y-m-d'),
        ], 'Data anggota diperbarui');
    }
}
