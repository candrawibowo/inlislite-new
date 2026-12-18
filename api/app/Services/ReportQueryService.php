<?php

namespace App\Services;

use App\Models\AcquisitionProposal;
use App\Models\AuditLog;
use App\Models\Catalog;
use App\Models\CatalogArticle;
use App\Models\Collection;
use App\Models\CollectionLoanItem;
use App\Models\DepositTransaction;
use App\Models\LockerTransaction;
use App\Models\Member;
use App\Models\MemberDonation;
use App\Models\MemberGuest;
use App\Models\Pelanggaran;
use App\Models\ReadOnLocation;
use App\Models\SearchHistory;
use App\Models\SerialCardex;
use App\Models\SmsLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ReportQueryService
{
    /**
     * Ambil opsi dropdown filter dari database (di-cache 60 detik).
     */
    public function filterOptions(): array
    {
        return Cache::remember('report_filter_options_v1', 60, function () {
            $users = User::query()
                ->select(['id', 'name', 'email'])
                ->orderBy('name')
                ->get()
                ->map(fn ($u) => ['value' => (string) $u->id, 'label' => "{$u->name} ({$u->email})"])
                ->values()
                ->all();

            $distinctCollectionCol = fn (string $col) => Collection::query()
                ->whereNotNull($col)
                ->where($col, '!=', '')
                ->distinct()
                ->orderBy($col)
                ->pluck($col)
                ->map(fn ($v) => ['value' => (string) $v, 'label' => (string) $v])
                ->values()
                ->all();

            $distinctCatalogCol = fn (string $col) => Catalog::query()
                ->whereNotNull($col)
                ->where($col, '!=', '')
                ->distinct()
                ->orderBy($col)
                ->pluck($col)
                ->map(fn ($v) => ['value' => (string) $v, 'label' => (string) $v])
                ->values()
                ->all();

            $distinctMemberCol = fn (string $col) => Member::query()
                ->whereNotNull($col)
                ->where($col, '!=', '')
                ->distinct()
                ->orderBy($col)
                ->pluck($col)
                ->map(fn ($v) => ['value' => (string) $v, 'label' => (string) $v])
                ->values()
                ->all();

            $members = Member::query()
                ->select(['ID', 'MemberNo', 'Fullname'])
                ->orderBy('Fullname')
                ->limit(250)
                ->get()
                ->map(fn ($m) => ['value' => (string) $m->MemberNo, 'label' => "{$m->MemberNo} - {$m->Fullname}"])
                ->values()
                ->all();

            $catalogs = Catalog::query()
                ->select(['ID', 'Title'])
                ->orderBy('Title')
                ->limit(250)
                ->get()
                ->map(fn ($c) => ['value' => (string) $c->ID, 'label' => (string) $c->Title])
                ->values()
                ->all();

            return [
                'users' => $users,
                'members' => $members,
                'catalogs' => $catalogs,
                'location_libraries' => $distinctCollectionCol('LocationLibraryName'),
                'locations' => $distinctCollectionCol('LocationName'),
                'collectionsources' => $distinctCollectionCol('SourceName'),
                'partners' => $distinctCollectionCol('SourceDetail'),
                'currency' => $distinctCollectionCol('Currency'),
                'collectioncategorys' => $distinctCollectionCol('CategoryName'),
                'collectionrules' => $distinctCollectionCol('RuleName'),
                'collectionmedias' => $distinctCollectionCol('MediaName'),
                'publish_locations' => $distinctCatalogCol('PublishLocation'),
                'publishers' => $distinctCatalogCol('Publisher'),
                'publish_years' => $distinctCatalogCol('PublishYear'),
                'subjects' => $distinctCatalogCol('Subject'),
                'provinces' => $distinctMemberCol('Province'),
                'cities' => $distinctMemberCol('City'),
                'education_levels' => $distinctMemberCol('EducationLevel'),
                'job_names' => $distinctMemberCol('JobName'),
                'unit_kerja' => $distinctMemberCol('UnitKerja'),
                'institutions' => $distinctMemberCol('InstitutionName'),
                'genders' => [
                    ['value' => 'Laki-laki', 'label' => 'Laki-laki'],
                    ['value' => 'Perempuan', 'label' => 'Perempuan'],
                ],
                'member_types' => [
                    ['value' => '1', 'label' => 'Umum'],
                    ['value' => '2', 'label' => 'Mahasiswa / Pelajar'],
                    ['value' => '3', 'label' => 'Peneliti / Pegawai PPKS'],
                ],
                'member_statuses' => [
                    ['value' => '1', 'label' => 'Pending'],
                    ['value' => '3', 'label' => 'Aktif'],
                    ['value' => '5', 'label' => 'Suspend'],
                ],
                'identity_types' => [
                    ['value' => 'KTP', 'label' => 'KTP'],
                    ['value' => 'SIM', 'label' => 'SIM'],
                    ['value' => 'Passport', 'label' => 'Passport'],
                    ['value' => 'Kartu Pelajar / Mahasiswa', 'label' => 'Kartu Pelajar / Mahasiswa'],
                    ['value' => 'NIP', 'label' => 'NIP'],
                ],
                'worksheets' => [
                    ['value' => '1', 'label' => 'Monograf'],
                    ['value' => '2', 'label' => 'Terbitan Berkala'],
                    ['value' => '3', 'label' => 'Skripsi'],
                    ['value' => '4', 'label' => 'Tesis'],
                    ['value' => '5', 'label' => 'Bahan Grafis'],
                    ['value' => '6', 'label' => 'Rekaman Video'],
                    ['value' => '7', 'label' => 'Musik'],
                ],
                'search_channels' => [
                    ['value' => 'OPAC', 'label' => 'OPAC'],
                    ['value' => 'LKD', 'label' => 'LKD'],
                    ['value' => 'ARTICLE', 'label' => 'Artikel'],
                ],
                'search_modes' => [
                    ['value' => 'SIMPLE', 'label' => 'Pencarian Sederhana'],
                    ['value' => 'ADVANCED', 'label' => 'Pencarian Lanjutan'],
                    ['value' => 'BROWSE', 'label' => 'Telusur / Browse'],
                ],
                'ddc_classes' => [
                    ['value' => '0', 'label' => '000 - Karya Umum'],
                    ['value' => '1', 'label' => '100 - Filsafat & Psikologi'],
                    ['value' => '2', 'label' => '200 - Agama'],
                    ['value' => '3', 'label' => '300 - Ilmu-ilmu Sosial'],
                    ['value' => '4', 'label' => '400 - Bahasa'],
                    ['value' => '5', 'label' => '500 - Ilmu Pengetahuan Alam & Matematika'],
                    ['value' => '6', 'label' => '600 - Teknologi & Ilmu Terapan'],
                    ['value' => '7', 'label' => '700 - Kesenian, Hiburan & Olahraga'],
                    ['value' => '8', 'label' => '800 - Kesusastraan'],
                    ['value' => '9', 'label' => '900 - Geografi & Sejarah'],
                ],
            ];
        });
    }

    /**
     * Jalankan query laporan berdasarkan grup, jenis sub-laporan, mode, periode, dan kriteria.
     */
    public function run(array $params): array
    {
        $group = (string) ($params['group'] ?? 'sirkulasi');
        $report = (string) ($params['report'] ?? 'laporan_peminjaman');
        $mode = ($params['mode'] ?? 'detail') === 'frequency' ? 'frequency' : 'detail';
        $perPage = ($params['all'] ?? false) ? 1000 : min(100, max(1, (int) ($params['per_page'] ?? 10)));
        $page = max(1, (int) ($params['page'] ?? 1));
        $rank = min(500, max(1, (int) ($params['rank'] ?? 10)));
        $criteria = is_array($params['criteria'] ?? null) ? $params['criteria'] : [];
        $flags = is_array($params['flags'] ?? null) ? $params['flags'] : [];

        [$from, $to] = $this->resolvePeriodRange($params);

        return match ($group) {
            'koleksi' => $this->runKoleksi($report, $mode, $from, $to, $criteria, $flags, $perPage, $page),
            'katalog' => $this->runKatalog($report, $mode, $from, $to, $criteria, $flags, $perPage, $page),
            'anggota' => $this->runAnggota($report, $mode, $from, $to, $criteria, $flags, $perPage, $page),
            'sirkulasi' => $this->runSirkulasi($report, $mode, $from, $to, $criteria, $flags, $rank, $perPage, $page),
            'buku_tamu' => $this->runBukuTamu($report, $mode, $from, $to, $criteria, $flags, $rank, $perPage, $page),
            'loker' => $this->runLoker($report, $mode, $from, $to, $criteria, $flags, $perPage, $page),
            'baca_ditempat' => $this->runBacaDitempat($report, $mode, $from, $to, $criteria, $flags, $rank, $perPage, $page),
            'opac' => $this->runOpac($report, $mode, $from, $to, $criteria, $rank, $perPage, $page),
            'artikel' => $this->runArtikel($mode, $from, $to, $rank, $perPage, $page),
            'sms' => $this->runSms($report, $mode, $from, $to, $criteria, $perPage, $page),
            'deposit' => $this->runDeposit($report, $from, $to, $criteria, $flags, $perPage, $page),
            default => $this->emptyResult('Laporan Tidak Dikenal', $mode, $perPage),
        };
    }

    /**
     * Hitung rentang tanggal dari mode periode: harian, bulanan, tahunan.
     *
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    private function resolvePeriodRange(array $params): array
    {
        $periode = (string) ($params['periode'] ?? 'harian');

        if ($periode === 'bulanan') {
            $fromYear = (int) ($params['from_year'] ?? date('Y'));
            $fromMonth = min(12, max(1, (int) ($params['from_month'] ?? date('m'))));
            $toYear = (int) ($params['to_year'] ?? date('Y'));
            $toMonth = min(12, max(1, (int) ($params['to_month'] ?? date('m'))));

            return [
                Carbon::create($fromYear, $fromMonth, 1)->startOfMonth(),
                Carbon::create($toYear, $toMonth, 1)->endOfMonth(),
            ];
        }

        if ($periode === 'tahunan') {
            $fromYear = (int) ($params['from_year_only'] ?? date('Y'));
            $toYear = (int) ($params['to_year_only'] ?? date('Y'));

            return [
                Carbon::create($fromYear, 1, 1)->startOfYear(),
                Carbon::create($toYear, 12, 31)->endOfYear(),
            ];
        }

        $from = ! empty($params['from_date']) ? Carbon::parse((string) $params['from_date'])->startOfDay() : null;
        $to = ! empty($params['to_date']) ? Carbon::parse((string) $params['to_date'])->endOfDay() : null;

        return [$from, $to];
    }

    private function applyRange(Builder $query, string $column, ?Carbon $from, ?Carbon $to): Builder
    {
        if ($from) {
            $query->where($column, '>=', $from);
        }
        if ($to) {
            $query->where($column, '<=', $to);
        }

        return $query;
    }

    private function paginateRows(array $allRows, int $perPage, int $page): array
    {
        $total = count($allRows);
        $offset = ($page - 1) * $perPage;
        $slice = array_slice($allRows, $offset, $perPage);

        return [
            'rows' => array_values($slice),
            'meta' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => max(1, (int) ceil($total / $perPage)),
            ],
        ];
    }

    private function paginateQuery(Builder $query, int $perPage, int $page, callable $mapper): array
    {
        /** @var LengthAwarePaginator $paginator */
        $paginator = $query->paginate($perPage, ['*'], 'page', $page);
        $startNo = ($paginator->currentPage() - 1) * $paginator->perPage();

        $rows = [];
        foreach ($paginator->items() as $idx => $item) {
            $rows[] = $mapper($item, $startNo + $idx + 1);
        }

        return [
            'rows' => $rows,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ];
    }

    private function likeOp(): string
    {
        return DB::connection()->getDriverName() === 'pgsql' ? $this->likeOp() : 'like';
    }

    private function applyCollectionCriteria(Builder $query, array $criteria, string $catalogRelation = 'catalog'): void
    {
        foreach ($criteria as $item) {
            $key = (string) ($item['key'] ?? '');
            $val = trim((string) ($item['value'] ?? ''));
            $valTo = trim((string) ($item['value_to'] ?? ''));
            $op = (string) ($item['operator'] ?? 'dimulai_dengan');

            if ($key === '' || ($val === '' && $valTo === '')) {
                continue;
            }

            match ($key) {
                'location_library' => $query->where('LocationLibraryName', $val),
                'locations' => $query->where('LocationName', $val),
                'collectionsources' => $query->where('SourceName', $val),
                'partners' => $query->where('SourceDetail', $this->likeOp(), "%{$val}%"),
                'currency' => $query->where('Currency', $val),
                'collectioncategorys' => $query->where('CategoryName', $val),
                'collectionrules' => $query->where('RuleName', $val),
                'collectionmedias' => $query->where('MediaName', $val),
                'harga' => $query
                    ->when($val !== '', fn ($q) => $q->where('Price', '>=', (float) $val))
                    ->when($valTo !== '', fn ($q) => $q->where('Price', '<=', (float) $valTo)),
                'no_panggil' => match ($op) {
                    'tepat' => $query->where('CallNumber', $val),
                    'diakhiri_dengan' => $query->where('CallNumber', $this->likeOp(), "%{$val}"),
                    'salah_satu_isi' => $query->where('CallNumber', $this->likeOp(), "%{$val}%"),
                    default => $query->where('CallNumber', $this->likeOp(), "{$val}%"),
                },
                'no_klas' => $query->whereHas($catalogRelation, function ($q) use ($val, $valTo) {
                    if ($val !== '') {
                        $q->where('DeweyNo', '>=', $val);
                    }
                    if ($valTo !== '') {
                        $q->where('DeweyNo', '<=', $valTo);
                    }
                }),
                'PublishLocation' => $query->whereHas($catalogRelation, fn ($q) => $q->where('PublishLocation', $this->likeOp(), "%{$val}%")),
                'Publisher' => $query->whereHas($catalogRelation, fn ($q) => $q->where('Publisher', $this->likeOp(), "%{$val}%")),
                'PublishYear' => $query->whereHas($catalogRelation, fn ($q) => $q->where('PublishYear', $val)),
                'Subject' => $query->whereHas($catalogRelation, fn ($q) => $q->where('Subject', $this->likeOp(), "%{$val}%")),
                'worksheets' => $query->whereHas($catalogRelation, fn ($q) => $q->where('Worksheet_id', (int) $val)),
                default => null,
            };
        }
    }

    private function applyMemberCriteria(Builder $query, array $criteria): void
    {
        foreach ($criteria as $item) {
            $key = (string) ($item['key'] ?? '');
            $val = trim((string) ($item['value'] ?? ''));
            if ($key === '' || $val === '') {
                continue;
            }

            match ($key) {
                'no_anggota', 'nomer_anggota' => $query->where('MemberNo', $val),
                'Status_Anggota' => $query->where('StatusAnggota_id', (int) $val),
                'jenis_kelamin' => $query->where('Gender', $val),
                'Jenis_Anggota', 'jenis_anggota' => $query->where('JenisAnggota_id', (int) $val),
                'Pekerjaan' => $query->where('JobName', $this->likeOp(), "%{$val}%"),
                'Pendidikan' => $query->where('EducationLevel', $this->likeOp(), "%{$val}%"),
                'unit_kerja' => $query->where('UnitKerja', $this->likeOp(), "%{$val}%"),
                'jenis_identitas' => $query->where('IdentityType', $val),
                'propinsi' => $query->where('Province', $this->likeOp(), "%{$val}%"),
                'kabupaten' => $query->where('City', $this->likeOp(), "%{$val}%"),
                'propinsi2' => $query->where('ProvinceNow', $this->likeOp(), "%{$val}%"),
                'kabupaten2' => $query->where('CityNow', $this->likeOp(), "%{$val}%"),
                'nama_institusi' => $query->where('InstitutionName', $this->likeOp(), "%{$val}%"),
                default => null,
            };
        }
    }

    // ==================== 1. KOLEKSI (6 SUB-LAPORAN) ====================

    private function runKoleksi(string $report, string $mode, ?Carbon $from, ?Carbon $to, array $criteria, array $flags, int $perPage, int $page): array
    {
        if ($report === 'usulan_koleksi') {
            $query = $this->applyRange(AcquisitionProposal::query(), 'CreateDate', $from, $to);
            foreach ($criteria as $c) {
                $k = (string) ($c['key'] ?? '');
                $v = trim((string) ($c['value'] ?? ''));
                if ($k === '' || $v === '') {
                    continue;
                }
                match ($k) {
                    'AnggotaPengusul' => $query->where('ProposedBy', $this->likeOp(), "%{$v}%"),
                    'Publisher' => $query->where('Publisher', $this->likeOp(), "%{$v}%"),
                    'PublishYear' => $query->where('PublishYear', $v),
                    default => null,
                };
            }

            if ($mode === 'frequency') {
                $items = $query->select(['CreateDate'])->get()
                    ->groupBy(fn ($r) => $r->CreateDate?->format('Y-m-d') ?? '-')
                    ->map(fn ($grp, $date) => ['tanggal' => $date, 'jumlah_judul' => $grp->count()])
                    ->sortKeysDesc()
                    ->values()
                    ->all();
                $rows = array_map(fn ($r, $i) => ['no' => $i + 1, ...$r], $items, array_keys($items));
                $paged = $this->paginateRows($rows, $perPage, $page);

                return [
                    'title' => 'Laporan Usulan Koleksi (Frekuensi)',
                    'mode' => 'frequency',
                    'columns' => [
                        ['key' => 'no', 'label' => 'No.'],
                        ['key' => 'tanggal', 'label' => 'Tanggal Pengadaan'],
                        ['key' => 'jumlah_judul', 'label' => 'Jumlah Judul Diusulkan', 'align' => 'right'],
                    ],
                    'rows' => $paged['rows'],
                    'totals' => ['jumlah_judul' => array_sum(array_column($rows, 'jumlah_judul'))],
                    'meta' => $paged['meta'],
                ];
            }

            $paged = $this->paginateQuery(
                $query->select(['ID', 'Title', 'Publisher', 'PublishYear', 'ProposedBy', 'Status', 'CreateDate'])->orderByDesc('ID'),
                $perPage,
                $page,
                fn ($r, $no) => [
                    'no' => $no,
                    'tanggal' => $r->CreateDate?->format('d-m-Y') ?? '-',
                    'judul' => $r->Title,
                    'penerbitan' => trim(($r->Publisher ?? '-') . ' (' . ($r->PublishYear ?? '-') . ')'),
                    'pengusul' => $r->ProposedBy ?? '-',
                    'status' => $r->Status,
                ]
            );

            return [
                'title' => 'Laporan Usulan Koleksi (Detail Data)',
                'mode' => 'detail',
                'columns' => [
                    ['key' => 'no', 'label' => 'No.'],
                    ['key' => 'tanggal', 'label' => 'Tanggal'],
                    ['key' => 'judul', 'label' => 'Judul'],
                    ['key' => 'penerbitan', 'label' => 'Penerbitan'],
                    ['key' => 'pengusul', 'label' => 'Anggota Pengusul'],
                    ['key' => 'status', 'label' => 'Status Usulan'],
                ],
                'rows' => $paged['rows'],
                'meta' => $paged['meta'],
            ];
        }

        if ($report === 'kinerja_user') {
            return $this->runAuditLogPerformance('Laporan Kinerja User Koleksi', 'collection', $mode, $from, $to, $criteria, $flags, $perPage, $page);
        }

        if ($report === 'ucapan_terimakasih') {
            $query = Collection::query()->with('catalog:ID,Title,Author,PublishLocation,Publisher,PublishYear');
            if ($from) {
                $query->whereDate('TanggalPengadaan', '>=', $from->toDateString());
            }
            if ($to) {
                $query->whereDate('TanggalPengadaan', '<=', $to->toDateString());
            }
            $this->applyCollectionCriteria($query, $criteria);

            $paged = $this->paginateQuery(
                $query->select(['ID', 'Catalog_id', 'Title', 'Author', 'SourceName', 'SourceDetail', 'TanggalPengadaan'])->orderByDesc('ID'),
                $perPage,
                $page,
                fn ($c, $no) => [
                    'no' => $no,
                    'judul' => $c->catalog?->Title ?? $c->Title,
                    'pengarang' => $c->catalog?->Author ?? $c->Author ?? '-',
                    'penerbitan' => trim(($c->catalog?->PublishLocation ?? '') . ' : ' . ($c->catalog?->Publisher ?? '-') . ', ' . ($c->catalog?->PublishYear ?? '')),
                ]
            );

            return [
                'title' => 'Laporan Ucapan Terima Kasih',
                'mode' => 'detail',
                'columns' => [
                    ['key' => 'no', 'label' => 'No.'],
                    ['key' => 'judul', 'label' => 'Judul'],
                    ['key' => 'pengarang', 'label' => 'Pengarang'],
                    ['key' => 'penerbitan', 'label' => 'Penerbitan'],
                ],
                'rows' => $paged['rows'],
                'meta' => $paged['meta'],
            ];
        }

        // Periodik, Buku Induk, Accession List
        $query = $this->applyRange(Collection::query()->with('catalog:ID,Title,Author,PublishLocation,Publisher,PublishYear,PhysicalPages,ISBN,ISSN,Worksheet_id,DeweyNo'), 'TanggalPengadaan', $from, $to);
        $this->applyCollectionCriteria($query, $criteria);

        if ($report === 'periodik' && $mode === 'frequency') {
            $items = $query->select(['ID', 'Catalog_id', 'TanggalPengadaan', 'CategoryName'])->get()
                ->groupBy(fn ($r) => ($r->TanggalPengadaan?->format('Y-m-d') ?? '-') . '|' . ($r->CategoryName ?? 'Umum'))
                ->map(function ($grp, $key) {
                    [$tgl, $kat] = explode('|', $key);
                    return [
                        'tanggal' => $tgl,
                        'kategori' => $kat,
                        'jumlah_judul' => $grp->pluck('Catalog_id')->filter()->unique()->count(),
                        'jumlah_eksemplar' => $grp->count(),
                    ];
                })
                ->sortByDesc('tanggal')
                ->values()
                ->all();

            $rows = array_map(fn ($r, $i) => ['no' => $i + 1, ...$r], $items, array_keys($items));
            $paged = $this->paginateRows($rows, $perPage, $page);

            return [
                'title' => 'Laporan Koleksi Periodik (Frekuensi)',
                'mode' => 'frequency',
                'columns' => [
                    ['key' => 'no', 'label' => 'No.'],
                    ['key' => 'tanggal', 'label' => 'Tanggal'],
                    ['key' => 'kategori', 'label' => 'Kategori'],
                    ['key' => 'jumlah_judul', 'label' => 'Jumlah Judul', 'align' => 'right'],
                    ['key' => 'jumlah_eksemplar', 'label' => 'Jumlah Eksemplar', 'align' => 'right'],
                ],
                'rows' => $paged['rows'],
                'totals' => [
                    'jumlah_judul' => array_sum(array_column($rows, 'jumlah_judul')),
                    'jumlah_eksemplar' => array_sum(array_column($rows, 'jumlah_eksemplar')),
                ],
                'meta' => $paged['meta'],
            ];
        }

        if ($report === 'buku_induk') {
            $paged = $this->paginateQuery(
                $query->select(['ID', 'Catalog_id', 'TanggalPengadaan', 'NoInduk', 'MediaName', 'Title', 'Author', 'SourceName', 'SourceDetail', 'CategoryName', 'Currency', 'Price'])->orderByDesc('ID'),
                $perPage,
                $page,
                fn ($c, $no) => [
                    'no' => $no,
                    'tanggal_pengadaan' => $c->TanggalPengadaan?->format('d-m-Y') ?? '-',
                    'no_induk' => $c->NoInduk ?? '-',
                    'jenis_bahan' => $c->catalog?->worksheet_label ?? 'Monograf',
                    'bentuk_fisik' => $c->MediaName ?? '-',
                    'judul' => $c->catalog?->Title ?? $c->Title,
                    'pengarang' => $c->catalog?->Author ?? $c->Author ?? '-',
                    'tempat_terbit' => $c->catalog?->PublishLocation ?? '-',
                    'penerbit' => $c->catalog?->Publisher ?? '-',
                    'tahun_terbit' => $c->catalog?->PublishYear ?? '-',
                    'deskripsi_fisik' => $c->catalog?->PhysicalPages ?? '-',
                    'sumber_perolehan' => $c->SourceName ?? '-',
                    'nama_sumber' => $c->SourceDetail ?? '-',
                    'kategori' => $c->CategoryName ?? '-',
                    'isbn' => $c->catalog?->ISBN ?? '-',
                    'issn' => $c->catalog?->ISSN ?? '-',
                    'harga' => ($c->Currency ?? 'IDR') . ' ' . number_format((float) $c->Price, 0, ',', '.'),
                ]
            );

            return [
                'title' => 'Laporan Koleksi Buku Induk',
                'mode' => 'detail',
                'columns' => [
                    ['key' => 'no', 'label' => 'No.'],
                    ['key' => 'tanggal_pengadaan', 'label' => 'Tanggal Pengadaan'],
                    ['key' => 'no_induk', 'label' => 'Nomor Induk'],
                    ['key' => 'jenis_bahan', 'label' => 'Jenis Bahan'],
                    ['key' => 'bentuk_fisik', 'label' => 'Bentuk Fisik'],
                    ['key' => 'judul', 'label' => 'Judul'],
                    ['key' => 'pengarang', 'label' => 'Pengarang'],
                    ['key' => 'tempat_terbit', 'label' => 'Tempat Terbit'],
                    ['key' => 'penerbit', 'label' => 'Penerbit'],
                    ['key' => 'tahun_terbit', 'label' => 'Tahun Terbit'],
                    ['key' => 'deskripsi_fisik', 'label' => 'Deskripsi Fisik'],
                    ['key' => 'sumber_perolehan', 'label' => 'Jenis Sumber Perolehan'],
                    ['key' => 'nama_sumber', 'label' => 'Nama Sumber Perolehan'],
                    ['key' => 'kategori', 'label' => 'Kategori'],
                    ['key' => 'isbn', 'label' => 'ISBN'],
                    ['key' => 'issn', 'label' => 'ISSN'],
                    ['key' => 'harga', 'label' => 'Harga', 'align' => 'right'],
                ],
                'rows' => $paged['rows'],
                'meta' => $paged['meta'],
            ];
        }

        if ($report === 'accession_list') {
            $paged = $this->paginateQuery(
                $query->select(['ID', 'Catalog_id', 'NoInduk', 'Title', 'SerialEdition', 'TanggalPengadaan'])->orderByDesc('ID'),
                $perPage,
                $page,
                fn ($c, $no) => [
                    'no' => $no,
                    'accession_entry' => trim(
                        ($c->catalog?->Title ?? $c->Title)
                        . ($c->SerialEdition ? " ({$c->SerialEdition})" : '')
                        . ' — ' . ($c->catalog?->PublishLocation ?? '-')
                        . ' : ' . ($c->catalog?->Publisher ?? '-')
                        . ', ' . ($c->catalog?->PublishYear ?? '-')
                        . ' | No. Induk: ' . ($c->NoInduk ?? '-')
                    ),
                    'no_induk' => $c->NoInduk ?? '-',
                    'tanggal' => $c->TanggalPengadaan?->format('d-m-Y') ?? '-',
                ]
            );

            return [
                'title' => 'Laporan Koleksi Accession List',
                'mode' => 'detail',
                'columns' => [
                    ['key' => 'no', 'label' => 'No.'],
                    ['key' => 'accession_entry', 'label' => 'Accession List (Bibliografi & No. Induk)'],
                    ['key' => 'no_induk', 'label' => 'Nomor Induk'],
                    ['key' => 'tanggal', 'label' => 'Tanggal Pengadaan'],
                ],
                'rows' => $paged['rows'],
                'meta' => $paged['meta'],
            ];
        }

        // Default: periodik detail
        $paged = $this->paginateQuery(
            $query->select(['ID', 'Catalog_id', 'NoInduk', 'Title', 'CallNumber', 'TanggalPengadaan', 'SourceName', 'MediaName', 'CategoryName', 'RuleName', 'Currency', 'Price', 'NomorBarcode', 'RFID'])->orderByDesc('ID'),
            $perPage,
            $page,
            fn ($c, $no) => [
                'no' => $no,
                'no_induk' => $c->NoInduk ?? '-',
                'bibliografis' => $c->catalog?->Title ?? $c->Title,
                'call_number' => $c->CallNumber ?? '-',
                'tanggal_pengadaan' => $c->TanggalPengadaan?->format('d-m-Y') ?? '-',
                'sumber' => $c->SourceName ?? '-',
                'jenis_bahan' => $c->catalog?->worksheet_label ?? 'Monograf',
                'bentuk_fisik' => $c->MediaName ?? '-',
                'kategori' => $c->CategoryName ?? '-',
                'jenis_akses' => $c->RuleName ?? '-',
                'harga' => ($c->Currency ?? 'IDR') . ' ' . number_format((float) $c->Price, 0, ',', '.'),
                'barcode' => $c->NomorBarcode,
                'rfid' => $c->RFID ?? '-',
            ]
        );

        return [
            'title' => 'Laporan Koleksi Periodik (Detail Data)',
            'mode' => 'detail',
            'columns' => [
                ['key' => 'no', 'label' => 'No.'],
                ['key' => 'no_induk', 'label' => 'Nomor Induk'],
                ['key' => 'bibliografis', 'label' => 'Data Bibliografis'],
                ['key' => 'call_number', 'label' => 'Nomor Panggil'],
                ['key' => 'tanggal_pengadaan', 'label' => 'Tanggal Pengadaan'],
                ['key' => 'sumber', 'label' => 'Sumber Perolehan'],
                ['key' => 'jenis_bahan', 'label' => 'Jenis Bahan'],
                ['key' => 'bentuk_fisik', 'label' => 'Bentuk Fisik'],
                ['key' => 'kategori', 'label' => 'Kategori'],
                ['key' => 'jenis_akses', 'label' => 'Jenis Akses'],
                ['key' => 'harga', 'label' => 'Harga', 'align' => 'right'],
                ['key' => 'barcode', 'label' => 'Nomor Barcode'],
                ['key' => 'rfid', 'label' => 'Nomor RFID'],
            ],
            'rows' => $paged['rows'],
            'meta' => $paged['meta'],
        ];
    }

    // ==================== 2. KATALOG (2 SUB-LAPORAN) ====================

    private function runKatalog(string $report, string $mode, ?Carbon $from, ?Carbon $to, array $criteria, array $flags, int $perPage, int $page): array
    {
        if ($report === 'kinerja_user') {
            return $this->runAuditLogPerformance('Laporan Kinerja User Katalog', 'catalog', $mode, $from, $to, $criteria, $flags, $perPage, $page);
        }

        $query = $this->applyRange(Catalog::query()->withCount('collections'), 'CreateDate', $from, $to);
        $kriteriaUtama = (string) ($criteria[0]['key'] ?? 'subjek');

        foreach ($criteria as $c) {
            $k = (string) ($c['key'] ?? '');
            $v = trim((string) ($c['value'] ?? ''));
            if ($k === '' || $v === '') {
                continue;
            }
            match ($k) {
                'bahan_pustaka' => $query->where('Worksheet_id', (int) $v),
                'kataloger' => $query->whereIn(
                    'ID',
                    AuditLog::query()
                        ->where('resource', $this->likeOp(), '%catalog%')
                        ->where('user_id', (int) $v)
                        ->whereNotNull('resource_id')
                        ->pluck('resource_id')
                        ->map(fn ($id) => (int) $id)
                        ->all()
                ),
                'subjek' => $query->where('Subject', $this->likeOp(), "%{$v}%"),
                'judul' => $query->where('Title', $this->likeOp(), "%{$v}%"),
                'no_klas' => $query->where('DeweyNo', $this->likeOp(), "{$v}%"),
                'location' => $query->whereHas('collections', fn ($q) => $q->where('LocationName', $v)),
                default => null,
            };
        }

        if ($mode === 'frequency') {
            $catalogs = $query->with('collections:ID,Catalog_id,LocationName')
                ->select(['ID', 'CreateDate', 'Subject', 'DeweyNo', 'Worksheet_id', 'Title'])
                ->get();

            $ddcLabel = static function (?string $dewey): string {
                $digit = substr(trim((string) $dewey), 0, 1);
                return ctype_digit($digit) ? "{$digit}00" : 'Lainnya';
            };

            if ($kriteriaUtama === 'kataloger') {
                $logQuery = $this->applyRange(AuditLog::query()->where('resource', $this->likeOp(), '%catalog%'), 'created_at', $from, $to);
                $selectedUser = trim((string) ($criteria[0]['value'] ?? ''));
                if ($selectedUser !== '') {
                    $logQuery->where('user_id', (int) $selectedUser);
                }
                $items = $logQuery->select(['id', 'user_name', 'created_at'])->get()
                    ->groupBy(fn ($a) => $a->user_name ?? 'System')
                    ->map(fn ($grp, $user) => [
                        'periode' => ($from?->format('d-m-Y') ?? '-') . ' s/d ' . ($to?->format('d-m-Y') ?? '-'),
                        'kataloger' => $user,
                        'jumlah' => $grp->count(),
                    ])
                    ->sortByDesc('jumlah')
                    ->values()
                    ->all();
                $rows = array_map(fn ($r, $i) => ['no' => $i + 1, ...$r], $items, array_keys($items));
                $paged = $this->paginateRows($rows, $perPage, $page);

                return [
                    'title' => 'Laporan Katalog Per Kriteria — Kataloger (Frekuensi)',
                    'mode' => 'frequency',
                    'columns' => [
                        ['key' => 'no', 'label' => 'No.'],
                        ['key' => 'periode', 'label' => 'Periode'],
                        ['key' => 'kataloger', 'label' => 'Kataloger'],
                        ['key' => 'jumlah', 'label' => 'Jumlah', 'align' => 'right'],
                    ],
                    'rows' => $paged['rows'],
                    'totals' => ['jumlah' => array_sum(array_column($rows, 'jumlah'))],
                    'meta' => $paged['meta'],
                ];
            }

            if ($kriteriaUtama === 'subjek') {
                $items = $catalogs
                    ->groupBy(fn ($cat) => $cat->Subject ?: 'Tanpa Subjek')
                    ->map(fn ($grp, $subj) => [
                        'tanggal' => $grp->first()->CreateDate?->format('d-m-Y') ?? '-',
                        'subjek' => $subj,
                        'kelas_besar' => $ddcLabel($grp->first()->DeweyNo),
                        'jumlah_judul' => $grp->count(),
                        'jumlah_eksemplar' => (int) $grp->sum('collections_count'),
                    ])
                    ->sortByDesc('jumlah_judul')
                    ->values()
                    ->all();
                $rows = array_map(fn ($r, $i) => ['no' => $i + 1, ...$r], $items, array_keys($items));
                $paged = $this->paginateRows($rows, $perPage, $page);

                return [
                    'title' => 'Laporan Katalog Per Kriteria — Subjek (Frekuensi)',
                    'mode' => 'frequency',
                    'columns' => [
                        ['key' => 'no', 'label' => 'No.'],
                        ['key' => 'tanggal', 'label' => 'Tanggal'],
                        ['key' => 'subjek', 'label' => 'Subjek'],
                        ['key' => 'kelas_besar', 'label' => 'Kelas Besar'],
                        ['key' => 'jumlah_judul', 'label' => 'Jumlah Judul', 'align' => 'right'],
                        ['key' => 'jumlah_eksemplar', 'label' => 'Jumlah Eksemplar', 'align' => 'right'],
                    ],
                    'rows' => $paged['rows'],
                    'totals' => [
                        'jumlah_judul' => array_sum(array_column($rows, 'jumlah_judul')),
                        'jumlah_eksemplar' => array_sum(array_column($rows, 'jumlah_eksemplar')),
                    ],
                    'meta' => $paged['meta'],
                ];
            }

            if ($kriteriaUtama === 'no_klas') {
                $items = $catalogs
                    ->groupBy(fn ($cat) => $ddcLabel($cat->DeweyNo))
                    ->map(fn ($grp, $kelas) => [
                        'tanggal' => $grp->first()->CreateDate?->format('d-m-Y') ?? '-',
                        'kelas_besar' => $kelas,
                        'jumlah_judul' => $grp->count(),
                        'jumlah_eksemplar' => (int) $grp->sum('collections_count'),
                    ])
                    ->sortBy('kelas_besar')
                    ->values()
                    ->all();
                $rows = array_map(fn ($r, $i) => ['no' => $i + 1, ...$r], $items, array_keys($items));
                $paged = $this->paginateRows($rows, $perPage, $page);

                return [
                    'title' => 'Laporan Katalog Per Kriteria — Klass DDC (Frekuensi)',
                    'mode' => 'frequency',
                    'columns' => [
                        ['key' => 'no', 'label' => 'No.'],
                        ['key' => 'tanggal', 'label' => 'Tanggal'],
                        ['key' => 'kelas_besar', 'label' => 'Kelas Besar'],
                        ['key' => 'jumlah_judul', 'label' => 'Jumlah Judul', 'align' => 'right'],
                        ['key' => 'jumlah_eksemplar', 'label' => 'Jumlah Eksemplar', 'align' => 'right'],
                    ],
                    'rows' => $paged['rows'],
                    'totals' => [
                        'jumlah_judul' => array_sum(array_column($rows, 'jumlah_judul')),
                        'jumlah_eksemplar' => array_sum(array_column($rows, 'jumlah_eksemplar')),
                    ],
                    'meta' => $paged['meta'],
                ];
            }

            // bahan_pustaka, judul, location
            $items = $catalogs
                ->groupBy(function ($cat) use ($kriteriaUtama) {
                    return match ($kriteriaUtama) {
                        'bahan_pustaka' => $cat->worksheet_label ?? 'Monograf',
                        'location' => $cat->collections->pluck('LocationName')->filter()->first() ?? 'Ruang Layanan Utama',
                        default => $cat->Title,
                    };
                })
                ->map(fn ($grp, $label) => [
                    'tanggal' => $grp->first()->CreateDate?->format('d-m-Y') ?? '-',
                    'kriteria' => $label,
                    'jumlah' => $grp->count(),
                ])
                ->sortByDesc('jumlah')
                ->values()
                ->all();
            $rows = array_map(fn ($r, $i) => ['no' => $i + 1, ...$r], $items, array_keys($items));
            $paged = $this->paginateRows($rows, $perPage, $page);

            $colLabel = match ($kriteriaUtama) {
                'bahan_pustaka' => 'Bahan Pustaka',
                'location' => 'Lokasi',
                default => 'Judul',
            };

            return [
                'title' => "Laporan Katalog Per Kriteria — {$colLabel} (Frekuensi)",
                'mode' => 'frequency',
                'columns' => [
                    ['key' => 'no', 'label' => 'No.'],
                    ['key' => 'tanggal', 'label' => 'Tanggal'],
                    ['key' => 'kriteria', 'label' => $colLabel],
                    ['key' => 'jumlah', 'label' => 'Jumlah', 'align' => 'right'],
                ],
                'rows' => $paged['rows'],
                'totals' => ['jumlah' => array_sum(array_column($rows, 'jumlah'))],
                'meta' => $paged['meta'],
            ];
        }

        // Detail Data dinamis per kriteria (kataloger, judul, subjek / no_klas)
        if ($kriteriaUtama === 'judul') {
            $paged = $this->paginateQuery(
                $query->select(['ID', 'ControlNumber', 'BIBID', 'Title', 'Author', 'Publisher', 'CreateDate'])->orderByDesc('ID'),
                $perPage,
                $page,
                fn ($c, $no) => [
                    'no' => $no,
                    'tanggal' => $c->CreateDate?->format('d-m-Y') ?? '-',
                    'control_number' => $c->ControlNumber ?? '-',
                    'bibid' => $c->BIBID,
                    'judul' => $c->Title,
                    'pengarang' => $c->Author ?? '-',
                    'penerbit' => $c->Publisher ?? '-',
                ]
            );

            return [
                'title' => 'Laporan Katalog Per Kriteria — Judul (Detail Data)',
                'mode' => 'detail',
                'columns' => [
                    ['key' => 'no', 'label' => 'No.'],
                    ['key' => 'tanggal', 'label' => 'Tanggal'],
                    ['key' => 'control_number', 'label' => 'Control Number'],
                    ['key' => 'bibid', 'label' => 'BIB-ID'],
                    ['key' => 'judul', 'label' => 'Judul'],
                    ['key' => 'pengarang', 'label' => 'Pengarang'],
                    ['key' => 'penerbit', 'label' => 'Penerbit'],
                ],
                'rows' => $paged['rows'],
                'meta' => $paged['meta'],
            ];
        }

        if ($kriteriaUtama === 'kataloger') {
            $paged = $this->paginateQuery(
                $query->select(['ID', 'CallNumber', 'BIBID', 'Author', 'Title', 'Publisher', 'PublishYear', 'PhysicalPages', 'Subject', 'CreateDate'])->orderByDesc('ID'),
                $perPage,
                $page,
                fn ($c, $no) => [
                    'no' => $no,
                    'call_number' => $c->CallNumber ?? '-',
                    'bibid' => $c->BIBID,
                    'pengarang' => $c->Author ?? '-',
                    'judul' => $c->Title,
                    'penerbit' => $c->Publisher ?? '-',
                    'tahun' => $c->PublishYear ?? '-',
                    'deskripsi_fisik' => $c->PhysicalPages ?? '-',
                    'subjek' => $c->Subject ?? '-',
                    'tanggal_dibuat' => $c->CreateDate?->format('d-m-Y') ?? '-',
                ]
            );

            return [
                'title' => 'Laporan Katalog Per Kriteria — Kataloger (Detail Data)',
                'mode' => 'detail',
                'columns' => [
                    ['key' => 'no', 'label' => 'No.'],
                    ['key' => 'call_number', 'label' => 'Nomor Panggil'],
                    ['key' => 'bibid', 'label' => 'BIB ID'],
                    ['key' => 'pengarang', 'label' => 'Pengarang'],
                    ['key' => 'judul', 'label' => 'Judul'],
                    ['key' => 'penerbit', 'label' => 'Penerbit'],
                    ['key' => 'tahun', 'label' => 'Tahun Terbit'],
                    ['key' => 'deskripsi_fisik', 'label' => 'Deskripsi Fisik'],
                    ['key' => 'subjek', 'label' => 'Subjek'],
                    ['key' => 'tanggal_dibuat', 'label' => 'Tanggal Dibuat'],
                ],
                'rows' => $paged['rows'],
                'meta' => $paged['meta'],
            ];
        }

        // subjek / no_klas
        $paged = $this->paginateQuery(
            $query->select(['ID', 'BIBID', 'DeweyNo', 'Subject', 'Title', 'Publisher', 'PhysicalPages', 'CreateDate'])->orderByDesc('ID'),
            $perPage,
            $page,
            fn ($c, $no) => [
                'no' => $no,
                'tanggal' => $c->CreateDate?->format('d-m-Y') ?? '-',
                'dewey' => $c->DeweyNo ?? '-',
                'subjek' => $c->Subject ?? '-',
                'bibid' => $c->BIBID,
                'judul' => $c->Title,
                'penerbit' => $c->Publisher ?? '-',
                'deskripsi_fisik' => $c->PhysicalPages ?? '-',
                'eksemplar' => (int) $c->collections_count,
            ]
        );

        return [
            'title' => 'Laporan Katalog Per Kriteria (Detail Data)',
            'mode' => 'detail',
            'columns' => [
                ['key' => 'no', 'label' => 'No.'],
                ['key' => 'tanggal', 'label' => 'Tanggal'],
                ['key' => 'dewey', 'label' => 'Klas DCC'],
                ['key' => 'subjek', 'label' => 'Subjek'],
                ['key' => 'bibid', 'label' => 'BIB-ID'],
                ['key' => 'judul', 'label' => 'Judul'],
                ['key' => 'penerbit', 'label' => 'Penerbit'],
                ['key' => 'deskripsi_fisik', 'label' => 'Deskripsi Fisik'],
                ['key' => 'eksemplar', 'label' => 'Jumlah Eksemplar', 'align' => 'right'],
            ],
            'rows' => $paged['rows'],
            'meta' => $paged['meta'],
        ];
    }

    // ==================== 3. ANGGOTA (6 SUB-LAPORAN) ====================

    private function runAnggota(string $report, string $mode, ?Carbon $from, ?Carbon $to, array $criteria, array $flags, int $perPage, int $page): array
    {
        if ($report === 'kinerja_user') {
            return $this->runAuditLogPerformance('Laporan Kinerja User Anggota', 'member', $mode, $from, $to, $criteria, $flags, $perPage, $page);
        }

        if ($report === 'sumbangan') {
            $query = $this->applyRange(MemberDonation::query(), 'DonatedAt', $from, $to);
            foreach ($criteria as $c) {
                if (($c['key'] ?? '') === 'no_anggota' && ! empty($c['value'])) {
                    $query->where('MemberNo', $c['value']);
                }
            }

            if ($mode === 'frequency') {
                $items = $query->select(['DonatedAt', 'MemberNo', 'Quantity'])->get()
                    ->groupBy(fn ($d) => $d->DonatedAt?->format('d-m-Y') ?? '-')
                    ->map(fn ($grp, $tgl) => [
                        'tanggal' => $tgl,
                        'jumlah_anggota' => $grp->pluck('MemberNo')->filter()->unique()->count() ?: $grp->count(),
                        'jumlah_sumbangan' => (int) $grp->sum('Quantity'),
                    ])
                    ->values()
                    ->all();
                $rows = array_map(fn ($r, $i) => ['no' => $i + 1, ...$r], $items, array_keys($items));
                $paged = $this->paginateRows($rows, $perPage, $page);

                return [
                    'title' => 'Laporan Sumbangan Anggota (Frekuensi)',
                    'mode' => 'frequency',
                    'columns' => [
                        ['key' => 'no', 'label' => 'No.'],
                        ['key' => 'tanggal', 'label' => 'Tanggal'],
                        ['key' => 'jumlah_anggota', 'label' => 'Jumlah Anggota', 'align' => 'right'],
                        ['key' => 'jumlah_sumbangan', 'label' => 'Jumlah Sumbangan', 'align' => 'right'],
                    ],
                    'rows' => $paged['rows'],
                    'totals' => [
                        'jumlah_anggota' => array_sum(array_column($rows, 'jumlah_anggota')),
                        'jumlah_sumbangan' => array_sum(array_column($rows, 'jumlah_sumbangan')),
                    ],
                    'meta' => $paged['meta'],
                ];
            }

            $paged = $this->paginateQuery(
                $query->select(['ID', 'MemberNo', 'DonorName', 'ItemTitle', 'Quantity', 'DonatedAt', 'Notes'])->orderByDesc('ID'),
                $perPage,
                $page,
                fn ($d, $no) => [
                    'no' => $no,
                    'tanggal_sumbangan' => $d->DonatedAt?->format('d-m-Y') ?? '-',
                    'jumlah_sumbangan' => (int) $d->Quantity,
                    'member_no' => $d->MemberNo ?? '-',
                    'anggota' => $d->DonorName,
                    'judul_sumbangan' => $d->ItemTitle,
                    'keterangan' => $d->Notes ?? '-',
                ]
            );

            return [
                'title' => 'Laporan Sumbangan Anggota (Detail Data)',
                'mode' => 'detail',
                'columns' => [
                    ['key' => 'no', 'label' => 'No.'],
                    ['key' => 'tanggal_sumbangan', 'label' => 'Tanggal Sumbangan'],
                    ['key' => 'jumlah_sumbangan', 'label' => 'Jumlah Sumbangan', 'align' => 'right'],
                    ['key' => 'member_no', 'label' => 'Nomor Anggota'],
                    ['key' => 'anggota', 'label' => 'Anggota / Penyumbang'],
                    ['key' => 'judul_sumbangan', 'label' => 'Judul Koleksi'],
                    ['key' => 'keterangan', 'label' => 'Keterangan'],
                ],
                'rows' => $paged['rows'],
                'meta' => $paged['meta'],
            ];
        }

        // Perpendaftaran, Perpanjangan, Raport Siswa, Bebas Pustaka
        $dateCol = $report === 'perpanjangan' ? 'UpdateDate' : 'RegisterDate';
        $query = $this->applyRange(Member::query(), $dateCol, $from, $to);
        $this->applyMemberCriteria($query, $criteria);

        if ($report === 'bebas_pustaka') {
            $query->whereDoesntHave('loans', fn ($q) => $q->where('LoanStatus', 'Loan'));
        }

        if ($mode === 'frequency') {
            $items = $query->select(['ID', $dateCol, 'JenisAnggota_id'])->get()
                ->groupBy(fn ($m) => ($m->{$dateCol}?->format('d-m-Y') ?? '-'))
                ->map(fn ($grp, $tgl) => [
                    'tanggal' => $tgl,
                    'jumlah' => $grp->count(),
                ])
                ->values()
                ->all();
            $rows = array_map(fn ($r, $i) => ['no' => $i + 1, ...$r], $items, array_keys($items));
            $paged = $this->paginateRows($rows, $perPage, $page);

            $titleMap = [
                'perpendaftaran' => 'Laporan Anggota Per Pendaftaran (Frekuensi)',
                'perpanjangan' => 'Laporan Anggota Per Perpanjangan (Frekuensi)',
                'raport_siswa' => 'Laporan Raport Siswa (Frekuensi)',
                'bebas_pustaka' => 'Laporan Anggota Bebas Pustaka (Frekuensi)',
            ];

            return [
                'title' => $titleMap[$report] ?? 'Laporan Anggota (Frekuensi)',
                'mode' => 'frequency',
                'columns' => [
                    ['key' => 'no', 'label' => 'No.'],
                    ['key' => 'tanggal', 'label' => $report === 'perpanjangan' ? 'Tanggal Perpanjangan' : 'Tanggal'],
                    ['key' => 'jumlah', 'label' => 'Jumlah Anggota', 'align' => 'right'],
                ],
                'rows' => $paged['rows'],
                'totals' => ['jumlah' => array_sum(array_column($rows, 'jumlah'))],
                'meta' => $paged['meta'],
            ];
        }

        $paged = $this->paginateQuery(
            $query->select([
                'ID', 'MemberNo', 'Fullname', 'Gender', 'PlaceOfBirth', 'DateOfBirth',
                'IdentityType', 'IdentityNo', 'Address', 'City', 'Province', 'Phone', 'Email',
                'JenisAnggota_id', 'JobName', 'EducationLevel', 'UnitKerja', 'StatusAnggota_id',
                'RegisterDate', 'EndDate', 'RegistrationFee', 'UpdateDate',
            ])->orderByDesc('ID'),
            $perPage,
            $page,
            fn ($m, $no) => [
                'no' => $no,
                'tanggal' => ($report === 'perpanjangan' ? $m->UpdateDate : $m->RegisterDate)?->format('d-m-Y') ?? '-',
                'member_no' => $m->MemberNo,
                'anggota' => $m->Fullname,
                'gender' => $m->Gender ?? '-',
                'ttl' => trim(($m->PlaceOfBirth ?? '-') . ', ' . ($m->DateOfBirth ? Carbon::parse($m->DateOfBirth)->format('d-m-Y') : '-')),
                'identity_type' => $m->IdentityType ?? '-',
                'identity_no' => $m->IdentityNo ?? '-',
                'alamat' => $m->Address ?? '-',
                'kota' => $m->City ?? '-',
                'provinsi' => $m->Province ?? '-',
                'telepon' => $m->Phone ?? '-',
                'email' => $m->Email ?? '-',
                'jenis_anggota' => $m->jenis_label,
                'pekerjaan' => $m->JobName ?? '-',
                'pendidikan' => $m->EducationLevel ?? '-',
                'status' => $m->status_label,
                'end_date' => $m->EndDate?->format('d-m-Y') ?? '-',
                'biaya' => number_format((float) $m->RegistrationFee, 0, ',', '.'),
            ]
        );

        return [
            'title' => match ($report) {
                'perpanjangan' => 'Laporan Anggota Per Perpanjangan (Detail Data)',
                'raport_siswa' => 'Laporan Raport Siswa (Detail Data)',
                'bebas_pustaka' => 'Laporan Anggota Bebas Pustaka (Detail Data)',
                default => 'Laporan Anggota Per Pendaftaran (Detail Data)',
            },
            'mode' => 'detail',
            'columns' => [
                ['key' => 'no', 'label' => 'No.'],
                ['key' => 'tanggal', 'label' => $report === 'perpanjangan' ? 'Tanggal Perpanjangan' : 'Tanggal'],
                ['key' => 'member_no', 'label' => 'Nomor Anggota'],
                ['key' => 'anggota', 'label' => 'Anggota'],
                ['key' => 'gender', 'label' => 'Jenis Kelamin'],
                ['key' => 'ttl', 'label' => 'Tempat & Tanggal Lahir'],
                ['key' => 'identity_type', 'label' => 'Jenis Identitas'],
                ['key' => 'identity_no', 'label' => 'Nomor Identitas'],
                ['key' => 'alamat', 'label' => 'Alamat'],
                ['key' => 'kota', 'label' => 'Kabupaten / Kota'],
                ['key' => 'provinsi', 'label' => 'Provinsi'],
                ['key' => 'telepon', 'label' => 'Telepon'],
                ['key' => 'email', 'label' => 'Email'],
                ['key' => 'jenis_anggota', 'label' => 'Jenis Anggota'],
                ['key' => 'pekerjaan', 'label' => 'Pekerjaan'],
                ['key' => 'pendidikan', 'label' => 'Pendidikan'],
                ['key' => 'status', 'label' => 'Status Keanggotaan'],
                ['key' => 'end_date', 'label' => 'Tanggal Akhir Berlaku'],
                ['key' => 'biaya', 'label' => 'Biaya', 'align' => 'right'],
            ],
            'rows' => $paged['rows'],
            'meta' => $paged['meta'],
        ];
    }

    // ==================== 4. SIRKULASI (8 SUB-LAPORAN) ====================

    private function runSirkulasi(string $report, string $mode, ?Carbon $from, ?Carbon $to, array $criteria, array $flags, int $rank, int $perPage, int $page): array
    {
        if ($report === 'kinerja_user_peminjaman') {
            return $this->runAuditLogPerformance('Laporan Kinerja User Peminjaman', 'loan', $mode, $from, $to, $criteria, $flags, $perPage, $page);
        }
        if ($report === 'kinerja_user_pengembalian') {
            return $this->runAuditLogPerformance('Laporan Kinerja User Pengembalian', 'return', $mode, $from, $to, $criteria, $flags, $perPage, $page);
        }

        if ($report === 'sangsi_pelanggaran') {
            $query = $this->applyRange(Pelanggaran::query()->with(['member:ID,MemberNo,Fullname,JenisAnggota_id', 'collection:ID,NoInduk,Title']), 'CreateDate', $from, $to);
            foreach ($criteria as $c) {
                $k = (string) ($c['key'] ?? '');
                $v = trim((string) ($c['value'] ?? ''));
                if ($k === '' || $v === '') {
                    continue;
                }
                match ($k) {
                    'no_anggota' => $query->whereHas('member', fn ($q) => $q->where('MemberNo', $v)),
                    'jenis_anggota' => $query->whereHas('member', fn ($q) => $q->where('JenisAnggota_id', (int) $v)),
                    default => null,
                };
            }

            if ($mode === 'frequency') {
                $items = $query->select(['ID', 'CreateDate', 'Collection_id', 'JumlahDenda', 'JumlahSuspend'])->get()
                    ->groupBy(fn ($p) => $p->CreateDate?->format('d-m-Y') ?? '-')
                    ->map(fn ($grp, $tgl) => [
                        'tanggal' => $tgl,
                        'jumlah_eksemplar' => $grp->count(),
                        'total_uang' => (float) $grp->sum('JumlahDenda'),
                        'total_skorsing' => (int) $grp->sum('JumlahSuspend'),
                    ])
                    ->values()
                    ->all();
                $rows = array_map(fn ($r, $i) => ['no' => $i + 1, ...$r], $items, array_keys($items));
                $paged = $this->paginateRows($rows, $perPage, $page);

                return [
                    'title' => 'Laporan Sanksi Pelanggaran Peminjaman (Frekuensi)',
                    'mode' => 'frequency',
                    'columns' => [
                        ['key' => 'no', 'label' => 'No.'],
                        ['key' => 'tanggal', 'label' => 'Tanggal Pelanggaran'],
                        ['key' => 'jumlah_eksemplar', 'label' => 'Jumlah Eksemplar', 'align' => 'right'],
                        ['key' => 'total_uang', 'label' => 'Total Uang (Rp)', 'align' => 'right'],
                        ['key' => 'total_skorsing', 'label' => 'Total Skorsing (Hari)', 'align' => 'right'],
                    ],
                    'rows' => $paged['rows'],
                    'totals' => [
                        'jumlah_eksemplar' => array_sum(array_column($rows, 'jumlah_eksemplar')),
                        'total_uang' => array_sum(array_column($rows, 'total_uang')),
                        'total_skorsing' => array_sum(array_column($rows, 'total_skorsing')),
                    ],
                    'meta' => $paged['meta'],
                ];
            }

            $paged = $this->paginateQuery(
                $query->select(['ID', 'CollectionLoan_id', 'JenisPelanggaran_id', 'JumlahDenda', 'JumlahSuspend', 'Paid', 'Member_id', 'Collection_id', 'CreateDate'])->orderByDesc('ID'),
                $perPage,
                $page,
                fn ($p, $no) => [
                    'no' => $no,
                    'tanggal' => $p->CreateDate?->format('d-m-Y') ?? '-',
                    'jenis_pelanggaran' => match ((int) $p->JenisPelanggaran_id) {
                        1 => 'Terlambat',
                        2 => 'Rusak',
                        3 => 'Hilang',
                        default => 'Pelanggaran',
                    },
                    'denda_uang' => number_format((float) $p->JumlahDenda, 0, ',', '.'),
                    'skorsing' => (int) $p->JumlahSuspend . ' hari',
                    'lunas' => $p->Paid ? 'Lunas' : 'Belum Lunas',
                    'member_no' => $p->member?->MemberNo ?? '-',
                    'nama_anggota' => $p->member?->Fullname ?? '-',
                    'bibliografis' => $p->collection?->Title ?? '-',
                    'no_induk' => $p->collection?->NoInduk ?? '-',
                ]
            );

            return [
                'title' => 'Laporan Sanksi Pelanggaran Peminjaman (Detail Data)',
                'mode' => 'detail',
                'columns' => [
                    ['key' => 'no', 'label' => 'No.'],
                    ['key' => 'tanggal', 'label' => 'Tanggal'],
                    ['key' => 'jenis_pelanggaran', 'label' => 'Jenis Pelanggaran'],
                    ['key' => 'denda_uang', 'label' => 'Denda Uang', 'align' => 'right'],
                    ['key' => 'skorsing', 'label' => 'Skorsing'],
                    ['key' => 'lunas', 'label' => 'Status'],
                    ['key' => 'member_no', 'label' => 'Nomor Anggota'],
                    ['key' => 'nama_anggota', 'label' => 'Nama Anggota'],
                    ['key' => 'bibliografis', 'label' => 'Data Bibliografis'],
                    ['key' => 'no_induk', 'label' => 'Nomor Induk'],
                ],
                'rows' => $paged['rows'],
                'meta' => $paged['meta'],
            ];
        }

        // Peminjaman, Perpanjangan, Koleksi Sering Dipinjam, Anggota Sering Meminjam, Pengembalian Terlambat
        $query = $this->applyRange(
            CollectionLoanItem::query()->with([
                'member:ID,MemberNo,Fullname,Gender',
                'collection:ID,Catalog_id,NoInduk,NomorBarcode,Title,CallNumber',
            ]),
            'LoanDate',
            $from,
            $to
        );

        if ($report === 'perpanjangan_peminjaman') {
            $query->whereHas('loan', fn ($q) => $q->where('ExtendCount', '>', 0));
        }

        if ($report === 'pengembalian_terlambat') {
            $query->where('LoanStatus', 'Return')->where('LateDays', '>', 0);
        }

        if (! empty($flags['belum_kembali'])) {
            $query->where('LoanStatus', 'Loan');
        } elseif (! empty($flags['sudah_kembali'])) {
            $query->where('LoanStatus', 'Return');
        }
        if (! empty($flags['sudah_tgl_jatuh'])) {
            $query->where('DueDate', '<', now());
        } elseif (! empty($flags['belum_tgl_jatuh'])) {
            $query->where('DueDate', '>=', now());
        }

        foreach ($criteria as $c) {
            $k = (string) ($c['key'] ?? '');
            $v = trim((string) ($c['value'] ?? ''));
            if ($k === '' || $v === '') {
                continue;
            }
            if ($k === 'petugas') {
                $query->where('CreateBy', (int) $v);
            } elseif (in_array($k, ['no_anggota', 'jenis_kelamin', 'jenis_anggota', 'Jenis_Anggota', 'Status_Anggota', 'Pekerjaan', 'Pendidikan', 'unit_kerja', 'jenis_identitas', 'propinsi', 'kabupaten', 'propinsi2', 'kabupaten2', 'nama_institusi'], true)) {
                $query->whereHas('member', fn ($mq) => $this->applyMemberCriteria($mq, [$c]));
            } else {
                $query->whereHas('collection', fn ($cq) => $this->applyCollectionCriteria($cq, [$c]));
            }
        }

        if ($report === 'koleksi_sering_dipinjam' && $mode === 'frequency') {
            $items = $query->select(['ID', 'Collection_id', 'LoanDate'])->get()
                ->groupBy('Collection_id')
                ->map(fn ($grp) => [
                    'tanggal' => $grp->max('LoanDate')?->format('d-m-Y') ?? '-',
                    'bibliografis' => $grp->first()->collection?->Title ?? '-',
                    'jumlah_peminjaman' => $grp->count(),
                ])
                ->sortByDesc('jumlah_peminjaman')
                ->take($rank)
                ->values()
                ->all();
            $rows = array_map(fn ($r, $i) => ['no' => $i + 1, ...$r], $items, array_keys($items));
            $paged = $this->paginateRows($rows, $perPage, $page);

            return [
                'title' => "Laporan Top {$rank} Koleksi Sering Dipinjam (Frekuensi)",
                'mode' => 'frequency',
                'columns' => [
                    ['key' => 'no', 'label' => 'No.'],
                    ['key' => 'tanggal', 'label' => 'Tanggal Terakhir Pinjam'],
                    ['key' => 'bibliografis', 'label' => 'Data Bibliografis'],
                    ['key' => 'jumlah_peminjaman', 'label' => 'Jumlah Peminjaman', 'align' => 'right'],
                ],
                'rows' => $paged['rows'],
                'totals' => ['jumlah_peminjaman' => array_sum(array_column($rows, 'jumlah_peminjaman'))],
                'meta' => $paged['meta'],
            ];
        }

        if ($report === 'anggota_sering_meminjam' && $mode === 'frequency') {
            $items = $query->select(['ID', 'member_id', 'Collection_id', 'LoanDate'])->get()
                ->groupBy('member_id')
                ->map(fn ($grp) => [
                    'tanggal' => $grp->max('LoanDate')?->format('d-m-Y') ?? '-',
                    'member_no' => $grp->first()->member?->MemberNo ?? '-',
                    'nama_anggota' => $grp->first()->member?->Fullname ?? '-',
                    'jumlah_judul' => $grp->pluck('collection.Catalog_id')->filter()->unique()->count() ?: $grp->pluck('Collection_id')->unique()->count(),
                    'jumlah_eksemplar' => $grp->count(),
                ])
                ->sortByDesc('jumlah_eksemplar')
                ->take($rank)
                ->values()
                ->all();
            $rows = array_map(fn ($r, $i) => ['no' => $i + 1, ...$r], $items, array_keys($items));
            $paged = $this->paginateRows($rows, $perPage, $page);

            return [
                'title' => "Laporan Top {$rank} Anggota Sering Meminjam (Frekuensi)",
                'mode' => 'frequency',
                'columns' => [
                    ['key' => 'no', 'label' => 'No.'],
                    ['key' => 'tanggal', 'label' => 'Tanggal Terakhir Pinjam'],
                    ['key' => 'member_no', 'label' => 'Nomor Anggota'],
                    ['key' => 'nama_anggota', 'label' => 'Nama Anggota'],
                    ['key' => 'jumlah_judul', 'label' => 'Jumlah Judul', 'align' => 'right'],
                    ['key' => 'jumlah_eksemplar', 'label' => 'Jumlah Eksemplar', 'align' => 'right'],
                ],
                'rows' => $paged['rows'],
                'totals' => [
                    'jumlah_judul' => array_sum(array_column($rows, 'jumlah_judul')),
                    'jumlah_eksemplar' => array_sum(array_column($rows, 'jumlah_eksemplar')),
                ],
                'meta' => $paged['meta'],
            ];
        }

        if ($mode === 'frequency') {
            $items = $query->select(['ID', 'CollectionLoan_id', 'Collection_id', 'LoanDate'])->get()
                ->groupBy(fn ($i) => $i->LoanDate?->format('d-m-Y') ?? '-')
                ->map(fn ($grp, $tgl) => [
                    'tanggal' => $tgl,
                    'jumlah_peminjaman' => $grp->pluck('CollectionLoan_id')->unique()->count(),
                    'jumlah_judul' => $grp->pluck('collection.Catalog_id')->filter()->unique()->count() ?: $grp->pluck('Collection_id')->unique()->count(),
                    'jumlah_eksemplar' => $grp->count(),
                ])
                ->values()
                ->all();
            $rows = array_map(fn ($r, $i) => ['no' => $i + 1, ...$r], $items, array_keys($items));
            $paged = $this->paginateRows($rows, $perPage, $page);

            return [
                'title' => match ($report) {
                    'perpanjangan_peminjaman' => 'Laporan Perpanjangan Peminjaman (Frekuensi)',
                    'pengembalian_terlambat' => 'Laporan Pengembalian Terlambat (Frekuensi)',
                    default => 'Laporan Peminjaman (Frekuensi)',
                },
                'mode' => 'frequency',
                'columns' => [
                    ['key' => 'no', 'label' => 'No.'],
                    ['key' => 'tanggal', 'label' => 'Tanggal'],
                    ['key' => 'jumlah_peminjaman', 'label' => 'Jumlah Peminjaman', 'align' => 'right'],
                    ['key' => 'jumlah_judul', 'label' => 'Jumlah Judul', 'align' => 'right'],
                    ['key' => 'jumlah_eksemplar', 'label' => 'Jumlah Eksemplar', 'align' => 'right'],
                ],
                'rows' => $paged['rows'],
                'totals' => [
                    'jumlah_peminjaman' => array_sum(array_column($rows, 'jumlah_peminjaman')),
                    'jumlah_judul' => array_sum(array_column($rows, 'jumlah_judul')),
                    'jumlah_eksemplar' => array_sum(array_column($rows, 'jumlah_eksemplar')),
                ],
                'meta' => $paged['meta'],
            ];
        }

        $paged = $this->paginateQuery(
            $query->select(['ID', 'CollectionLoan_id', 'LoanDate', 'DueDate', 'ActualReturn', 'LateDays', 'LoanStatus', 'Collection_id', 'member_id'])->orderByDesc('ID'),
            $perPage,
            $page,
            fn ($item, $no) => [
                'no' => $no,
                'tanggal_pinjam' => $item->LoanDate?->format('d-m-Y') ?? '-',
                'jatuh_tempo' => $item->DueDate?->format('d-m-Y') ?? '-',
                'tanggal_kembali' => $item->ActualReturn?->format('d-m-Y') ?? '-',
                'hari_telat' => (int) $item->LateDays,
                'no_induk' => $item->collection?->NoInduk ?? '-',
                'barcode' => $item->collection?->NomorBarcode ?? '-',
                'bibliografis' => $item->collection?->Title ?? '-',
                'call_number' => $item->collection?->CallNumber ?? '-',
                'member_no' => $item->member?->MemberNo ?? '-',
                'nama_anggota' => $item->member?->Fullname ?? '-',
                'gender' => $item->member?->Gender ?? '-',
                'status' => $item->LoanStatus,
            ]
        );

        return [
            'title' => match ($report) {
                'perpanjangan_peminjaman' => 'Laporan Perpanjangan Peminjaman (Detail Data)',
                'koleksi_sering_dipinjam' => 'Laporan Koleksi Sering Dipinjam (Detail Data)',
                'anggota_sering_meminjam' => 'Laporan Anggota Sering Meminjam (Detail Data)',
                'pengembalian_terlambat' => 'Laporan Pengembalian Terlambat (Detail Data)',
                default => 'Laporan Peminjaman (Detail Data)',
            },
            'mode' => 'detail',
            'columns' => [
                ['key' => 'no', 'label' => 'No.'],
                ['key' => 'tanggal_pinjam', 'label' => 'Tanggal Pinjam'],
                ['key' => 'jatuh_tempo', 'label' => 'Tanggal Jatuh Tempo'],
                ['key' => 'tanggal_kembali', 'label' => 'Tanggal Dikembalikan'],
                ['key' => 'hari_telat', 'label' => 'Jumlah Hari Telat', 'align' => 'right'],
                ['key' => 'no_induk', 'label' => 'Nomor Induk'],
                ['key' => 'barcode', 'label' => 'Nomor Barcode'],
                ['key' => 'bibliografis', 'label' => 'Data Bibliografis'],
                ['key' => 'call_number', 'label' => 'Nomor Panggil'],
                ['key' => 'member_no', 'label' => 'Nomor Anggota'],
                ['key' => 'nama_anggota', 'label' => 'Nama Anggota'],
                ['key' => 'gender', 'label' => 'Jenis Kelamin'],
                ['key' => 'status', 'label' => 'Status'],
            ],
            'rows' => $paged['rows'],
            'meta' => $paged['meta'],
        ];
    }

    // ==================== 5. BUKU TAMU (3 SUB-LAPORAN) ====================

    private function runBukuTamu(string $report, string $mode, ?Carbon $from, ?Carbon $to, array $criteria, array $flags, int $rank, int $perPage, int $page): array
    {
        $query = $this->applyRange(MemberGuest::query(), 'VisitedAt', $from, $to);
        if ($report === 'kunjungan_khusus_anggota' || $report === 'anggota_sering_berkunjung') {
            $query->where('VisitorType', 'ANGGOTA');
        }
        if (! empty($flags['anggota']) && empty($flags['non_anggota'])) {
            $query->where('VisitorType', 'ANGGOTA');
        } elseif (! empty($flags['non_anggota']) && empty($flags['anggota'])) {
            $query->where('VisitorType', 'UMUM');
        }
        foreach ($criteria as $c) {
            if (($c['key'] ?? '') === 'ruang_perpus' && ! empty($c['value'])) {
                $query->where('Location', $c['value']);
            }
            if (($c['key'] ?? '') === 'nomer_anggota' && ! empty($c['value'])) {
                $query->where('MemberNo', $c['value']);
            }
        }

        if ($report === 'anggota_sering_berkunjung' && $mode === 'frequency') {
            $items = $query->select(['ID', 'MemberNo', 'VisitorName', 'VisitedAt'])->get()
                ->groupBy(fn ($g) => $g->MemberNo ?: $g->VisitorName)
                ->map(fn ($grp) => [
                    'tanggal' => $grp->max('VisitedAt')?->format('d-m-Y') ?? '-',
                    'member_no' => $grp->first()->MemberNo ?? '-',
                    'nama' => $grp->first()->VisitorName,
                    'jumlah_kunjungan' => $grp->count(),
                ])
                ->sortByDesc('jumlah_kunjungan')
                ->take($rank)
                ->values()
                ->all();
            $rows = array_map(fn ($r, $i) => ['no' => $i + 1, ...$r], $items, array_keys($items));
            $paged = $this->paginateRows($rows, $perPage, $page);

            return [
                'title' => "Laporan Top {$rank} Anggota Sering Berkunjung (Frekuensi)",
                'mode' => 'frequency',
                'columns' => [
                    ['key' => 'no', 'label' => 'No.'],
                    ['key' => 'tanggal', 'label' => 'Tanggal Terakhir'],
                    ['key' => 'member_no', 'label' => 'Nomor Anggota'],
                    ['key' => 'nama', 'label' => 'Nama'],
                    ['key' => 'jumlah_kunjungan', 'label' => 'Jumlah Kunjungan', 'align' => 'right'],
                ],
                'rows' => $paged['rows'],
                'totals' => ['jumlah_kunjungan' => array_sum(array_column($rows, 'jumlah_kunjungan'))],
                'meta' => $paged['meta'],
            ];
        }

        if ($mode === 'frequency') {
            $items = $query->select(['ID', 'VisitedAt', 'Location', 'VisitorType'])->get()
                ->groupBy(fn ($g) => ($g->VisitedAt?->format('d-m-Y') ?? '-') . '|' . ($g->Location ?? 'Ruang Utama'))
                ->map(function ($grp, $key) {
                    [$tgl, $loc] = explode('|', $key);
                    return [
                        'tanggal' => $tgl,
                        'lokasi' => $loc,
                        'jumlah_anggota' => $grp->where('VisitorType', 'ANGGOTA')->count(),
                        'jumlah_non_anggota' => $grp->where('VisitorType', '!=', 'ANGGOTA')->count(),
                    ];
                })
                ->values()
                ->all();
            $rows = array_map(fn ($r, $i) => ['no' => $i + 1, ...$r], $items, array_keys($items));
            $paged = $this->paginateRows($rows, $perPage, $page);

            return [
                'title' => $report === 'kunjungan_khusus_anggota' ? 'Laporan Kunjungan Khusus Anggota (Frekuensi)' : 'Laporan Kunjungan Periodik (Frekuensi)',
                'mode' => 'frequency',
                'columns' => [
                    ['key' => 'no', 'label' => 'No.'],
                    ['key' => 'tanggal', 'label' => 'Tanggal Kunjungan'],
                    ['key' => 'lokasi', 'label' => 'Lokasi Ruang'],
                    ['key' => 'jumlah_anggota', 'label' => 'Jumlah Anggota', 'align' => 'right'],
                    ['key' => 'jumlah_non_anggota', 'label' => 'Jumlah Non Anggota', 'align' => 'right'],
                ],
                'rows' => $paged['rows'],
                'totals' => [
                    'jumlah_anggota' => array_sum(array_column($rows, 'jumlah_anggota')),
                    'jumlah_non_anggota' => array_sum(array_column($rows, 'jumlah_non_anggota')),
                ],
                'meta' => $paged['meta'],
            ];
        }

        $paged = $this->paginateQuery(
            $query->select(['ID', 'MemberNo', 'VisitorName', 'VisitorType', 'Purpose', 'Location', 'VisitedAt'])->orderByDesc('ID'),
            $perPage,
            $page,
            fn ($g, $no) => [
                'no' => $no,
                'tanggal' => $g->VisitedAt?->format('d-m-Y H:i') ?? '-',
                'lokasi' => $g->Location ?? '-',
                'member_no' => $g->MemberNo ?? '-',
                'nama' => $g->VisitorName,
                'tipe' => $g->VisitorType,
                'tujuan' => $g->Purpose ?? '-',
            ]
        );

        return [
            'title' => 'Laporan Kunjungan Buku Tamu (Detail Data)',
            'mode' => 'detail',
            'columns' => [
                ['key' => 'no', 'label' => 'No.'],
                ['key' => 'tanggal', 'label' => 'Tanggal Kunjungan'],
                ['key' => 'lokasi', 'label' => 'Lokasi Ruang'],
                ['key' => 'member_no', 'label' => 'Nomor Anggota'],
                ['key' => 'nama', 'label' => 'Nama'],
                ['key' => 'tipe', 'label' => 'Tipe Pengunjung'],
                ['key' => 'tujuan', 'label' => 'Tujuan Kunjungan'],
            ],
            'rows' => $paged['rows'],
            'meta' => $paged['meta'],
        ];
    }

    // ==================== 6. LOKER (2 SUB-LAPORAN) ====================

    private function runLoker(string $report, string $mode, ?Carbon $from, ?Carbon $to, array $criteria, array $flags, int $perPage, int $page): array
    {
        $query = $this->applyRange(LockerTransaction::query()->with('locker:ID,Code,Name'), 'CheckedInAt', $from, $to);
        if (! empty($flags['belum_dikembalikan'])) {
            $query->whereNull('CheckedOutAt');
        } elseif (! empty($flags['sudah_dikembalikan'])) {
            $query->whereNotNull('CheckedOutAt');
        }
        if ($report === 'sangsi_pelanggaran_loker') {
            $query->whereNotNull('Notes')->where('Notes', '!=', '');
        }
        foreach ($criteria as $c) {
            if (($c['key'] ?? '') === 'no_anggota' && ! empty($c['value'])) {
                $query->where('MemberNo', $c['value']);
            }
        }

        if ($mode === 'frequency') {
            $items = $query->select(['ID', 'Locker_id', 'CheckedInAt'])->get()
                ->groupBy(fn ($l) => $l->CheckedInAt?->format('d-m-Y') ?? '-')
                ->map(fn ($grp, $tgl) => [
                    'tanggal' => $tgl,
                    'jumlah_loker' => $grp->pluck('Locker_id')->unique()->count(),
                    'jumlah_peminjaman' => $grp->count(),
                ])
                ->values()
                ->all();
            $rows = array_map(fn ($r, $i) => ['no' => $i + 1, ...$r], $items, array_keys($items));
            $paged = $this->paginateRows($rows, $perPage, $page);

            return [
                'title' => $report === 'sangsi_pelanggaran_loker' ? 'Laporan Sanksi Pelanggaran Loker (Frekuensi)' : 'Laporan Peminjaman Loker Periodik (Frekuensi)',
                'mode' => 'frequency',
                'columns' => [
                    ['key' => 'no', 'label' => 'No.'],
                    ['key' => 'tanggal', 'label' => 'Tanggal Pinjam'],
                    ['key' => 'jumlah_loker', 'label' => 'Jumlah Loker', 'align' => 'right'],
                    ['key' => 'jumlah_peminjaman', 'label' => 'Jumlah Peminjaman', 'align' => 'right'],
                ],
                'rows' => $paged['rows'],
                'totals' => [
                    'jumlah_loker' => array_sum(array_column($rows, 'jumlah_loker')),
                    'jumlah_peminjaman' => array_sum(array_column($rows, 'jumlah_peminjaman')),
                ],
                'meta' => $paged['meta'],
            ];
        }

        $paged = $this->paginateQuery(
            $query->select(['ID', 'Locker_id', 'MemberNo', 'MemberName', 'CheckedInAt', 'CheckedOutAt', 'Notes'])->orderByDesc('ID'),
            $perPage,
            $page,
            fn ($l, $no) => [
                'no' => $no,
                'tanggal_pinjam' => $l->CheckedInAt?->format('d-m-Y H:i') ?? '-',
                'tanggal_kembali' => $l->CheckedOutAt?->format('d-m-Y H:i') ?? 'Belum Dikembalikan',
                'no_loker' => $l->locker?->Code ?? '-',
                'member_no' => $l->MemberNo,
                'nama' => $l->MemberName,
                'catatan' => $l->Notes ?? '-',
            ]
        );

        return [
            'title' => $report === 'sangsi_pelanggaran_loker' ? 'Laporan Sanksi Pelanggaran Loker (Detail Data)' : 'Laporan Peminjaman Loker Periodik (Detail Data)',
            'mode' => 'detail',
            'columns' => [
                ['key' => 'no', 'label' => 'No.'],
                ['key' => 'tanggal_pinjam', 'label' => 'Tanggal Pinjam'],
                ['key' => 'tanggal_kembali', 'label' => 'Tanggal Dikembalikan'],
                ['key' => 'no_loker', 'label' => 'Nomor Loker'],
                ['key' => 'member_no', 'label' => 'Nomor Anggota / Kunjungan'],
                ['key' => 'nama', 'label' => 'Nama'],
                ['key' => 'catatan', 'label' => 'Keterangan'],
            ],
            'rows' => $paged['rows'],
            'meta' => $paged['meta'],
        ];
    }

    // ==================== 7. BACA DITEMPAT (4 SUB-LAPORAN) ====================

    private function runBacaDitempat(string $report, string $mode, ?Carbon $from, ?Carbon $to, array $criteria, array $flags, int $rank, int $perPage, int $page): array
    {
        $query = $this->applyRange(ReadOnLocation::query()->with('collection:ID,Catalog_id,NoInduk,Title'), 'ReadAt', $from, $to);

        if ($report === 'anggota_sering') {
            $query->whereNotNull('MemberNo')->where('MemberNo', '!=', '');
        } elseif ($report === 'non_anggota_sering') {
            $query->where(fn ($q) => $q->whereNull('MemberNo')->orWhere('MemberNo', ''));
        }
        if (! empty($flags['anggota']) && empty($flags['non_anggota'])) {
            $query->whereNotNull('MemberNo')->where('MemberNo', '!=', '');
        } elseif (! empty($flags['non_anggota']) && empty($flags['anggota'])) {
            $query->where(fn ($q) => $q->whereNull('MemberNo')->orWhere('MemberNo', ''));
        }
        if ($criteria !== []) {
            $query->whereHas('collection', fn ($cq) => $this->applyCollectionCriteria($cq, $criteria));
        }

        if ($report === 'koleksi_sering' && $mode === 'frequency') {
            $items = $query->select(['ID', 'Collection_id', 'ReadAt'])->get()
                ->groupBy('Collection_id')
                ->map(fn ($grp) => [
                    'tanggal' => $grp->max('ReadAt')?->format('d-m-Y') ?? '-',
                    'bibliografis' => $grp->first()->collection?->Title ?? '-',
                    'jumlah_pembaca' => $grp->count(),
                ])
                ->sortByDesc('jumlah_pembaca')
                ->take($rank)
                ->values()
                ->all();
            $rows = array_map(fn ($r, $i) => ['no' => $i + 1, ...$r], $items, array_keys($items));
            $paged = $this->paginateRows($rows, $perPage, $page);

            return [
                'title' => "Laporan Top {$rank} Koleksi Sering Dibaca di Tempat (Frekuensi)",
                'mode' => 'frequency',
                'columns' => [
                    ['key' => 'no', 'label' => 'No.'],
                    ['key' => 'tanggal', 'label' => 'Tanggal Terakhir'],
                    ['key' => 'bibliografis', 'label' => 'Data Bibliografis'],
                    ['key' => 'jumlah_pembaca', 'label' => 'Jumlah Pembaca', 'align' => 'right'],
                ],
                'rows' => $paged['rows'],
                'totals' => ['jumlah_pembaca' => array_sum(array_column($rows, 'jumlah_pembaca'))],
                'meta' => $paged['meta'],
            ];
        }

        if (in_array($report, ['anggota_sering', 'non_anggota_sering'], true) && $mode === 'frequency') {
            $items = $query->select(['ID', 'MemberNo', 'Collection_id', 'ReadAt'])->get()
                ->groupBy(fn ($r) => $r->MemberNo ?: 'Pengunjung Umum')
                ->map(fn ($grp, $key) => [
                    'tanggal' => $grp->max('ReadAt')?->format('d-m-Y') ?? '-',
                    'member_no' => $key,
                    'jumlah_eksemplar' => $grp->count(),
                    'jumlah_judul' => $grp->pluck('collection.Catalog_id')->filter()->unique()->count() ?: $grp->pluck('Collection_id')->unique()->count(),
                ])
                ->sortByDesc('jumlah_eksemplar')
                ->take($rank)
                ->values()
                ->all();
            $rows = array_map(fn ($r, $i) => ['no' => $i + 1, ...$r], $items, array_keys($items));
            $paged = $this->paginateRows($rows, $perPage, $page);

            return [
                'title' => $report === 'non_anggota_sering' ? "Laporan Top {$rank} Non Anggota Sering Baca Ditempat" : "Laporan Top {$rank} Anggota Sering Baca Ditempat",
                'mode' => 'frequency',
                'columns' => [
                    ['key' => 'no', 'label' => 'No.'],
                    ['key' => 'tanggal', 'label' => 'Tanggal'],
                    ['key' => 'member_no', 'label' => $report === 'non_anggota_sering' ? 'Nomor Pengunjung' : 'Nomor Anggota'],
                    ['key' => 'jumlah_eksemplar', 'label' => 'Jumlah Eksemplar Dibaca', 'align' => 'right'],
                    ['key' => 'jumlah_judul', 'label' => 'Jumlah Judul Dibaca', 'align' => 'right'],
                ],
                'rows' => $paged['rows'],
                'totals' => [
                    'jumlah_eksemplar' => array_sum(array_column($rows, 'jumlah_eksemplar')),
                    'jumlah_judul' => array_sum(array_column($rows, 'jumlah_judul')),
                ],
                'meta' => $paged['meta'],
            ];
        }

        if ($mode === 'frequency') {
            $items = $query->select(['ID', 'ReadAt', 'LocationName'])->get()
                ->groupBy(fn ($r) => ($r->ReadAt?->format('d-m-Y') ?? '-') . '|' . ($r->LocationName ?? 'Ruang Baca Umum'))
                ->map(function ($grp, $key) {
                    [$tgl, $loc] = explode('|', $key);
                    return [
                        'tanggal' => $tgl,
                        'lokasi' => $loc,
                        'jumlah_pembaca' => $grp->count(),
                    ];
                })
                ->values()
                ->all();
            $rows = array_map(fn ($r, $i) => ['no' => $i + 1, ...$r], $items, array_keys($items));
            $paged = $this->paginateRows($rows, $perPage, $page);

            return [
                'title' => 'Laporan Baca Ditempat Berdasarkan Koleksi (Frekuensi)',
                'mode' => 'frequency',
                'columns' => [
                    ['key' => 'no', 'label' => 'No.'],
                    ['key' => 'tanggal', 'label' => 'Tanggal'],
                    ['key' => 'lokasi', 'label' => 'Lokasi Ruang'],
                    ['key' => 'jumlah_pembaca', 'label' => 'Jumlah Pembaca', 'align' => 'right'],
                ],
                'rows' => $paged['rows'],
                'totals' => ['jumlah_pembaca' => array_sum(array_column($rows, 'jumlah_pembaca'))],
                'meta' => $paged['meta'],
            ];
        }

        $paged = $this->paginateQuery(
            $query->select(['ID', 'Collection_id', 'MemberNo', 'LocationName', 'ReadAt', 'ReturnedAt'])->orderByDesc('ID'),
            $perPage,
            $page,
            fn ($r, $no) => [
                'no' => $no,
                'tanggal_baca' => $r->ReadAt?->format('d-m-Y H:i') ?? '-',
                'lokasi' => $r->LocationName ?? '-',
                'no_induk' => $r->collection?->NoInduk ?? '-',
                'bibliografis' => $r->collection?->Title ?? '-',
                'member_no' => $r->MemberNo ?? 'Umum',
                'kembali' => $r->ReturnedAt?->format('d-m-Y H:i') ?? 'Masih Dibaca',
            ]
        );

        return [
            'title' => 'Laporan Baca Ditempat (Detail Data)',
            'mode' => 'detail',
            'columns' => [
                ['key' => 'no', 'label' => 'No.'],
                ['key' => 'tanggal_baca', 'label' => 'Tanggal Baca'],
                ['key' => 'lokasi', 'label' => 'Lokasi Ruang'],
                ['key' => 'no_induk', 'label' => 'Nomor Induk'],
                ['key' => 'bibliografis', 'label' => 'Data Bibliografis'],
                ['key' => 'member_no', 'label' => 'Nomor Anggota / Kunjungan'],
                ['key' => 'kembali', 'label' => 'Status'],
            ],
            'rows' => $paged['rows'],
            'meta' => $paged['meta'],
        ];
    }

    // ==================== 8. OPAC (2 SUB-LAPORAN) ====================

    private function runOpac(string $report, string $mode, ?Carbon $from, ?Carbon $to, array $criteria, int $rank, int $perPage, int $page): array
    {
        if ($report === 'log_download') {
            $query = $this->applyRange(Catalog::query()->where('IsOPAC', true)->withCount('files'), 'CreateDate', $from, $to);
            $paged = $this->paginateQuery(
                $query->select(['ID', 'BIBID', 'Title', 'Author', 'Publisher', 'CreateDate'])->orderByDesc('files_count')->orderByDesc('ID'),
                $perPage,
                $page,
                fn ($c, $no) => [
                    'no' => $no,
                    'tanggal' => $c->CreateDate?->format('d-m-Y') ?? '-',
                    'bibliografis' => "{$c->Title} ({$c->BIBID})",
                    'jumlah_konten' => (int) $c->files_count,
                ]
            );

            return [
                'title' => 'Laporan Log Download OPAC',
                'mode' => $mode,
                'columns' => [
                    ['key' => 'no', 'label' => 'No.'],
                    ['key' => 'tanggal', 'label' => 'Tanggal'],
                    ['key' => 'bibliografis', 'label' => 'Data Bibliografis'],
                    ['key' => 'jumlah_konten', 'label' => 'Konten Digital Tersedia', 'align' => 'right'],
                ],
                'rows' => $paged['rows'],
                'meta' => $paged['meta'],
            ];
        }

        $query = $this->applyRange(SearchHistory::query()->where('Channel', 'OPAC'), 'SearchedAt', $from, $to);
        foreach ($criteria as $c) {
            $k = (string) ($c['key'] ?? '');
            $v = trim((string) ($c['value'] ?? ''));
            if ($k === '' || $v === '') {
                continue;
            }
            match ($k) {
                'ip' => $query->where('IpAddress', $this->likeOp(), "%{$v}%"),
                'jenis_pencarian' => $query->where('SearchMode', $v),
                'keyword' => $query->where('QueryText', $this->likeOp(), "%{$v}%"),
                default => null,
            };
        }

        if ($mode === 'frequency') {
            $items = $query->select(['ID', 'SearchedAt', 'IpAddress'])->get()
                ->groupBy(fn ($s) => $s->SearchedAt?->format('d-m-Y') ?? '-')
                ->map(fn ($grp, $tgl) => [
                    'tanggal' => $tgl,
                    'jumlah_terminal' => $grp->pluck('IpAddress')->filter()->unique()->count(),
                    'jumlah_pencarian' => $grp->count(),
                ])
                ->values()
                ->all();
            $rows = array_map(fn ($r, $i) => ['no' => $i + 1, ...$r], $items, array_keys($items));
            $paged = $this->paginateRows($rows, $perPage, $page);

            return [
                'title' => 'Laporan Pemanfaatan OPAC Periodik (Frekuensi)',
                'mode' => 'frequency',
                'columns' => [
                    ['key' => 'no', 'label' => 'No.'],
                    ['key' => 'tanggal', 'label' => 'Tanggal'],
                    ['key' => 'jumlah_terminal', 'label' => 'Jumlah Terminal Komputer', 'align' => 'right'],
                    ['key' => 'jumlah_pencarian', 'label' => 'Jumlah Pencarian', 'align' => 'right'],
                ],
                'rows' => $paged['rows'],
                'totals' => [
                    'jumlah_terminal' => array_sum(array_column($rows, 'jumlah_terminal')),
                    'jumlah_pencarian' => array_sum(array_column($rows, 'jumlah_pencarian')),
                ],
                'meta' => $paged['meta'],
            ];
        }

        $paged = $this->paginateQuery(
            $query->select(['ID', 'SearchedAt', 'IpAddress', 'SearchMode', 'QueryText', 'ResultCount'])->orderByDesc('ID'),
            $perPage,
            $page,
            fn ($s, $no) => [
                'no' => $no,
                'tanggal_akses' => $s->SearchedAt?->format('d-m-Y H:i') ?? '-',
                'ip_address' => $s->IpAddress ?? '-',
                'jenis_pencarian' => $s->SearchMode,
                'kata_kunci' => $s->QueryText,
                'hasil' => (int) $s->ResultCount,
            ]
        );

        return [
            'title' => 'Laporan Pemanfaatan OPAC Periodik (Detail Data)',
            'mode' => 'detail',
            'columns' => [
                ['key' => 'no', 'label' => 'No.'],
                ['key' => 'tanggal_akses', 'label' => 'Tanggal Akses'],
                ['key' => 'ip_address', 'label' => 'IP Address'],
                ['key' => 'jenis_pencarian', 'label' => 'Jenis Pencarian'],
                ['key' => 'kata_kunci', 'label' => 'Kata Kunci'],
                ['key' => 'hasil', 'label' => 'Jumlah Hasil', 'align' => 'right'],
            ],
            'rows' => $paged['rows'],
            'meta' => $paged['meta'],
        ];
    }

    // ==================== 9. ARTIKEL (1 SUB-LAPORAN) ====================

    private function runArtikel(string $mode, ?Carbon $from, ?Carbon $to, int $rank, int $perPage, int $page): array
    {
        $query = $this->applyRange(CatalogArticle::query(), 'CreateDate', $from, $to);

        if ($mode === 'frequency') {
            $items = $query->select(['ID', 'Title', 'Author', 'CreateDate'])->orderByDesc('ID')->take($rank)->get()
                ->map(fn ($a, $i) => [
                    'no' => $i + 1,
                    'tanggal' => $a->CreateDate?->format('d-m-Y') ?? '-',
                    'bibliografis' => trim($a->Title . ($a->Author ? " / {$a->Author}" : '')),
                    'jumlah' => 1,
                ])->all();
            $paged = $this->paginateRows($items, $perPage, $page);

            return [
                'title' => 'Laporan Log Download Artikel (Frekuensi)',
                'mode' => 'frequency',
                'columns' => [
                    ['key' => 'no', 'label' => 'No.'],
                    ['key' => 'tanggal', 'label' => 'Tanggal'],
                    ['key' => 'bibliografis', 'label' => 'Data Bibliografis'],
                    ['key' => 'jumlah', 'label' => 'Jumlah', 'align' => 'right'],
                ],
                'rows' => $paged['rows'],
                'totals' => ['jumlah' => array_sum(array_column($items, 'jumlah'))],
                'meta' => $paged['meta'],
            ];
        }

        $paged = $this->paginateQuery(
            $query->select(['ID', 'Title', 'Author', 'Subject', 'Pages', 'PublishYear', 'CreateDate'])->orderByDesc('ID'),
            $perPage,
            $page,
            fn ($a, $no) => [
                'no' => $no,
                'tanggal' => $a->CreateDate?->format('d-m-Y') ?? '-',
                'bibliografis' => trim($a->Title . ($a->Author ? " / {$a->Author}" : '')),
                'subjek' => $a->Subject ?? '-',
                'tahun' => $a->PublishYear ?? '-',
            ]
        );

        return [
            'title' => 'Laporan Log Download Artikel (Detail Data)',
            'mode' => 'detail',
            'columns' => [
                ['key' => 'no', 'label' => 'No.'],
                ['key' => 'tanggal', 'label' => 'Tanggal'],
                ['key' => 'bibliografis', 'label' => 'Data Bibliografis'],
                ['key' => 'subjek', 'label' => 'Subjek'],
                ['key' => 'tahun', 'label' => 'Tahun'],
            ],
            'rows' => $paged['rows'],
            'meta' => $paged['meta'],
        ];
    }

    // ==================== 10. SMS GATEWAY (2 SUB-LAPORAN) ====================

    private function runSms(string $report, string $mode, ?Carbon $from, ?Carbon $to, array $criteria, int $perPage, int $page): array
    {
        $query = $this->applyRange(SmsLog::query(), 'SentAt', $from, $to);
        foreach ($criteria as $c) {
            if (($c['key'] ?? '') === 'no_anggota' && ! empty($c['value'])) {
                $query->where('MemberNo', $c['value']);
            }
        }

        if ($mode === 'frequency') {
            $items = $query->select(['ID', 'SentAt', 'MemberNo', 'Status'])->get()
                ->groupBy(fn ($s) => $s->SentAt?->format('d-m-Y') ?? '-')
                ->map(fn ($grp, $tgl) => [
                    'tanggal' => $tgl,
                    'jumlah_anggota' => $grp->pluck('MemberNo')->filter()->unique()->count(),
                    'terkirim' => $grp->where('Status', 'SENT')->count(),
                    'gagal' => $grp->where('Status', 'FAILED')->count(),
                ])
                ->values()
                ->all();
            $rows = array_map(fn ($r, $i) => ['no' => $i + 1, ...$r], $items, array_keys($items));
            $paged = $this->paginateRows($rows, $perPage, $page);

            return [
                'title' => $report === 'sms_terkirim' ? 'Laporan SMS Terkirim (Frekuensi)' : 'Laporan Pengiriman SMS Periodik (Frekuensi)',
                'mode' => 'frequency',
                'columns' => [
                    ['key' => 'no', 'label' => 'No.'],
                    ['key' => 'tanggal', 'label' => 'Tanggal Pengiriman'],
                    ['key' => 'jumlah_anggota', 'label' => 'Jumlah Anggota', 'align' => 'right'],
                    ['key' => 'terkirim', 'label' => 'Jumlah Pesan Terkirim', 'align' => 'right'],
                    ['key' => 'gagal', 'label' => 'Jumlah Pesan Gagal', 'align' => 'right'],
                ],
                'rows' => $paged['rows'],
                'totals' => [
                    'jumlah_anggota' => array_sum(array_column($rows, 'jumlah_anggota')),
                    'terkirim' => array_sum(array_column($rows, 'terkirim')),
                    'gagal' => array_sum(array_column($rows, 'gagal')),
                ],
                'meta' => $paged['meta'],
            ];
        }

        $paged = $this->paginateQuery(
            $query->select(['ID', 'SentAt', 'RecipientPhone', 'Status', 'MemberNo', 'Category', 'Message'])->orderByDesc('ID'),
            $perPage,
            $page,
            fn ($s, $no) => [
                'no' => $no,
                'tanggal' => $s->SentAt?->format('d-m-Y H:i') ?? '-',
                'hp' => $s->RecipientPhone,
                'status' => $s->Status,
                'member_no' => $s->MemberNo ?? '-',
                'kategori' => $s->Category,
                'pesan' => $s->Message,
            ]
        );

        return [
            'title' => $report === 'sms_terkirim' ? 'Laporan SMS Terkirim (Detail Data)' : 'Laporan Pengiriman SMS Periodik (Detail Data)',
            'mode' => 'detail',
            'columns' => [
                ['key' => 'no', 'label' => 'No.'],
                ['key' => 'tanggal', 'label' => 'Tanggal Pengiriman'],
                ['key' => 'hp', 'label' => 'Nomor Handphone'],
                ['key' => 'status', 'label' => 'Status Pengiriman'],
                ['key' => 'member_no', 'label' => 'Nomor Anggota'],
                ['key' => 'kategori', 'label' => 'Kategori'],
                ['key' => 'pesan', 'label' => 'Isi Pesan'],
            ],
            'rows' => $paged['rows'],
            'meta' => $paged['meta'],
        ];
    }

    // ==================== 11. DEPOSIT (10 SUB-LAPORAN) ====================

    private function runDeposit(string $report, ?Carbon $from, ?Carbon $to, array $criteria, array $flags, int $perPage, int $page): array
    {
        if (in_array($report, ['cardex', 'serial'], true)) {
            $query = $this->applyRange(SerialCardex::query(), 'ReceivedAt', $from, $to);
            foreach ($criteria as $c) {
                if (($c['key'] ?? '') === 'catalogs' && ! empty($c['value'])) {
                    $query->where('Catalog_id', (int) $c['value']);
                }
            }
            $paged = $this->paginateQuery(
                $query->select(['ID', 'SerialTitle', 'ISSN', 'Volume', 'IssueNumber', 'PublishDate', 'ReceivedAt', 'IsBound', 'BindingCode'])->orderByDesc('ID'),
                $perPage,
                $page,
                fn ($c, $no) => [
                    'no' => $no,
                    'tanggal' => $c->ReceivedAt?->format('d-m-Y') ?? '-',
                    'edisi_serial' => trim(($c->Volume ?? '-') . ' / ' . ($c->IssueNumber ?? '-')),
                    'judul' => $c->SerialTitle,
                    'issn' => $c->ISSN ?? '-',
                    'tanggal_terbit' => $c->PublishDate?->format('d-m-Y') ?? '-',
                    'jilid' => $c->IsBound ? ($c->BindingCode ?? 'Sudah Dijilid') : 'Belum',
                ]
            );

            return [
                'title' => $report === 'serial' ? 'Laporan Deposit Serial' : 'Laporan Deposit Cardex',
                'mode' => 'detail',
                'columns' => [
                    ['key' => 'no', 'label' => 'No.'],
                    ['key' => 'tanggal', 'label' => 'Tanggal Terima'],
                    ['key' => 'edisi_serial', 'label' => 'Nomor Edisi Serial'],
                    ['key' => 'judul', 'label' => 'Judul'],
                    ['key' => 'issn', 'label' => 'ISSN'],
                    ['key' => 'tanggal_terbit', 'label' => 'Tanggal Terbit'],
                    ['key' => 'jilid', 'label' => 'Status Jilid'],
                ],
                'rows' => $paged['rows'],
                'meta' => $paged['meta'],
            ];
        }

        $query = $this->applyRange(DepositTransaction::query(), 'ReceivedAt', $from, $to);
        foreach ($criteria as $c) {
            if (($c['key'] ?? '') === 'publisher' && ! empty($c['value'])) {
                $query->where('PublisherName', $this->likeOp(), '%' . trim((string) $c['value']) . '%');
            }
        }

        if (in_array($report, ['per_group', 'jenis_koleksi', 'wajib_serah', 'penerbit', 'penerbit_wilayah'], true)) {
            $groupField = $report === 'jenis_koleksi' ? 'DepositType' : 'PublisherName';
            $items = $query->select(['ID', $groupField, 'Title', 'Copies'])->get()
                ->groupBy(fn ($d) => $d->{$groupField} ?: '-')
                ->map(fn ($grp, $key) => [
                    'kelompok' => $key,
                    'jumlah_judul' => $grp->pluck('Title')->unique()->count(),
                    'jumlah_eksemplar' => (int) $grp->sum('Copies'),
                ])
                ->values()
                ->all();
            $rows = array_map(fn ($r, $i) => ['no' => $i + 1, ...$r], $items, array_keys($items));
            $paged = $this->paginateRows($rows, $perPage, $page);

            return [
                'title' => 'Laporan Deposit — ' . str_replace('_', ' ', ucwords($report, '_')),
                'mode' => 'frequency',
                'columns' => [
                    ['key' => 'no', 'label' => 'No.'],
                    ['key' => 'kelompok', 'label' => $report === 'jenis_koleksi' ? 'Jenis Koleksi' : 'Nama Penerbit / Group'],
                    ['key' => 'jumlah_judul', 'label' => 'Jumlah Judul', 'align' => 'right'],
                    ['key' => 'jumlah_eksemplar', 'label' => 'Jumlah Eksemplar', 'align' => 'right'],
                ],
                'rows' => $paged['rows'],
                'totals' => [
                    'jumlah_judul' => array_sum(array_column($rows, 'jumlah_judul')),
                    'jumlah_eksemplar' => array_sum(array_column($rows, 'jumlah_eksemplar')),
                ],
                'meta' => $paged['meta'],
            ];
        }

        $paged = $this->paginateQuery(
            $query->select(['ID', 'LetterNo', 'ThankYouLetterNo', 'PublisherName', 'Title', 'Author', 'ISBN', 'DepositType', 'Copies', 'ReceivedAt'])->orderByDesc('ID'),
            $perPage,
            $page,
            fn ($d, $no) => [
                'no' => $no,
                'tanggal' => $d->ReceivedAt?->format('d-m-Y') ?? '-',
                'no_surat' => $d->LetterNo,
                'no_ut' => $d->ThankYouLetterNo ?? '-',
                'penerbit' => $d->PublisherName,
                'jenis' => $d->DepositType,
                'judul' => $d->Title,
                'pengarang' => $d->Author ?? '-',
                'isbn' => $d->ISBN ?? '-',
                'eksemplar' => (int) $d->Copies,
            ]
        );

        return [
            'title' => 'Laporan Deposit — ' . str_replace('_', ' ', ucwords($report, '_')),
            'mode' => 'detail',
            'columns' => [
                ['key' => 'no', 'label' => 'No.'],
                ['key' => 'tanggal', 'label' => 'Tanggal Terima'],
                ['key' => 'no_surat', 'label' => 'Nomor Surat'],
                ['key' => 'no_ut', 'label' => 'No. Ucapan Terima Kasih'],
                ['key' => 'penerbit', 'label' => 'Nama Penerbit'],
                ['key' => 'jenis', 'label' => 'Jenis Deposit'],
                ['key' => 'judul', 'label' => 'Judul'],
                ['key' => 'pengarang', 'label' => 'Pengarang'],
                ['key' => 'isbn', 'label' => 'ISBN'],
                ['key' => 'eksemplar', 'label' => 'Jumlah Copy', 'align' => 'right'],
            ],
            'rows' => $paged['rows'],
            'meta' => $paged['meta'],
        ];
    }

    // ==================== HELPER KINERJA USER (AUDIT LOGS) ====================

    private function runAuditLogPerformance(string $title, string $resourceKeyword, string $mode, ?Carbon $from, ?Carbon $to, array $criteria, array $flags, int $perPage, int $page): array
    {
        $query = $this->applyRange(AuditLog::query()->where('resource', $this->likeOp(), "%{$resourceKeyword}%"), 'created_at', $from, $to);

        foreach ($criteria as $c) {
            if (($c['key'] ?? '') === 'kataloger' && ! empty($c['value'])) {
                $query->where('user_id', (int) $c['value']);
            }
        }
        if (! empty($flags['action'])) {
            $actionLike = match ((string) $flags['action']) {
                '0' => 'create',
                '1' => 'update',
                '2' => 'delete',
                default => '',
            };
            if ($actionLike !== '') {
                $query->where('action', $this->likeOp(), "%{$actionLike}%");
            }
        }

        if ($mode === 'frequency') {
            $items = $query->select(['id', 'user_name', 'created_at'])->get()
                ->groupBy(fn ($a) => ($a->created_at?->format('d-m-Y') ?? '-') . '|' . ($a->user_name ?? 'System'))
                ->map(function ($grp, $key) {
                    [$tgl, $user] = explode('|', $key);
                    return [
                        'tanggal' => $tgl,
                        'kataloger' => $user,
                        'jumlah' => $grp->count(),
                    ];
                })
                ->values()
                ->all();
            $rows = array_map(fn ($r, $i) => ['no' => $i + 1, ...$r], $items, array_keys($items));
            $paged = $this->paginateRows($rows, $perPage, $page);

            return [
                'title' => "{$title} (Frekuensi)",
                'mode' => 'frequency',
                'columns' => [
                    ['key' => 'no', 'label' => 'No.'],
                    ['key' => 'tanggal', 'label' => 'Tanggal'],
                    ['key' => 'kataloger', 'label' => 'Petugas / Kataloger'],
                    ['key' => 'jumlah', 'label' => 'Jumlah', 'align' => 'right'],
                ],
                'rows' => $paged['rows'],
                'totals' => ['jumlah' => array_sum(array_column($rows, 'jumlah'))],
                'meta' => $paged['meta'],
            ];
        }

        $paged = $this->paginateQuery(
            $query->select(['id', 'user_name', 'action', 'resource', 'resource_id', 'created_at'])->orderByDesc('id'),
            $perPage,
            $page,
            fn ($a, $no) => [
                'no' => $no,
                'tanggal' => $a->created_at?->format('d-m-Y H:i') ?? '-',
                'petugas' => $a->user_name ?? 'System',
                'aktifitas' => $a->action,
                'id_data' => $a->resource_id ?? '-',
                'deskripsi' => $a->resource,
            ]
        );

        return [
            'title' => "{$title} (Detail Data)",
            'mode' => 'detail',
            'columns' => [
                ['key' => 'no', 'label' => 'No.'],
                ['key' => 'tanggal', 'label' => 'Tanggal'],
                ['key' => 'petugas', 'label' => 'Username / Full Name'],
                ['key' => 'aktifitas', 'label' => 'Jenis Aktifitas'],
                ['key' => 'id_data', 'label' => 'ID Data'],
                ['key' => 'deskripsi', 'label' => 'Deskripsi'],
            ],
            'rows' => $paged['rows'],
            'meta' => $paged['meta'],
        ];
    }

    private function emptyResult(string $title, string $mode, int $perPage): array
    {
        return [
            'title' => $title,
            'mode' => $mode,
            'columns' => [],
            'rows' => [],
            'meta' => ['current_page' => 1, 'per_page' => $perPage, 'total' => 0, 'last_page' => 1],
        ];
    }
}
