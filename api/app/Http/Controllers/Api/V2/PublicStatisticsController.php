<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\MasterReference;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PublicStatisticsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $periode = (string) $request->query('periode', 'bulanan');
        if (! in_array($periode, ['bulanan', 'tahunan'], true)) {
            return ApiResponse::error('INVALID_PERIOD', 'Jenis periode harus bulanan atau tahunan.', 422);
        }

        $currentYear = (int) now()->format('Y');

        if ($periode === 'tahunan') {
            $fromYear = (int) $request->query('fromTahunan', max(2015, $currentYear - 4));
            $toYear = (int) $request->query('toTahunan', $currentYear);

            if ($fromYear < 2015 || $toYear > $currentYear + 1 || $fromYear > $toYear) {
                return ApiResponse::error(
                    'INVALID_RANGE',
                    'Rentang tahun tidak valid: tahun awal tidak boleh lebih besar dari tahun akhir.',
                    422
                );
            }

            $startDate = Carbon::create($fromYear, 1, 1)->startOfDay();
            $endDate = Carbon::create($toYear, 12, 31)->endOfDay();
            $buckets = [];
            for ($y = $fromYear; $y <= $toYear; $y++) {
                $buckets[] = ['key' => (string) $y, 'label' => (string) $y];
            }
        } else {
            $defaultStart = now()->subMonths(11)->startOfMonth();
            $defaultEnd = now()->endOfMonth();

            $fromBulan = (int) $request->query('fromBulan', (int) $defaultStart->format('n'));
            $fromTahun = (int) $request->query('fromTahun', (int) $defaultStart->format('Y'));
            $toBulan = (int) $request->query('toBulan', (int) $defaultEnd->format('n'));
            $toTahun = (int) $request->query('toTahun', (int) $defaultEnd->format('Y'));

            if ($fromBulan < 1 || $fromBulan > 12 || $toBulan < 1 || $toBulan > 12) {
                return ApiResponse::error('INVALID_MONTH', 'Bulan harus bernilai antara 1 sampai 12.', 422);
            }

            $startDate = Carbon::create($fromTahun, $fromBulan, 1)->startOfDay();
            $endDate = Carbon::create($toTahun, $toBulan, 1)->endOfMonth()->endOfDay();

            if ($startDate->gt($endDate)) {
                return ApiResponse::error(
                    'INVALID_RANGE',
                    'Periode awal tidak boleh lebih besar dari periode akhir.',
                    422
                );
            }

            // Inklusif hingga bulan akhir (memperbaiki bug DatePeriod eksklusif di inlislite3)
            $buckets = [];
            $cursor = $startDate->copy()->startOfMonth();
            $limitGuard = 0;
            while ($cursor->lte($endDate) && $limitGuard < 60) {
                $buckets[] = [
                    'key' => $cursor->format('Y-m'),
                    'label' => $cursor->translatedFormat('M Y'),
                ];
                $cursor->addMonth();
                $limitGuard++;
            }
        }

        $cacheKey = 'public_stats_v1_' . md5($periode . '|' . $startDate->toDateString() . '|' . $endDate->toDateString());
        $data = Cache::remember($cacheKey, 60, fn () => $this->buildStatistics($periode, $startDate, $endDate, $buckets));

        return ApiResponse::success($data);
    }

    /**
     * @param array<int, array{key: string, label: string}> $buckets
     * @return array<string, mixed>
     */
    private function buildStatistics(string $periode, Carbon $start, Carbon $end, array $buckets): array
    {
        $isPgsql = DB::getDriverName() === 'pgsql';
        $fmt = $periode === 'tahunan' ? 'Y' : 'Y-m';

        $periodExpr = function (string $col) use ($isPgsql, $periode): string {
            if ($isPgsql) {
                return $periode === 'tahunan'
                    ? "to_char({$col}, 'YYYY')"
                    : "to_char({$col}, 'YYYY-MM')";
            }
            return $periode === 'tahunan'
                ? "strftime('%Y', {$col})"
                : "strftime('%Y-%m', {$col})";
        };

        $labels = array_column($buckets, 'label');
        $keys = array_column($buckets, 'key');

        // 1. Pertumbuhan Jumlah Kunjungan (NonAnggota, Anggota, Rombongan)
        $guestRows = DB::table('member_guests')
            ->whereBetween('VisitedAt', [$start, $end])
            ->selectRaw($periodExpr('"VisitedAt"') . ' as period, "VisitorType" as vtype, COUNT(*) as total')
            ->groupBy('period', 'vtype')
            ->get();

        $groupGuestRows = DB::table('group_guests')
            ->whereBetween('VisitedAt', [$start, $end])
            ->selectRaw($periodExpr('"VisitedAt"') . ' as period, COUNT(*) as total')
            ->groupBy('period')
            ->pluck('total', 'period');

        $visitAnggota = [];
        $visitNonAnggota = [];
        $visitRombongan = [];
        foreach ($keys as $k) {
            $visitAnggota[] = (int) $guestRows->where('period', $k)->where('vtype', 'ANGGOTA')->sum('total');
            $visitNonAnggota[] = (int) $guestRows->where('period', $k)->where('vtype', '!=', 'ANGGOTA')->sum('total');
            $visitRombongan[] = (int) ($groupGuestRows[$k] ?? 0);
        }

        // 2. Total Kunjungan Anggota Berdasarkan Kelompok Usia (agregasi 100% di SQL)
        $ageExpr = $isPgsql
            ? 'EXTRACT(YEAR FROM AGE(CURRENT_DATE, members."DateOfBirth"))'
            : "(CAST(strftime('%Y', 'now') AS INTEGER) - CAST(strftime('%Y', members.DateOfBirth) AS INTEGER))";

        $ageSql = "CASE
            WHEN members.\"DateOfBirth\" IS NULL THEN 'Tidak Diketahui'
            WHEN {$ageExpr} < 18 THEN '< 18 Tahun'
            WHEN {$ageExpr} <= 25 THEN '18–25 Tahun'
            WHEN {$ageExpr} <= 40 THEN '26–40 Tahun'
            ELSE '> 40 Tahun'
        END";

        $ageRows = DB::table('member_guests')
            ->join('members', 'members.MemberNo', '=', 'member_guests.MemberNo')
            ->whereBetween('member_guests.VisitedAt', [$start, $end])
            ->selectRaw("{$ageSql} as age_group, COUNT(*) as total")
            ->groupBy('age_group')
            ->pluck('total', 'age_group');

        $ageBuckets = [
            '< 18 Tahun' => (int) ($ageRows['< 18 Tahun'] ?? 0),
            '18–25 Tahun' => (int) ($ageRows['18–25 Tahun'] ?? 0),
            '26–40 Tahun' => (int) ($ageRows['26–40 Tahun'] ?? 0),
            '> 40 Tahun' => (int) ($ageRows['> 40 Tahun'] ?? 0),
            'Tidak Diketahui' => (int) ($ageRows['Tidak Diketahui'] ?? 0),
        ];

        // 3. Pertumbuhan Jumlah Anggota Berdasarkan Jenis Anggota
        $memberTypes = MasterReference::where('category', 'member_types')
            ->where('is_active', true)
            ->pluck('name', 'id')
            ->all();
        if (empty($memberTypes)) {
            $memberTypes = [1 => 'Umum', 2 => 'Peneliti', 3 => 'Mahasiswa'];
        }

        $memberGrowthRows = DB::table('members')
            ->whereNull('deleted_at')
            ->whereBetween('RegisterDate', [$start->toDateString(), $end->toDateString()])
            ->selectRaw($periodExpr('"RegisterDate"') . ' as period, "JenisAnggota_id" as jid, COUNT(*) as total')
            ->groupBy('period', 'jid')
            ->get();

        $memberGrowthSeries = [];
        foreach ($memberTypes as $typeId => $typeName) {
            $seriesData = [];
            foreach ($keys as $k) {
                $seriesData[] = (int) $memberGrowthRows->where('period', $k)->where('jid', $typeId)->sum('total');
            }
            $memberGrowthSeries[] = ['label' => $typeName, 'data' => $seriesData];
        }

        // 4. Total Jumlah Anggota Berdasarkan Pendidikan
        $eduRows = DB::table('members')
            ->whereNull('deleted_at')
            ->whereBetween('RegisterDate', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('COALESCE(NULLIF("EducationLevel", \'\'), \'Tidak Diketahui\') as label, COUNT(*) as total')
            ->groupBy('label')
            ->orderByDesc('total')
            ->get();

        // 5. Pertumbuhan Jumlah Koleksi (Judul, Eksemplar, Konten Digital)
        $catGrowth = DB::table('catalogs')
            ->whereBetween('CreateDate', [$start, $end])
            ->selectRaw($periodExpr('"CreateDate"') . ' as period, COUNT(*) as total')
            ->groupBy('period')
            ->pluck('total', 'period');

        $colGrowth = DB::table('collections')
            ->whereBetween('CreateDate', [$start, $end])
            ->selectRaw($periodExpr('"CreateDate"') . ' as period, COUNT(*) as total')
            ->groupBy('period')
            ->pluck('total', 'period');

        $fileGrowth = DB::table('catalogfiles')
            ->whereBetween('CreateDate', [$start, $end])
            ->selectRaw($periodExpr('"CreateDate"') . ' as period, COUNT(*) as total')
            ->groupBy('period')
            ->pluck('total', 'period');

        $colJudul = [];
        $colEksemplar = [];
        $colDigital = [];
        foreach ($keys as $k) {
            $colJudul[] = (int) ($catGrowth[$k] ?? 0);
            $colEksemplar[] = (int) ($colGrowth[$k] ?? 0);
            $colDigital[] = (int) ($fileGrowth[$k] ?? 0);
        }

        // 6. Total Jumlah Koleksi Berdasarkan Klas Subject
        $catSubjectRows = DB::table('catalogs')
            ->whereBetween('CreateDate', [$start, $end])
            ->selectRaw('COALESCE(NULLIF("Subject", \'\'), \'Umum / Lainnya\') as label, COUNT(*) as total')
            ->groupBy('label')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        // 7. Pertumbuhan Jumlah Koleksi Dipinjam (Judul & Eksemplar)
        $loanGrowthRows = DB::table('collectionloanitems')
            ->join('collections', 'collections.ID', '=', 'collectionloanitems.Collection_id')
            ->whereBetween('collectionloanitems.LoanDate', [$start, $end])
            ->selectRaw($periodExpr('collectionloanitems."LoanDate"') . ' as period, COUNT(*) as eksemplar, COUNT(DISTINCT collections."Catalog_id") as judul')
            ->groupBy('period')
            ->get()
            ->keyBy('period');

        $loanJudul = [];
        $loanEksemplar = [];
        foreach ($keys as $k) {
            $loanJudul[] = (int) ($loanGrowthRows[$k]->judul ?? 0);
            $loanEksemplar[] = (int) ($loanGrowthRows[$k]->eksemplar ?? 0);
        }

        // 8. Total Jumlah Koleksi Dipinjam Berdasarkan Klas Subject
        $loanSubjectRows = DB::table('collectionloanitems')
            ->join('collections', 'collections.ID', '=', 'collectionloanitems.Collection_id')
            ->join('catalogs', 'catalogs.ID', '=', 'collections.Catalog_id')
            ->whereBetween('collectionloanitems.LoanDate', [$start, $end])
            ->selectRaw('COALESCE(NULLIF(catalogs."Subject", \'\'), \'Umum / Lainnya\') as label, COUNT(*) as total')
            ->groupBy('label')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        // 9. Pertumbuhan Jumlah Koleksi Dibaca (Judul & Eksemplar)
        $readGrowthRows = DB::table('bacaditempat')
            ->join('collections', 'collections.ID', '=', 'bacaditempat.Collection_id')
            ->whereBetween('bacaditempat.ReadAt', [$start, $end])
            ->selectRaw($periodExpr('bacaditempat."ReadAt"') . ' as period, COUNT(*) as eksemplar, COUNT(DISTINCT collections."Catalog_id") as judul')
            ->groupBy('period')
            ->get()
            ->keyBy('period');

        $readJudul = [];
        $readEksemplar = [];
        foreach ($keys as $k) {
            $readJudul[] = (int) ($readGrowthRows[$k]->judul ?? 0);
            $readEksemplar[] = (int) ($readGrowthRows[$k]->eksemplar ?? 0);
        }

        // 10. Total Jumlah Koleksi Dibaca Berdasarkan Klas Subject
        $readSubjectRows = DB::table('bacaditempat')
            ->join('collections', 'collections.ID', '=', 'bacaditempat.Collection_id')
            ->join('catalogs', 'catalogs.ID', '=', 'collections.Catalog_id')
            ->whereBetween('bacaditempat.ReadAt', [$start, $end])
            ->selectRaw('COALESCE(NULLIF(catalogs."Subject", \'\'), \'Umum / Lainnya\') as label, COUNT(*) as total')
            ->groupBy('label')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        return [
            'periode' => $periode,
            'labels' => $labels,
            'range' => [
                'start' => $start->format('Y-m-d'),
                'end' => $end->format('Y-m-d'),
            ],
            'charts' => [
                'visits_growth' => [
                    'non_anggota' => $visitNonAnggota,
                    'anggota' => $visitAnggota,
                    'rombongan' => $visitRombongan,
                ],
                'visits_age' => $this->toPieArrays($ageBuckets),
                'members_growth' => $memberGrowthSeries,
                'members_education' => $this->rowsToPie($eduRows),
                'collections_growth' => [
                    'judul' => $colJudul,
                    'eksemplar' => $colEksemplar,
                    'digital' => $colDigital,
                ],
                'collections_subject' => $this->rowsToPie($catSubjectRows),
                'loans_growth' => [
                    'judul' => $loanJudul,
                    'eksemplar' => $loanEksemplar,
                ],
                'loans_subject' => $this->rowsToPie($loanSubjectRows),
                'reads_growth' => [
                    'judul' => $readJudul,
                    'eksemplar' => $readEksemplar,
                ],
                'reads_subject' => $this->rowsToPie($readSubjectRows),
            ],
        ];
    }

    /**
     * @param array<string, int> $map
     * @return array{labels: array<int, string>, data: array<int, int>}
     */
    private function toPieArrays(array $map): array
    {
        $filtered = array_filter($map, fn ($v) => $v > 0);
        if (empty($filtered)) {
            return ['labels' => ['Belum ada data'], 'data' => [0]];
        }

        return [
            'labels' => array_keys($filtered),
            'data' => array_values($filtered),
        ];
    }

    /**
     * @param \Illuminate\Support\Collection<int, object> $rows
     * @return array{labels: array<int, string>, data: array<int, int>}
     */
    private function rowsToPie($rows): array
    {
        if ($rows->isEmpty()) {
            return ['labels' => ['Belum ada data'], 'data' => [0]];
        }

        return [
            'labels' => $rows->pluck('label')->map(fn ($v) => (string) $v)->all(),
            'data' => $rows->pluck('total')->map(fn ($v) => (int) $v)->all(),
        ];
    }
}
