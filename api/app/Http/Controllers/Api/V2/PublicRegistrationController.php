<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PublicRegistrationController extends Controller
{
    public function options(): JsonResponse
    {
        $memberTypes = collect([
            [
                'id' => Member::JENIS_UMUM,
                'code' => 'MBR-UMUM',
                'name' => 'Umum',
                'loan_duration_days' => Member::LOAN_DAYS_DEFAULT,
            ],
            [
                'id' => Member::JENIS_MAHASISWA,
                'code' => 'MBR-MHS',
                'name' => 'Mahasiswa/Pelajar',
                'loan_duration_days' => Member::LOAN_DAYS_DEFAULT,
            ],
            [
                'id' => Member::JENIS_STAFF_PPKS,
                'code' => 'MBR-PPKS',
                'name' => 'Staff/Karyawan Kantor PPKS',
                'loan_duration_days' => Member::LOAN_DAYS_STAFF_PPKS,
            ],
        ]);

        return ApiResponse::success([
            'rules' => [
                [
                    'title' => 'Persyaratan Umum Pendaftaran Anggota',
                    'content' => 'Calon anggota wajib mengisi formulir pendaftaran sesuai data identitas resmi (KTP/SIM/Paspor/Kartu Pelajar/KTM) yang masih berlaku.',
                ],
                [
                    'title' => 'Verifikasi & Pengambilan Kartu Anggota',
                    'content' => 'Setelah registrasi online berhasil, status keanggotaan berada pada tahap menunggu verifikasi. Silakan menghubungi petugas layanan keanggotaan untuk verifikasi berkas dan pencetakan kartu anggota.',
                ],
                [
                    'title' => 'Hak & Kewajiban Anggota',
                    'content' => 'Anggota berhak meminjam koleksi sesuai kuota yang ditetapkan dan wajib menjaga serta mengembalikan koleksi tepat waktu sesuai peraturan Perpustakaan Pusat Penelitian Kelapa Sawit.',
                ],
            ],
            'member_types' => $memberTypes,
            'identity_types' => ['KTP / NIK', 'SIM', 'Paspor', 'Kartu Pelajar', 'KTM', 'NIP / NRP'],
            'education_levels' => ['SD', 'SMP', 'SMA/SMK', 'D1', 'D2', 'D3', 'S1', 'S2', 'S3'],
            'jobs' => ['Pelajar', 'Mahasiswa', 'Peneliti', 'PNS', 'Pegawai Swasta', 'Wiraswasta', 'Guru/Dosen', 'Lainnya'],
            'religions' => ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Lainnya'],
            'marital_statuses' => ['Belum Menikah', 'Menikah', 'Cerai Hidup', 'Cerai Mati'],
            'loan_locations' => [
                'Perpustakaan Pusat Penelitian Kelapa Sawit',
                'Perpustakaan Keliling 01',
            ],
            'loan_collection_types' => [
                '** Tidak Diketahui ***',
                'Koleksi Umum',
                'Koleksi Referensi',
            ],
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'identity_type' => ['required', 'string', 'max:50'],
            'identity_no' => ['required', 'string', 'max:64'],
            'jenis_anggota_id' => ['required', 'integer', 'in:1,2,3'],
            'password' => ['nullable', 'string', 'min:6', 'max:120'],
            'email' => ['nullable', 'email', 'max:150'],
            'fullname' => ['required', 'string', 'max:150'],
            'mother_name' => ['nullable', 'string', 'max:150'],
            'place_of_birth' => ['nullable', 'string', 'max:100'],
            'date_of_birth' => ['required', 'date'],
            'gender' => ['required', 'string', 'in:Laki-laki,Perempuan'],
            'address' => ['nullable', 'string', 'max:255'],
            'province' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'address_now' => ['nullable', 'string', 'max:255'],
            'province_now' => ['nullable', 'string', 'max:100'],
            'city_now' => ['nullable', 'string', 'max:100'],
            'education_level' => ['nullable', 'string', 'max:60'],
            'job_name' => ['nullable', 'string', 'max:80'],
            'religion' => ['nullable', 'string', 'max:50'],
            'marital_status' => ['nullable', 'string', 'max:50'],
            'unit_kerja' => ['nullable', 'string', 'max:120'],
            'home_phone' => ['nullable', 'string', 'max:32'],
            'phone' => ['nullable', 'string', 'max:32'],
            'institution_name' => ['nullable', 'string', 'max:150'],
            'institution_address' => ['nullable', 'string', 'max:255'],
            'institution_phone' => ['nullable', 'string', 'max:32'],
            'loan_locations' => ['nullable', 'array'],
            'loan_collection_types' => ['nullable', 'array'],
        ]);

        $identityNo = trim($data['identity_no']);
        $exists = Member::where('IdentityNo', $identityNo)->exists();
        if ($exists) {
            return ApiResponse::error(
                'IDENTITY_EXISTS',
                "Nomor Identitas '{$identityNo}' sudah terdaftar sebelumnya.",
                422
            );
        }

        $registerDate = Carbon::today();
        $endDate = $registerDate->copy()->addYear();

        $member = DB::transaction(function () use ($data, $identityNo, $registerDate, $endDate) {
            $nextSeq = (int) (Member::withTrashed()->max('ID') ?? 0) + 1;
            $memberNo = 'MBR' . $registerDate->format('Ym') . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            while (Member::withTrashed()->where('MemberNo', $memberNo)->exists()) {
                $nextSeq++;
                $memberNo = 'MBR' . $registerDate->format('Ym') . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            }

            $created = Member::create([
                'MemberNo' => $memberNo,
                'Fullname' => mb_strtoupper(trim($data['fullname'])),
                'IdentityType' => trim($data['identity_type']),
                'IdentityNo' => $identityNo,
                'PlaceOfBirth' => $data['place_of_birth'] ?? null,
                'DateOfBirth' => $data['date_of_birth'],
                'Email' => $data['email'] ?? null,
                'Phone' => $data['phone'] ?? null,
                'HomePhone' => $data['home_phone'] ?? null,
                'Address' => $data['address'] ?? null,
                'Province' => $data['province'] ?? null,
                'City' => $data['city'] ?? null,
                'AddressNow' => ($data['address_now'] ?? '') ?: ($data['address'] ?? null),
                'ProvinceNow' => ($data['province_now'] ?? '') ?: ($data['province'] ?? null),
                'CityNow' => ($data['city_now'] ?? '') ?: ($data['city'] ?? null),
                'Gender' => $data['gender'],
                'EducationLevel' => $data['education_level'] ?? null,
                'JobName' => $data['job_name'] ?? null,
                'MotherName' => $data['mother_name'] ?? null,
                'InstitutionName' => $data['institution_name'] ?? null,
                'InstitutionAddress' => $data['institution_address'] ?? null,
                'InstitutionPhone' => $data['institution_phone'] ?? null,
                'MaritalStatus' => $data['marital_status'] ?? null,
                'Religion' => $data['religion'] ?? null,
                'UnitKerja' => $data['unit_kerja'] ?? null,
                'LoanLocations' => $data['loan_locations'] ?? null,
                'LoanCollectionTypes' => $data['loan_collection_types'] ?? null,
                'JenisAnggota_id' => (int) $data['jenis_anggota_id'],
                'StatusAnggota_id' => Member::STATUS_PENDING,
                'RegisterDate' => $registerDate->format('Y-m-d'),
                'EndDate' => $endDate->format('Y-m-d'),
                'MaxLoanQuota' => 5,
            ]);

            if (! empty($data['password'])) {
                $created->Password = Hash::make($data['password']);
                $created->save();
            }

            return $created;
        });

        return ApiResponse::success([
            'id' => $member->ID,
            'member_no' => $member->MemberNo,
            'fullname' => $member->Fullname,
            'register_date' => $member->RegisterDate?->format('Y-m-d'),
            'end_date' => $member->EndDate?->format('Y-m-d'),
            'status_id' => $member->StatusAnggota_id,
        ], 'Pendaftaran anggota berhasil disimpan.', 201);
    }
}
