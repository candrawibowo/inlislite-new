<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\GroupGuest;
use App\Models\Member;
use App\Models\MemberGuest;
use App\Support\ApiResponse;
use App\Support\PublicLibraryLocations;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PublicGuestbookController extends Controller
{
    private const DEFAULT_LIBRARY = 'Perpustakaan Pusat Penelitian Kelapa Sawit';

    private const TUJUAN_KUNJUNGAN_INDIVIDU = [
        'Membaca / Riset',
        'Meminjam Koleksi',
        'Mengembalikan Koleksi',
        'Mencari Informasi / Referensi',
        'Menggunakan Komputer / Internet',
        'Lainnya',
    ];

    private const TUJUAN_KUNJUNGAN_ROMBONGAN = [
        'Kunjungan / Studi Banding',
        'Wisata Literasi / Edukasi',
        'Riset / Penelitian Bersama',
        'Lainnya',
    ];

    private const PROFESI_OPTIONS = [
        'PNS',
        'Pegawai Swasta',
        'Peneliti',
        'Guru',
        'Dosen',
        'Pensiunan',
        'TNI / Polri',
        'Wiraswasta',
        'Pelajar',
        'Mahasiswa',
        'Lainnya',
    ];

    private const PENDIDIKAN_OPTIONS = [
        'SD',
        'SMP (sederajat)',
        'SMA (sederajat)',
        'Diploma (D1/D2/D3)',
        'Sarjana (S1)',
        'Magister (S2)',
        'Doktor (S3)',
        'Lainnya',
    ];

    /**
     * Daftar lokasi & referensi pilihan untuk kiosk Buku Tamu.
     */
    public function options(): JsonResponse
    {
        return ApiResponse::success([
            'libraries' => PublicLibraryLocations::grouped(),
            'tujuan_individu' => self::TUJUAN_KUNJUNGAN_INDIVIDU,
            'tujuan_rombongan' => self::TUJUAN_KUNJUNGAN_ROMBONGAN,
            'profesi' => self::PROFESI_OPTIONS,
            'pendidikan' => self::PENDIDIKAN_OPTIONS,
        ]);
    }

    /**
     * Ringkasan kunjungan hari ini pada lokasi aktif.
     */
    public function stats(Request $request): JsonResponse
    {
        $location = trim((string) $request->query('location', ''));
        $stats = $this->computeTodayStats($location);

        $recentQuery = MemberGuest::query()
            ->whereBetween('VisitedAt', [now()->startOfDay(), now()->endOfDay()])
            ->orderByDesc('ID')
            ->limit(5);

        if ($location !== '') {
            $recentQuery->where('Location', $location);
        }

        $recent = $recentQuery->get([
            'ID as id',
            'MemberNo as member_no',
            'NoPengunjung as no_pengunjung',
            'VisitorName as visitor_name',
            'VisitorType as visitor_type',
            'Purpose as purpose',
            'VisitedAt as visited_at',
        ]);

        return ApiResponse::success([
            ...$stats,
            'recent' => $recent,
        ]);
    }

    /**
     * Validasi nomor anggota untuk Tab Anggota Buku Tamu.
     */
    public function checkMember(Request $request): JsonResponse
    {
        $data = $request->validate([
            'member_no' => ['required', 'string', 'max:50'],
        ]);

        $memberNo = trim($data['member_no']);
        $member = Member::where('MemberNo', $memberNo)
            ->first(['ID', 'MemberNo', 'Fullname', 'PhotoUrl', 'Gender', 'Address', 'StatusAnggota_id']);

        if (! $member) {
            return ApiResponse::error(
                'MEMBER_NOT_FOUND',
                "Nomor anggota '{$memberNo}' tidak terdaftar di sistem.",
                404
            );
        }

        return ApiResponse::success([
            'member_no' => $member->MemberNo,
            'fullname' => $member->Fullname,
            'photo_url' => $member->PhotoUrl,
            'gender' => $member->Gender,
            'address' => $member->Address,
            'status_id' => $member->StatusAnggota_id,
        ], 'Data anggota ditemukan.');
    }

    /**
     * Simpan kunjungan Buku Tamu (Tab Anggota, Non Anggota, atau Rombongan).
     */
    public function submit(Request $request): JsonResponse
    {
        $tab = (string) $request->input('tab', '');
        if (! in_array($tab, ['anggota', 'non_anggota', 'rombongan'], true)) {
            return ApiResponse::error('INVALID_TAB', 'Jenis kunjungan tidak valid.', 422);
        }

        if ($tab === 'rombongan') {
            return $this->storeGroup($request);
        }

        if ($tab === 'anggota') {
            return $this->storeMember($request);
        }

        return $this->storeNonMember($request);
    }

    private function storeMember(Request $request): JsonResponse
    {
        $data = $request->validate([
            'member_no' => ['required', 'string', 'max:50'],
            'tujuan_kunjungan' => ['nullable', 'string', 'max:120'],
            'information' => ['nullable', 'string', 'max:255'],
            'location_library' => ['required', 'string', 'max:150'],
            'location' => ['required', 'string', 'max:120'],
        ]);

        $memberNo = trim($data['member_no']);
        $member = Member::where('MemberNo', $memberNo)
            ->first(['ID', 'MemberNo', 'Fullname', 'Gender', 'Address']);

        if (! $member) {
            return ApiResponse::error(
                'MEMBER_NOT_FOUND',
                "Nomor anggota '{$memberNo}' tidak terdaftar di sistem.",
                422
            );
        }

        $purpose = $this->formatPurpose($data['tujuan_kunjungan'] ?? null, $data['information'] ?? null, 'Membaca / Riset');
        $location = trim($data['location']);
        $locationLibrary = trim($data['location_library']);

        $guest = DB::transaction(fn () => MemberGuest::create([
            'MemberNo' => $member->MemberNo,
            'NoPengunjung' => null,
            'VisitorName' => $member->Fullname,
            'VisitorType' => 'ANGGOTA',
            'JenisAnggota' => null,
            'JenisKelamin' => $member->Gender,
            'Alamat' => $member->Address,
            'Purpose' => $purpose,
            'Location' => $location,
            'LocationLibraryName' => $locationLibrary,
            'VisitedAt' => now(),
        ]));

        return ApiResponse::success([
            'id' => $guest->ID,
            'tab' => 'anggota',
            'visitor_name' => $guest->VisitorName,
            'member_no' => $guest->MemberNo,
            'purpose' => $guest->Purpose,
            'visited_at' => $guest->VisitedAt?->toIso8601String(),
            'stats' => $this->computeTodayStats($location),
        ], 'Terima kasih, kunjungan anggota berhasil dicatat.', 201);
    }

    private function storeNonMember(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'profesi' => ['nullable', 'string', 'max:80'],
            'pendidikan_terakhir' => ['nullable', 'string', 'max:80'],
            'jenis_kelamin' => ['nullable', 'string', 'max:32'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'tujuan_kunjungan' => ['nullable', 'string', 'max:120'],
            'information' => ['nullable', 'string', 'max:255'],
            'location_library' => ['required', 'string', 'max:150'],
            'location' => ['required', 'string', 'max:120'],
        ]);

        $noPengunjung = 'VIS-' . now()->format('YmdHis') . '-' . random_int(100, 999);
        $purposeBase = $this->formatPurpose($data['tujuan_kunjungan'] ?? null, $data['information'] ?? null, 'Kunjungan Umum');
        $metaTags = array_filter([
            ! empty($data['profesi']) ? 'Profesi: ' . trim($data['profesi']) : null,
            ! empty($data['pendidikan_terakhir']) ? 'Pendidikan: ' . trim($data['pendidikan_terakhir']) : null,
        ]);
        $purpose = $metaTags ? ($purposeBase . ' (' . implode(', ', $metaTags) . ')') : $purposeBase;

        $location = trim($data['location']);
        $locationLibrary = trim($data['location_library']);

        $guest = DB::transaction(fn () => MemberGuest::create([
            'MemberNo' => null,
            'NoPengunjung' => $noPengunjung,
            'VisitorName' => trim($data['nama']),
            'VisitorType' => 'UMUM',
            'JenisAnggota' => $data['profesi'] ?? null,
            'JenisKelamin' => $data['jenis_kelamin'] ?? null,
            'Alamat' => $data['alamat'] ?? null,
            'Purpose' => mb_substr($purpose, 0, 250),
            'Location' => $location,
            'LocationLibraryName' => $locationLibrary,
            'VisitedAt' => now(),
        ]));

        return ApiResponse::success([
            'id' => $guest->ID,
            'tab' => 'non_anggota',
            'visitor_name' => $guest->VisitorName,
            'no_pengunjung' => $guest->NoPengunjung,
            'purpose' => $guest->Purpose,
            'visited_at' => $guest->VisitedAt?->toIso8601String(),
            'stats' => $this->computeTodayStats($location),
        ], 'Terima kasih, kunjungan non-anggota berhasil dicatat.', 201);
    }

    private function storeGroup(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama_ketua' => ['required', 'string', 'max:150'],
            'telepon_ketua' => ['nullable', 'string', 'max:60'],
            'asal_instansi' => ['required', 'string', 'max:200'],
            'alamat_instansi' => ['nullable', 'string', 'max:255'],
            'telepon_instansi' => ['nullable', 'string', 'max:60'],
            'email_instansi' => ['nullable', 'email', 'max:150'],
            'count_personel' => ['required', 'integer', 'min:1', 'max:5000'],
            'count_laki' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'count_perempuan' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'tujuan_kunjungan' => ['nullable', 'string', 'max:120'],
            'information' => ['nullable', 'string', 'max:255'],
            'location_library' => ['required', 'string', 'max:150'],
            'location' => ['required', 'string', 'max:120'],
        ]);

        $noPengunjung = 'GRP-' . now()->format('YmdHis') . '-' . random_int(100, 999);
        $purpose = $this->formatPurpose($data['tujuan_kunjungan'] ?? null, $data['information'] ?? null, 'Kunjungan Rombongan');
        $location = trim($data['location']);
        $locationLibrary = trim($data['location_library']);

        $group = DB::transaction(fn () => GroupGuest::create([
            'NoPengunjung' => $noPengunjung,
            'NamaKetua' => trim($data['nama_ketua']),
            'AsalInstansi' => trim($data['asal_instansi']),
            'CountPersonel' => (int) $data['count_personel'],
            'Purpose' => mb_substr($purpose, 0, 250),
            'Location' => $location,
            'LocationLibraryName' => $locationLibrary,
            'TeleponKetua' => $data['telepon_ketua'] ?? null,
            'AlamatInstansi' => $data['alamat_instansi'] ?? null,
            'VisitedAt' => now(),
        ]));

        return ApiResponse::success([
            'id' => $group->ID,
            'tab' => 'rombongan',
            'visitor_name' => $group->NamaKetua,
            'asal_instansi' => $group->AsalInstansi,
            'count_personel' => $group->CountPersonel,
            'no_pengunjung' => $group->NoPengunjung,
            'visited_at' => $group->VisitedAt?->toIso8601String(),
            'stats' => $this->computeTodayStats($location),
        ], 'Terima kasih, kunjungan rombongan berhasil dicatat.', 201);
    }

    private function formatPurpose(?string $tujuan, ?string $info, string $fallback): string
    {
        $parts = array_filter([
            $tujuan ? trim($tujuan) : null,
            $info ? trim($info) : null,
        ]);

        return $parts ? mb_substr(implode(' — ', $parts), 0, 250) : $fallback;
    }

    /**
     * @return array{anggota_today: int, non_anggota_today: int, rombongan_today: int, total_today: int}
     */
    private function computeTodayStats(string $location): array
    {
        $dayStart = now()->startOfDay();
        $dayEnd = now()->endOfDay();

        $indivQuery = MemberGuest::query()->whereBetween('VisitedAt', [$dayStart, $dayEnd]);
        $groupQuery = GroupGuest::query()->whereBetween('VisitedAt', [$dayStart, $dayEnd]);

        if ($location !== '') {
            $indivQuery->where('Location', $location);
            $groupQuery->where('Location', $location);
        }

        $indivCounts = $indivQuery->selectRaw(
            'SUM(CASE WHEN "VisitorType" = \'ANGGOTA\' THEN 1 ELSE 0 END) as anggota_total, ' .
            'SUM(CASE WHEN "VisitorType" != \'ANGGOTA\' THEN 1 ELSE 0 END) as non_anggota_total'
        )->first();

        $anggotaToday = (int) ($indivCounts->anggota_total ?? 0);
        $nonAnggotaToday = (int) ($indivCounts->non_anggota_total ?? 0);
        $rombonganToday = (int) $groupQuery->count();

        return [
            'anggota_today' => $anggotaToday,
            'non_anggota_today' => $nonAnggotaToday,
            'rombongan_today' => $rombonganToday,
            'total_today' => $anggotaToday + $nonAnggotaToday + $rombonganToday,
        ];
    }
}
