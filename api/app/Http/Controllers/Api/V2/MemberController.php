<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MemberController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 5), 100);
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');
        $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        $query = Member::query()
            ->select([
                'ID',
                'MemberNo',
                'Fullname',
                'IdentityNo',
                'Email',
                'Phone',
                'Address',
                'PhotoUrl',
                'JenisAnggota_id',
                'StatusAnggota_id',
                'RegisterDate',
                'EndDate',
                'MaxLoanQuota',
                'SuspendUntil',
            ])
            ->withCount(['activeLoans']);

        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped, $likeOp) {
                $q->where('MemberNo', $likeOp, "%{$escaped}%")
                    ->orWhere('Fullname', $likeOp, "%{$escaped}%")
                    ->orWhere('IdentityNo', $likeOp, "%{$escaped}%")
                    ->orWhere('Email', $likeOp, "%{$escaped}%");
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
            'jenis_anggota_id' => $member->JenisAnggota_id,
            'jenis_anggota_label' => $member->jenis_anggota_label,
            'loan_duration_days' => $member->loan_duration_days,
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
            'member_no' => ['nullable', 'string', 'max:50', 'unique:members,MemberNo'],
            'identity_type' => ['nullable', 'string', 'max:50'],
            'identity_no' => ['required', 'string', 'max:100', 'unique:members,IdentityNo'],
            'fullname' => ['required', 'string', 'max:255'],
            'place_of_birth' => ['nullable', 'string', 'max:120'],
            'date_of_birth' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:255'],
            'province' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:120'],
            'address_now' => ['nullable', 'string', 'max:255'],
            'province_now' => ['nullable', 'string', 'max:120'],
            'city_now' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:100'],
            'home_phone' => ['nullable', 'string', 'max:100'],
            'gender' => ['nullable', 'string', 'max:32'],
            'education_level' => ['nullable', 'string', 'max:100'],
            'job_name' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'mother_name' => ['nullable', 'string', 'max:150'],
            'institution_name' => ['nullable', 'string', 'max:255'],
            'institution_address' => ['nullable', 'string', 'max:255'],
            'institution_phone' => ['nullable', 'string', 'max:100'],
            'emergency_name' => ['nullable', 'string', 'max:150'],
            'emergency_address' => ['nullable', 'string', 'max:255'],
            'emergency_phone' => ['nullable', 'string', 'max:100'],
            'emergency_relation' => ['nullable', 'string', 'max:100'],
            'jenis_anggota_id' => ['nullable', 'integer', 'in:1,2,3'],
            'marital_status' => ['nullable', 'string', 'max:50'],
            'religion' => ['nullable', 'string', 'max:50'],
            'unit_kerja' => ['nullable', 'string', 'max:150'],
            'register_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:register_date'],
            'status_id' => ['nullable', 'integer', 'in:1,3,5'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'registration_fee' => ['nullable', 'numeric', 'min:0'],
            'is_paid' => ['nullable', 'boolean'],
            'loan_locations' => ['nullable', 'array'],
            'loan_collection_types' => ['nullable', 'array'],
            'max_quota' => ['nullable', 'integer', 'min:5', 'max:50'],
            'duration_months' => ['nullable', 'integer', 'min:1', 'max:60'],
        ]);

        $registerDate = ! empty($data['register_date']) ? Carbon::parse($data['register_date']) : Carbon::today();
        $endDate = ! empty($data['end_date'])
            ? Carbon::parse($data['end_date'])
            : $registerDate->copy()->addMonths((int) ($data['duration_months'] ?? 12));

        $nextSeq = (int) (Member::max('ID') ?? 0) + 1;
        $memberNo = ! empty($data['member_no'])
            ? trim((string) $data['member_no'])
            : 'MBR'.$registerDate->format('Ym').str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

        $member = Member::create([
            'MemberNo' => $memberNo,
            'Fullname' => $data['fullname'],
            'IdentityType' => $data['identity_type'] ?? null,
            'IdentityNo' => $data['identity_no'],
            'PlaceOfBirth' => $data['place_of_birth'] ?? null,
            'DateOfBirth' => $data['date_of_birth'] ?? null,
            'Email' => $data['email'] ?? null,
            'Phone' => $data['phone'] ?? null,
            'HomePhone' => $data['home_phone'] ?? null,
            'Address' => $data['address'] ?? null,
            'Province' => $data['province'] ?? null,
            'City' => $data['city'] ?? null,
            'AddressNow' => $data['address_now'] ?? null,
            'ProvinceNow' => $data['province_now'] ?? null,
            'CityNow' => $data['city_now'] ?? null,
            'Gender' => $data['gender'] ?? null,
            'EducationLevel' => $data['education_level'] ?? null,
            'JobName' => $data['job_name'] ?? null,
            'MotherName' => $data['mother_name'] ?? null,
            'InstitutionName' => $data['institution_name'] ?? null,
            'InstitutionAddress' => $data['institution_address'] ?? null,
            'InstitutionPhone' => $data['institution_phone'] ?? null,
            'EmergencyName' => $data['emergency_name'] ?? null,
            'EmergencyAddress' => $data['emergency_address'] ?? null,
            'EmergencyPhone' => $data['emergency_phone'] ?? null,
            'EmergencyRelation' => $data['emergency_relation'] ?? null,
            'MaritalStatus' => $data['marital_status'] ?? null,
            'Religion' => $data['religion'] ?? null,
            'UnitKerja' => $data['unit_kerja'] ?? null,
            'Notes' => $data['notes'] ?? null,
            'RegistrationFee' => (float) ($data['registration_fee'] ?? 0),
            'IsPaid' => (bool) ($data['is_paid'] ?? false),
            'LoanLocations' => $data['loan_locations'] ?? null,
            'LoanCollectionTypes' => $data['loan_collection_types'] ?? null,
            'JenisAnggota_id' => (int) ($data['jenis_anggota_id'] ?? 1),
            'StatusAnggota_id' => (int) ($data['status_id'] ?? Member::STATUS_ACTIVE),
            'RegisterDate' => $registerDate->format('Y-m-d'),
            'EndDate' => $endDate->format('Y-m-d'),
            'MaxLoanQuota' => max(5, (int) ($data['max_quota'] ?? 5)),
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

        $donations = \App\Models\MemberDonation::where('MemberNo', $member->MemberNo)
            ->orderByDesc('ID')
            ->limit(50)
            ->get(['ID', 'ItemTitle', 'DonorName', 'Quantity', 'DonatedAt', 'Notes'])
            ->map(fn ($d) => [
                'id' => $d->ID,
                'title' => $d->ItemTitle,
                'author' => $d->DonorName,
                'copies' => $d->Quantity ?? 1,
                'donated_at' => $d->DonatedAt?->format('Y-m-d'),
                'notes' => $d->Notes,
            ]);

        $loanHistory = \App\Models\CollectionLoanItem::with('collection:ID,NomorBarcode,Title')
            ->where('member_id', $member->ID)
            ->orderByDesc('ID')
            ->limit(50)
            ->get()
            ->map(fn ($item) => [
                'loan_item_id' => $item->ID,
                'barcode' => $item->collection?->NomorBarcode,
                'title' => $item->collection?->Title,
                'loan_date' => $item->LoanDate?->format('Y-m-d'),
                'due_date' => $item->DueDate?->format('Y-m-d'),
                'return_date' => $item->ActualReturn?->format('Y-m-d'),
                'status' => $item->LoanStatus,
            ]);

        return ApiResponse::success([
            'id' => $member->ID,
            'member_no' => $member->MemberNo,
            'fullname' => $member->Fullname,
            'identity_type' => $member->IdentityType,
            'identity_no' => $member->IdentityNo,
            'place_of_birth' => $member->PlaceOfBirth,
            'date_of_birth' => $member->DateOfBirth?->format('Y-m-d'),
            'gender' => $member->Gender,
            'email' => $member->Email,
            'phone' => $member->Phone,
            'home_phone' => $member->HomePhone,
            'address' => $member->Address,
            'province' => $member->Province,
            'city' => $member->City,
            'address_now' => $member->AddressNow,
            'province_now' => $member->ProvinceNow,
            'city_now' => $member->CityNow,
            'education_level' => $member->EducationLevel,
            'job_name' => $member->JobName,
            'mother_name' => $member->MotherName,
            'institution_name' => $member->InstitutionName,
            'emergency_name' => $member->EmergencyName,
            'emergency_phone' => $member->EmergencyPhone,
            'emergency_relation' => $member->EmergencyRelation,
            'marital_status' => $member->MaritalStatus,
            'religion' => $member->Religion,
            'unit_kerja' => $member->UnitKerja,
            'notes' => $member->Notes,
            'registration_fee' => (float) ($member->RegistrationFee ?? 0),
            'is_paid' => (bool) ($member->IsPaid ?? false),
            'photo_url' => $member->PhotoUrl,
            'jenis_anggota_id' => $member->JenisAnggota_id,
            'jenis_anggota_label' => $member->jenis_anggota_label,
            'loan_duration_days' => $member->loan_duration_days,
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
            'loan_history' => $loanHistory,
            'donations' => $donations,
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $member = Member::find($id);

        if (! $member) {
            return ApiResponse::error('MEMBER_NOT_FOUND', 'Data anggota tidak ditemukan.', 404);
        }

        if (! \App\Support\BranchAccess::canWrite($request->user(), $member->branch_code ?? null)) {
            return ApiResponse::error(
                'BRANCH_READ_ONLY',
                'Akun Puslit Marihat hanya memiliki akses baca terhadap data PPKS Medan.',
                403
            );
        }

        $data = $request->validate([
            'fullname' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:100'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'place_of_birth' => ['sometimes', 'nullable', 'string', 'max:120'],
            'date_of_birth' => ['sometimes', 'nullable', 'date'],
            'gender' => ['sometimes', 'nullable', 'string', 'max:32'],
            'institution_name' => ['sometimes', 'nullable', 'string', 'max:200'],
            'unit_kerja' => ['sometimes', 'nullable', 'string', 'max:150'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'max_quota' => ['sometimes', 'integer', 'min:5', 'max:50'],
            'jenis_anggota_id' => ['sometimes', 'integer', 'in:1,2,3'],
            'status_id' => ['sometimes', 'integer', 'in:1,3,5'],
            'extend_months' => ['sometimes', 'integer', 'min:1', 'max:60'],
            'clear_suspend' => ['sometimes', 'boolean'],
            'reset_password' => ['sometimes', 'boolean'],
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
        if (array_key_exists('place_of_birth', $data)) {
            $member->PlaceOfBirth = $data['place_of_birth'];
        }
        if (array_key_exists('date_of_birth', $data)) {
            $member->DateOfBirth = $data['date_of_birth'];
        }
        if (array_key_exists('gender', $data)) {
            $member->Gender = $data['gender'];
        }
        if (array_key_exists('institution_name', $data)) {
            $member->InstitutionName = $data['institution_name'];
        }
        if (array_key_exists('unit_kerja', $data)) {
            $member->UnitKerja = $data['unit_kerja'];
        }
        if (array_key_exists('notes', $data)) {
            $member->Notes = $data['notes'];
        }
        if (isset($data['max_quota'])) {
            $member->MaxLoanQuota = max(5, (int) $data['max_quota']);
        }
        if (isset($data['jenis_anggota_id'])) {
            $member->JenisAnggota_id = (int) $data['jenis_anggota_id'];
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
        $passwordReset = false;
        if (! empty($data['reset_password'])) {
            $member->Password = \Illuminate\Support\Facades\Hash::make('member123');
            $passwordReset = true;
        }

        $member->save();

        if ($passwordReset) {
            \App\Support\AuditLogger::record($request, 'member.reset_password', 'members', $member->ID, [
                'member_no' => $member->MemberNo,
            ]);
        }

        return ApiResponse::success([
            'id' => $member->ID,
            'member_no' => $member->MemberNo,
            'fullname' => $member->Fullname,
            'max_quota' => $member->MaxLoanQuota,
            'status_id' => $member->StatusAnggota_id,
            'status_label' => $member->status_label,
            'end_date' => $member->EndDate?->format('Y-m-d'),
            'suspend_until' => $member->SuspendUntil?->format('Y-m-d'),
            'password_reset' => $passwordReset,
        ], $passwordReset ? 'Password keanggotaan online direset menjadi member123.' : 'Data anggota diperbarui');
    }

    public function renewals(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 5), 100);
        $search = trim((string) $request->query('search', ''));
        $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        $query = Member::query()
            ->select([
                'ID',
                'MemberNo',
                'Fullname',
                'RegisterDate',
                'EndDate',
                'StatusAnggota_id',
                'RegistrationFee',
                'IsPaid',
                'UpdateDate',
            ]);

        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped, $likeOp) {
                $q->where('MemberNo', $likeOp, "%{$escaped}%")
                    ->orWhere('Fullname', $likeOp, "%{$escaped}%");
            });
        }

        $paginator = $query->orderByDesc('UpdateDate')->orderByDesc('ID')->paginate($perPage);

        $paginator->getCollection()->transform(fn (Member $m) => [
            'id' => $m->ID,
            'member_no' => $m->MemberNo,
            'fullname' => $m->Fullname,
            'register_date' => $m->RegisterDate?->format('Y-m-d'),
            'end_date' => $m->EndDate?->format('Y-m-d'),
            'status_id' => $m->StatusAnggota_id,
            'status_label' => $m->status_label,
            'fee' => (float) ($m->RegistrationFee ?? 0),
            'is_paid' => (bool) ($m->IsPaid ?? false),
            'updated_at' => $m->UpdateDate?->format('Y-m-d H:i'),
        ]);

        return ApiResponse::paginated($paginator);
    }

    public function batchAction(Request $request): JsonResponse
    {
        $data = $request->validate([
            'action' => ['required', 'string', 'in:activate,suspend,extend'],
            'member_ids' => ['required', 'array', 'min:1', 'max:200'],
            'member_ids.*' => ['integer'],
            'extend_months' => ['nullable', 'integer', 'min:1', 'max:60'],
        ]);

        $ids = array_values(array_unique($data['member_ids']));
        $affected = 0;

        DB::transaction(function () use ($data, $ids, &$affected) {
            if ($data['action'] === 'activate') {
                $affected = Member::whereIn('ID', $ids)->update([
                    'StatusAnggota_id' => Member::STATUS_ACTIVE,
                    'SuspendUntil' => null,
                ]);
            } elseif ($data['action'] === 'suspend') {
                $affected = Member::whereIn('ID', $ids)->update([
                    'StatusAnggota_id' => Member::STATUS_SUSPENDED,
                ]);
            } else {
                $months = (int) ($data['extend_months'] ?? 12);
                $members = Member::whereIn('ID', $ids)->get(['ID', 'EndDate', 'StatusAnggota_id']);
                foreach ($members as $member) {
                    $base = $member->EndDate && Carbon::today()->lt($member->EndDate)
                        ? Carbon::parse($member->EndDate)
                        : Carbon::today();
                    $member->EndDate = $base->addMonths($months)->format('Y-m-d');
                    $member->StatusAnggota_id = Member::STATUS_ACTIVE;
                    $member->save();
                    $affected++;
                }
            }
        });

        return ApiResponse::success(['affected' => $affected], "Aksi massal berhasil diterapkan ke {$affected} anggota.");
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $member = Member::withCount('activeLoans')->find($id);

        if (! $member) {
            return ApiResponse::error('MEMBER_NOT_FOUND', 'Data anggota tidak ditemukan.', 404);
        }

        if (! \App\Support\BranchAccess::canWrite($request->user(), $member->branch_code ?? null)) {
            return ApiResponse::error(
                'BRANCH_READ_ONLY',
                'Akun Puslit Marihat hanya memiliki akses baca terhadap data PPKS Medan.',
                403
            );
        }

        if ($member->active_loans_count > 0) {
            return ApiResponse::error(
                'MEMBER_HAS_ACTIVE_LOANS',
                "Anggota tidak dapat dihapus karena masih memiliki {$member->active_loans_count} pinjaman aktif.",
                422
            );
        }

        $member->delete();

        return ApiResponse::success(['id' => $id], 'Data anggota berhasil dihapus.');
    }
}
