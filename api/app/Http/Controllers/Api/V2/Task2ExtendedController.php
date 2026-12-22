<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\Catalog;
use App\Models\CatalogArticle;
use App\Models\Collection;
use App\Models\GroupGuest;
use App\Models\Locker;
use App\Models\Member;
use App\Models\MemberDonation;
use App\Models\MemberGuest;
use App\Models\SerialCardex;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Services\CatalogService;
use App\Support\ApiResponse;
use App\Support\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class Task2ExtendedController extends Controller
{
    public function __construct(private readonly CatalogService $catalogService)
    {
    }

    // --- MEMBER GUESTS & DONATIONS ---
    public function listGuests(Request $request): JsonResponse
    {
        $tab = (string) $request->query('tab', 'anggota');
        $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $perPage = $request->boolean('all') ? 1000 : min(200, max(1, (int) $request->query('per_page', 10)));

        if ($tab === 'rombongan') {
            $query = GroupGuest::query()
                ->select([
                    'ID',
                    'NoPengunjung',
                    'NamaKetua',
                    'AsalInstansi',
                    'CountPersonel',
                    'Location',
                    'LocationLibraryName',
                    'Purpose',
                    'VisitedAt',
                ])
                ->orderByDesc('VisitedAt')
                ->orderByDesc('ID');

            if ($waktu = trim((string) $request->query('waktu', ''))) {
                $query->whereDate('VisitedAt', $waktu);
            }
            if ($no = trim((string) $request->query('no_pengunjung', ''))) {
                $query->where('NoPengunjung', $likeOp, "%{$no}%");
            }
            if ($ketua = trim((string) $request->query('nama', ''))) {
                $query->where('NamaKetua', $likeOp, "%{$ketua}%");
            }
            if ($instansi = trim((string) $request->query('asal_instansi', ''))) {
                $query->where('AsalInstansi', $likeOp, "%{$instansi}%");
            }
            if ($personel = trim((string) $request->query('jumlah_personel', ''))) {
                $query->where('CountPersonel', (int) $personel);
            }
            if ($lok = trim((string) $request->query('lokasi_ruang', ''))) {
                $query->where('Location', $likeOp, "%{$lok}%");
            }
            if ($perpus = trim((string) $request->query('lokasi_perpus', ''))) {
                $query->where('LocationLibraryName', $likeOp, "%{$perpus}%");
            }
            if ($tujuan = trim((string) $request->query('tujuan', ''))) {
                $query->where('Purpose', $likeOp, "%{$tujuan}%");
            }

            $paginator = $query->paginate($perPage);
            $paginator->getCollection()->transform(fn (GroupGuest $g) => [
                'id' => $g->ID,
                'visitor_type' => 'ROMBONGAN',
                'no_pengunjung' => $g->NoPengunjung,
                'nama_ketua' => $g->NamaKetua,
                'asal_instansi' => $g->AsalInstansi,
                'jumlah_personel' => $g->CountPersonel,
                'location' => $g->Location,
                'location_library' => $g->LocationLibraryName,
                'purpose' => $g->Purpose,
                'visited_at' => $g->VisitedAt?->format('d-m-Y H:i:s'),
            ]);

            return ApiResponse::paginated($paginator);
        }

        $query = MemberGuest::query()
            ->select([
                'ID',
                'MemberNo',
                'NoPengunjung',
                'VisitorName',
                'VisitorType',
                'JenisAnggota',
                'JenisKelamin',
                'Alamat',
                'Purpose',
                'Location',
                'LocationLibraryName',
                'VisitedAt',
            ])
            ->orderByDesc('VisitedAt')
            ->orderByDesc('ID');

        if ($tab === 'anggota') {
            $query->where('VisitorType', 'ANGGOTA');
        } elseif ($tab === 'nonanggota') {
            $query->where('VisitorType', '!=', 'ANGGOTA');
        }

        if ($waktu = trim((string) $request->query('waktu', ''))) {
            $query->whereDate('VisitedAt', $waktu);
        }
        if ($memberNo = trim((string) $request->query('member_no', ''))) {
            $query->where('MemberNo', $likeOp, "%{$memberNo}%");
        }
        if ($noPengunjung = trim((string) $request->query('no_pengunjung', ''))) {
            $query->where('NoPengunjung', $likeOp, "%{$noPengunjung}%");
        }
        if ($nama = trim((string) $request->query('nama', ''))) {
            $query->where('VisitorName', $likeOp, "%{$nama}%");
        }
        if ($jenisAnggota = trim((string) $request->query('jenis_anggota', ''))) {
            $query->where('JenisAnggota', $likeOp, "%{$jenisAnggota}%");
        }
        if ($jk = trim((string) $request->query('jenis_kelamin', ''))) {
            $query->where('JenisKelamin', $likeOp, "%{$jk}%");
        }
        if ($alamat = trim((string) $request->query('alamat', ''))) {
            $query->where('Alamat', $likeOp, "%{$alamat}%");
        }
        if ($lok = trim((string) $request->query('lokasi_ruang', ''))) {
            $query->where('Location', $likeOp, "%{$lok}%");
        }
        if ($perpus = trim((string) $request->query('lokasi_perpus', ''))) {
            $query->where('LocationLibraryName', $likeOp, "%{$perpus}%");
        }
        if ($tujuan = trim((string) $request->query('tujuan', ''))) {
            $query->where('Purpose', $likeOp, "%{$tujuan}%");
        }

        $paginator = $query->paginate($perPage);
        $paginator->getCollection()->transform(fn (MemberGuest $g) => [
            'id' => $g->ID,
            'member_no' => $g->MemberNo,
            'no_pengunjung' => $g->NoPengunjung ?? '-',
            'visitor_name' => $g->VisitorName,
            'visitor_type' => $g->VisitorType,
            'jenis_anggota' => $g->JenisAnggota ?? 'Umum',
            'jenis_kelamin' => $g->JenisKelamin ?? '-',
            'alamat' => $g->Alamat ?? '-',
            'purpose' => $g->Purpose,
            'location' => $g->Location,
            'location_library' => $g->LocationLibraryName ?? 'Perpustakaan Pusat Penelitian Kelapa Sawit',
            'visited_at' => $g->VisitedAt?->format('d-m-Y H:i:s'),
        ]);

        return ApiResponse::paginated($paginator);
    }

    public function storeGuest(Request $request): JsonResponse
    {
        $type = (string) $request->input('type', '');
        if ($type === 'rombongan') {
            $data = $request->validate([
                'nama_ketua' => ['required', 'string', 'max:150'],
                'asal_instansi' => ['required', 'string', 'max:200'],
                'count_personel' => ['required', 'integer', 'min:1', 'max:5000'],
                'purpose' => ['nullable', 'string', 'max:255'],
                'location' => ['nullable', 'string', 'max:150'],
                'location_library' => ['nullable', 'string', 'max:150'],
                'telepon_ketua' => ['nullable', 'string', 'max:60'],
                'alamat_instansi' => ['nullable', 'string', 'max:255'],
            ]);

            $group = GroupGuest::create([
                'NoPengunjung' => 'GRP-' . now()->format('YmdHis'),
                'NamaKetua' => $data['nama_ketua'],
                'AsalInstansi' => $data['asal_instansi'],
                'CountPersonel' => (int) $data['count_personel'],
                'Purpose' => ($data['purpose'] ?? '') ?: 'Kunjungan Rombongan',
                'Location' => ($data['location'] ?? '') ?: 'Ruang Layanan Utama',
                'LocationLibraryName' => ($data['location_library'] ?? '') ?: 'Perpustakaan Pusat Penelitian Kelapa Sawit',
                'TeleponKetua' => $data['telepon_ketua'] ?? null,
                'AlamatInstansi' => $data['alamat_instansi'] ?? null,
                'VisitedAt' => now(),
            ]);

            return ApiResponse::success(['id' => $group->ID, 'visitor_name' => $group->NamaKetua], 'Kunjungan rombongan berhasil dicatat', 201);
        }

        $data = $request->validate([
            'member_no' => ['nullable', 'string', 'max:50'],
            'visitor_name' => ['required_without:member_no', 'nullable', 'string', 'max:150'],
            'jenis_kelamin' => ['nullable', 'string', 'max:32'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'purpose' => ['nullable', 'string', 'max:150'],
            'location' => ['nullable', 'string', 'max:120'],
            'location_library' => ['nullable', 'string', 'max:150'],
        ]);

        $memberNo = trim((string) ($data['member_no'] ?? ''));
        if ($type === 'anggota' && $memberNo === '') {
            return ApiResponse::error('MEMBER_REQUIRED', 'Nomor anggota wajib diisi.', 422);
        }

        $member = $memberNo !== ''
            ? Member::where('MemberNo', $memberNo)->first()
            : null;

        if ($memberNo !== '' && ! $member) {
            return ApiResponse::error('MEMBER_NOT_FOUND', "Nomor anggota '{$memberNo}' tidak terdaftar di sistem.", 422);
        }

        $guest = MemberGuest::create([
            'MemberNo' => $member?->MemberNo ?? ($data['member_no'] ?? null),
            'NoPengunjung' => $member ? null : ('VIS-' . now()->format('YmdHis')),
            'VisitorName' => $member?->Fullname ?? (($data['visitor_name'] ?? '') ?: 'Pengunjung'),
            'VisitorType' => $member ? 'ANGGOTA' : 'UMUM',
            'JenisAnggota' => $member?->jenis_anggota_label ?? null,
            'JenisKelamin' => $member?->Gender ?? ($data['jenis_kelamin'] ?? null),
            'Alamat' => $member?->Address ?? ($data['alamat'] ?? null),
            'Purpose' => ($data['purpose'] ?? '') ?: 'Membaca / Riset',
            'Location' => ($data['location'] ?? '') ?: 'Ruang Layanan Utama',
            'LocationLibraryName' => ($data['location_library'] ?? '') ?: 'Perpustakaan Pusat Penelitian Kelapa Sawit',
            'VisitedAt' => now(),
        ]);

        return ApiResponse::success(['id' => $guest->ID, 'visitor_name' => $guest->VisitorName], 'Kunjungan berhasil dicatat', 201);
    }

    public function destroyGuest(Request $request, int $id): JsonResponse
    {
        $tab = (string) $request->query('tab', '');
        if ($tab === 'rombongan') {
            $deleted = GroupGuest::where('ID', $id)->delete();
            if (! $deleted) {
                return ApiResponse::error('NOT_FOUND', 'Data rombongan tidak ditemukan.', 404);
            }

            return ApiResponse::success(null, 'Data rombongan berhasil dihapus');
        }

        $deleted = MemberGuest::where('ID', $id)->delete();
        if (! $deleted) {
            return ApiResponse::error('NOT_FOUND', 'Data kunjungan tidak ditemukan.', 404);
        }

        return ApiResponse::success(null, 'Data kunjungan berhasil dihapus');
    }

    public function listDonations(): JsonResponse
    {
        $items = MemberDonation::orderByDesc('ID')->limit(50)->get()->map(fn (MemberDonation $d) => [
            'id' => $d->ID,
            'member_no' => $d->MemberNo,
            'donor_name' => $d->DonorName,
            'item_title' => $d->ItemTitle,
            'quantity' => $d->Quantity,
            'notes' => $d->Notes,
            'donated_at' => $d->DonatedAt?->format('Y-m-d'),
        ]);

        return ApiResponse::success($items);
    }

    public function storeDonation(Request $request): JsonResponse
    {
        $data = $request->validate([
            'member_no' => ['nullable', 'string', 'max:50'],
            'donor_name' => ['required', 'string', 'max:150'],
            'item_title' => ['required', 'string', 'max:255'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $donation = MemberDonation::create([
            'MemberNo' => $data['member_no'] ?? null,
            'DonorName' => $data['donor_name'],
            'ItemTitle' => $data['item_title'],
            'Quantity' => (int) ($data['quantity'] ?? 1),
            'Notes' => $data['notes'] ?? null,
            'DonatedAt' => now(),
        ]);

        AuditLogger::record($request, 'CREATE_DONATION', 'members', $donation->ID, ['title' => $donation->ItemTitle]);

        return ApiResponse::success(['id' => $donation->ID], 'Sumbangan koleksi berhasil dicatat', 201);
    }

    // --- CSV IMPORT MEMBERS ---
    public function importMembersCsv(Request $request): JsonResponse
    {
        $data = $request->validate([
            'csv_text' => ['required', 'string'],
        ]);

        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $data['csv_text']))));
        $imported = 0;
        $skipped = 0;
        $today = Carbon::today();

        foreach ($lines as $idx => $line) {
            $cols = str_getcsv($line);
            if ($idx === 0 && str_contains(strtolower($cols[0] ?? ''), 'fullname')) {
                continue;
            }
            $fullname = trim($cols[0] ?? '');
            $identityNo = trim($cols[1] ?? '');
            if ($fullname === '' || $identityNo === '' || Member::where('IdentityNo', $identityNo)->exists()) {
                $skipped++;
                continue;
            }

            $memberNo = 'MBR'.$today->format('Ym').str_pad((string) (Member::count() + 1), 4, '0', STR_PAD_LEFT);
            Member::create([
                'MemberNo' => $memberNo,
                'Fullname' => $fullname,
                'IdentityNo' => $identityNo,
                'Email' => trim($cols[2] ?? '') ?: null,
                'Phone' => trim($cols[3] ?? '') ?: null,
                'StatusAnggota_id' => Member::STATUS_ACTIVE,
                'RegisterDate' => $today->format('Y-m-d'),
                'EndDate' => $today->copy()->addYear()->format('Y-m-d'),
                'MaxLoanQuota' => 5,
            ]);
            $imported++;
        }

        AuditLogger::record($request, 'IMPORT_MEMBERS_CSV', 'members', null, ['imported' => $imported, 'skipped' => $skipped]);

        return ApiResponse::success(['imported' => $imported, 'skipped' => $skipped], "{$imported} anggota berhasil diimpor ({$skipped} dilewati)");
    }

    // --- CARDEX & JILID ---
    public function cardexTree(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 5), 100);
        $search = trim((string) $request->query('search', ''));

        $query = Catalog::query()
            ->select(['ID', 'BIBID', 'Title', 'Author', 'PublishLocation', 'Publisher', 'PublishYear', 'ISSN', 'Worksheet_id'])
            ->where('Worksheet_id', 2)
            ->with(['collections' => function ($q) {
                $q->select([
                    'ID',
                    'Catalog_id',
                    'NomorBarcode',
                    'NoInduk',
                    'SourceName',
                    'MediaName',
                    'CategoryName',
                    'Price',
                    'Currency',
                    'TanggalPengadaan',
                    'SerialEdition',
                    'SerialPublishDate',
                ])
                    ->whereNull('QuarantinedAt')
                    ->orderByDesc('SerialPublishDate')
                    ->orderBy('ID');
            }]);

        if ($search !== '') {
            $likeOp = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $escaped = addcslashes($search, '\\%_');
            $query->where(function ($q) use ($escaped, $likeOp) {
                $q->where('BIBID', $likeOp, "%{$escaped}%")
                    ->orWhere('Title', $likeOp, "%{$escaped}%")
                    ->orWhere('Author', $likeOp, "%{$escaped}%")
                    ->orWhere('PublishLocation', $likeOp, "%{$escaped}%")
                    ->orWhere('Publisher', $likeOp, "%{$escaped}%")
                    ->orWhere('PublishYear', $likeOp, "%{$escaped}%")
                    ->orWhere('ISSN', $likeOp, "%{$escaped}%")
                    ->orWhere('CallNumber', $likeOp, "%{$escaped}%")
                    ->orWhereHas('collections', function ($cq) use ($escaped, $likeOp) {
                        $cq->where('NomorBarcode', $likeOp, "%{$escaped}%")
                            ->orWhere('SerialEdition', $likeOp, "%{$escaped}%");
                    });
            });
        }

        $paginator = $query->orderByDesc('ID')->paginate($perPage);
        $paginator->getCollection()->transform(function (Catalog $catalog) {
            $collections = $catalog->collections;

            $editions = $collections
                ->groupBy(fn (Collection $c) => trim((string) ($c->SerialEdition ?? '')) ?: '(Tanpa Edisi)')
                ->map(function ($group, $editionName) {
                    /** @var Collection $first */
                    $first = $group->first();

                    return [
                        'serial_edition' => (string) $editionName,
                        'serial_publish_date' => $first->SerialPublishDate?->format('Y-m-d'),
                        'eksemplar' => $group->count(),
                        'copies' => $group->map(fn (Collection $c) => [
                            'id' => $c->ID,
                            'barcode' => $c->NomorBarcode,
                            'no_induk' => $c->NoInduk,
                            'source_name' => $c->SourceName,
                            'media_name' => $c->MediaName,
                            'category_name' => $c->CategoryName,
                            'currency' => $c->Currency ?: 'IDR',
                            'price' => $c->Price,
                            'tanggal_pengadaan' => $c->TanggalPengadaan?->format('Y-m-d'),
                        ])->values()->all(),
                    ];
                })
                ->values()
                ->all();

            return [
                'id' => $catalog->ID,
                'bibid' => $catalog->BIBID,
                'title' => $catalog->Title,
                'author' => $catalog->Author,
                'publish_location' => $catalog->PublishLocation,
                'publisher' => $catalog->Publisher,
                'publish_year' => $catalog->PublishYear,
                'issn' => $catalog->ISSN,
                'editions_count' => count($editions),
                'copies_count' => $collections->count(),
                'editions' => $editions,
            ];
        });

        return ApiResponse::paginated($paginator);
    }

    public function listCardex(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $bound = (string) $request->query('bound', '');

        $query = SerialCardex::query()->orderByDesc('ID');
        if ($bound === '1' || strtolower($bound) === 'true') {
            $query->where('IsBound', true);
        } elseif ($bound === '0' || strtolower($bound) === 'false') {
            $query->where('IsBound', false);
        }

        if ($search !== '') {
            $likeOp = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $escaped = addcslashes($search, '\\%_');
            $query->where(function ($q) use ($escaped, $likeOp) {
                $q->where('SerialTitle', $likeOp, "%{$escaped}%")
                    ->orWhere('ISSN', $likeOp, "%{$escaped}%")
                    ->orWhere('BindingCode', $likeOp, "%{$escaped}%")
                    ->orWhere('Volume', $likeOp, "%{$escaped}%")
                    ->orWhere('IssueNumber', $likeOp, "%{$escaped}%");
            });
        }

        $items = $query->limit(200)->get()->map(function (SerialCardex $c) {
            $bindingYear = null;
            if ($c->BindingCode && preg_match('/(\d{4})/', $c->BindingCode, $m)) {
                $bindingYear = $m[1];
            } elseif ($c->PublishDate) {
                $bindingYear = $c->PublishDate->format('Y');
            }

            return [
                'id' => $c->ID,
                'serial_title' => $c->SerialTitle,
                'issn' => $c->ISSN,
                'volume' => $c->Volume,
                'issue_number' => $c->IssueNumber,
                'publish_date' => $c->PublishDate?->format('Y-m-d'),
                'received_at' => $c->ReceivedAt?->format('Y-m-d'),
                'is_bound' => (bool) $c->IsBound,
                'binding_code' => $c->BindingCode,
                'binding_year' => $bindingYear,
                'binding_call_number' => $c->BindingCode ? "JLD {$c->BindingCode}" : null,
                'copies_count' => 1,
            ];
        });

        return ApiResponse::success($items);
    }

    public function storeCardex(Request $request): JsonResponse
    {
        $data = $request->validate([
            'serial_title' => ['required', 'string', 'max:255'],
            'issn' => ['nullable', 'string', 'max:64'],
            'volume' => ['nullable', 'string', 'max:32'],
            'issue_number' => ['nullable', 'string', 'max:32'],
            'publish_date' => ['nullable', 'date'],
        ]);

        $record = SerialCardex::create([
            'SerialTitle' => $data['serial_title'],
            'ISSN' => $data['issn'] ?? null,
            'Volume' => $data['volume'] ?? null,
            'IssueNumber' => $data['issue_number'] ?? null,
            'PublishDate' => $data['publish_date'] ?? now()->format('Y-m-d'),
            'ReceivedAt' => now(),
            'IsBound' => false,
        ]);

        return ApiResponse::success(['id' => $record->ID], 'Edisi terbitan berkala tercatat di kardeks', 201);
    }

    public function bindCardex(int $id): JsonResponse
    {
        $record = SerialCardex::find($id);
        if (! $record) {
            return ApiResponse::error('CARDEX_NOT_FOUND', 'Data kardeks tidak ditemukan.', 404);
        }

        $year = date('Y');
        $seq = SerialCardex::where('IsBound', true)->where('BindingCode', 'like', "%-{$year}")->count() + 1;
        $code = str_pad((string) $seq, 4, '0', STR_PAD_LEFT)."-{$year}";
        $record->update(['IsBound' => true, 'BindingCode' => $code]);

        return ApiResponse::success(['id' => $record->ID, 'binding_code' => $code], "Koleksi berhasil dijilid (ID Jilid: {$code})");
    }

    public function unbindCardex(int $id): JsonResponse
    {
        $record = SerialCardex::find($id);
        if (! $record) {
            return ApiResponse::error('CARDEX_NOT_FOUND', 'Data kardeks tidak ditemukan.', 404);
        }

        $oldCode = $record->BindingCode;
        $record->update(['IsBound' => false, 'BindingCode' => null]);

        return ApiResponse::success(
            ['id' => $record->ID],
            $oldCode ? "Jilid {$oldCode} berhasil dilepas." : 'Status jilid berhasil dilepas.'
        );
    }

    public function destroyCardex(int $id): JsonResponse
    {
        $record = SerialCardex::find($id);
        if (! $record) {
            return ApiResponse::error('CARDEX_NOT_FOUND', 'Data kardeks tidak ditemukan.', 404);
        }

        $record->delete();

        return ApiResponse::success(null, 'Data kardeks / jilid berhasil dihapus.');
    }

    // --- CSV IMPORT COLLECTIONS ---
    public function importCollectionsCsv(Request $request): JsonResponse
    {
        $data = $request->validate(['csv_text' => ['required', 'string']]);
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $data['csv_text']))));
        $imported = 0;

        foreach ($lines as $idx => $line) {
            $cols = str_getcsv($line);
            if ($idx === 0 && str_contains(strtolower($cols[0] ?? ''), 'title')) {
                continue;
            }
            $title = trim($cols[0] ?? '');
            if ($title === '') {
                continue;
            }
            $author = trim($cols[1] ?? '') ?: null;
            $callNumber = trim($cols[2] ?? '') ?: 'DRAFT';

            $attrs = [
                'ControlNumber' => $this->catalogService->generateControlNumber(),
                'BIBID' => $this->catalogService->generateBibId(),
                'Title' => $title,
                'Author' => $author,
                'CallNumber' => $callNumber,
                'WorkflowStatus' => Catalog::STATUS_DRAFT,
                'IsOPAC' => false,
            ];
            $attrs['MarcTags'] = Catalog::buildDefaultMarcTags($attrs);
            $catalog = Catalog::create($attrs);

            $barcode = $this->catalogService->generateBarcode();
            Collection::create([
                'NomorBarcode' => $barcode,
                'NoInduk' => 'IND-'.date('Y').'-'.substr($barcode, 1),
                'Title' => $title,
                'Author' => $author,
                'CallNumber' => $callNumber,
                'Catalog_id' => $catalog->ID,
                'Status_id' => Collection::STATUS_AVAILABLE,
                'LoanDurationDays' => 7,
            ]);
            $imported++;
        }

        AuditLogger::record($request, 'IMPORT_COLLECTIONS_CSV', 'acquisitions', null, ['imported' => $imported]);

        return ApiResponse::success(['imported' => $imported], "{$imported} koleksi & barcode berhasil diimpor");
    }

    // --- EXCEL IMPORT COLLECTIONS (INLISLite v3 AACR Template Format) ---
    public function downloadCollectionImportTemplate(): BinaryFileResponse|JsonResponse
    {
        $path = storage_path('app/templates/sample_data_koleksi_AACR.xlsx');
        if (! file_exists($path)) {
            return ApiResponse::error('TEMPLATE_NOT_FOUND', 'File template Excel tidak ditemukan.', 404);
        }

        return response()->download($path, 'sample_data_koleksi_AACR.xlsx');
    }

    public function importCollectionsExcel(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
        ]);

        $spreadsheet = IOFactory::load($request->file('file')->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, false);

        if (count($rows) < 2) {
            return ApiResponse::error('EMPTY_EXCEL', 'File Excel kosong atau tidak memiliki baris data.', 422);
        }

        // Detect header row: Row 2 (index 1) for official sample_data_koleksi_AACR.xlsx, or Row 1 (index 0)
        $headerIndex = 0;
        foreach ([0, 1] as $candidateIdx) {
            if (! isset($rows[$candidateIdx])) {
                continue;
            }
            $joined = strtoupper(implode('|', array_map(fn ($v) => trim((string) $v), $rows[$candidateIdx])));
            if (str_contains($joined, 'JUDUL UTAMA') || str_contains($joined, 'JUDUL') || str_contains($joined, 'NO. BARCODE')) {
                $headerIndex = $candidateIdx;
                break;
            }
        }

        $headers = array_map(
            fn ($h) => strtoupper(preg_replace('/\s+/', ' ', trim((string) $h))),
            $rows[$headerIndex]
        );
        $dataRows = array_slice($rows, $headerIndex + 1);

        // Filter out completely empty trailing rows
        $dataRows = array_values(array_filter($dataRows, fn ($r) => implode('', array_map(fn ($v) => trim((string) $v), $r)) !== ''));

        if (count($dataRows) === 0) {
            return ApiResponse::error('NO_DATA_ROWS', 'Tidak ada baris data koleksi di dalam file Excel.', 422);
        }

        if (count($dataRows) > 200) {
            return ApiResponse::error('EXCEL_LIMIT_EXCEEDED', 'Jumlah data maksimal 200 baris per import sesuai aturan INLISLite.', 422);
        }

        $imported = 0;
        $skipped = 0;
        $errors = [];

        DB::transaction(function () use ($dataRows, $headers, &$imported, &$skipped, &$errors) {
            foreach ($dataRows as $offset => $rawRow) {
                $rowNum = $offset + 1;
                $assoc = [];
                foreach ($headers as $colIdx => $colName) {
                    if ($colName !== '') {
                        $assoc[$colName] = trim((string) ($rawRow[$colIdx] ?? ''));
                    }
                }

                $mainTitle = $assoc['JUDUL UTAMA'] ?? $assoc['JUDUL'] ?? $assoc['TITLE'] ?? '';
                $subTitle = $assoc['ANAK JUDUL'] ?? '';
                $title = trim($mainTitle.($subTitle !== '' ? ' : '.$subTitle : ''));

                if ($title === '') {
                    $skipped++;
                    $errors[] = "Baris {$rowNum}: Judul kosong.";
                    continue;
                }

                $author = ($assoc['TAJUK PENGARANG'] ?? '') ?: ($assoc['PERNYATAAN TANGGUNGJAWAB'] ?? '') ?: ($assoc['PENGARANG'] ?? '');
                $publisher = rtrim($assoc['PENERBIT'] ?? '', ' ,:');
                $publishLocation = rtrim($assoc['KOTA TERBIT'] ?? '', ' ,:');
                $publishYear = $assoc['TAHUN TERBIT'] ?? '';
                $isbn = $assoc['ISBN'] ?? '';
                $dewey = $assoc['NO UDC'] ?? $assoc['NO DDC'] ?? $assoc['NO DEWEY'] ?? '';
                $subject = $assoc['SUBJEK TOPIK'] ?? $assoc['SUBJEK'] ?? '';
                $callNumber = ($assoc['NOMOR PANGGIL KATALOG'] ?? '') ?: ($assoc['NOMOR PANGGIL EKSEMPLAR'] ?? '') ?: ($assoc['NOMOR PANGGIL'] ?? '');
                $noInduk = $assoc['NO. INDUK'] ?? $assoc['NO INDUK'] ?? '';
                $barcode = ($assoc['NO. BARCODE'] ?? '') ?: ($assoc['ITEM ID'] ?? '');

                if ($barcode !== '' && Collection::where('NomorBarcode', $barcode)->exists()) {
                    $skipped++;
                    $errors[] = "Baris {$rowNum}: Barcode '{$barcode}' sudah terdaftar.";
                    continue;
                }

                if ($barcode === '') {
                    $barcode = $this->catalogService->generateBarcode();
                }
                if ($noInduk === '') {
                    $noInduk = 'IND-'.date('Y').'-'.substr(preg_replace('/[^A-Za-z0-9]/', '', $barcode), 0, 12);
                }

                $catalog = Catalog::where('Title', $title)
                    ->when($author !== '', fn ($q) => $q->where('Author', $author))
                    ->when($publishYear !== '', fn ($q) => $q->where('PublishYear', $publishYear))
                    ->first();

                if (! $catalog) {
                    $attrs = [
                        'ControlNumber' => $this->catalogService->generateControlNumber(),
                        'BIBID' => $this->catalogService->generateBibId(),
                        'Title' => $title,
                        'Author' => $author ?: null,
                        'Publisher' => $publisher ?: null,
                        'PublishLocation' => $publishLocation ?: null,
                        'PublishYear' => $publishYear ?: null,
                        'ISBN' => $isbn ?: null,
                        'Subject' => $subject ?: null,
                        'DeweyNo' => $dewey ?: null,
                        'CallNumber' => $callNumber ?: null,
                        'WorkflowStatus' => $callNumber !== '' ? Catalog::STATUS_CATALOGING : Catalog::STATUS_DRAFT,
                        'IsOPAC' => false,
                    ];
                    $attrs['MarcTags'] = Catalog::buildDefaultMarcTags($attrs);
                    $catalog = Catalog::create($attrs);
                }

                $rawDate = $assoc['TGL PENGADAAN'] ?? '';
                $tanggalPengadaan = null;
                if ($rawDate !== '') {
                    try {
                        $tanggalPengadaan = Carbon::parse($rawDate)->format('Y-m-d');
                    } catch (\Throwable) {
                        $tanggalPengadaan = null;
                    }
                }

                Collection::create([
                    'NomorBarcode' => $barcode,
                    'NoInduk' => $noInduk,
                    'TanggalPengadaan' => $tanggalPengadaan ?? date('Y-m-d'),
                    'Title' => $catalog->Title,
                    'Author' => $catalog->Author,
                    'CallNumber' => $callNumber ?: ($catalog->CallNumber ?? 'DRAFT'),
                    'Catalog_id' => $catalog->ID,
                    'MediaName' => ($assoc['MEDIA'] ?? '') ?: 'Buku',
                    'SourceName' => ($assoc['JENIS SUMBER'] ?? '') ?: 'Pembelian',
                    'CategoryName' => ($assoc['KATEGORI'] ?? '') ?: 'Koleksi Umum',
                    'RuleName' => ($assoc['AKSES'] ?? '') ?: 'Dapat dipinjam',
                    'LocationLibraryName' => ($assoc['KODE LOKASI PERPUSTAKAAN'] ?? '') ?: 'Pusat',
                    'LocationName' => ($assoc['KODE LOKASI RUANG'] ?? '') ?: 'Ruang Layanan Utama',
                    'IsOPAC' => (bool) $catalog->IsOPAC,
                    'Status_id' => Collection::STATUS_AVAILABLE,
                    'LoanDurationDays' => 7,
                ]);

                $imported++;
            }
        });

        AuditLogger::record($request, 'IMPORT_COLLECTIONS_EXCEL', 'acquisitions', null, [
            'imported' => $imported,
            'skipped' => $skipped,
        ]);

        return ApiResponse::success([
            'imported' => $imported,
            'skipped' => $skipped,
            'errors' => $errors,
        ], "{$imported} eksemplar berhasil diimpor dari Excel ({$skipped} dilewati)");
    }

    // --- COPY CATALOG, ARTICLES & EXPORT MARC ---
    public function copyCatalog(Request $request, int $id): JsonResponse
    {
        $source = Catalog::find($id);
        if (! $source) {
            return ApiResponse::error('CATALOG_NOT_FOUND', 'Katalog sumber tidak ditemukan.', 404);
        }

        $copy = Catalog::create([
            'ControlNumber' => $this->catalogService->generateControlNumber(),
            'BIBID' => $this->catalogService->generateBibId(),
            'Title' => $source->Title.' (Salinan)',
            'Author' => $source->Author,
            'Publisher' => $source->Publisher,
            'PublishLocation' => $source->PublishLocation,
            'PublishYear' => $source->PublishYear,
            'ISBN' => $source->ISBN,
            'Subject' => $source->Subject,
            'DeweyNo' => $source->DeweyNo,
            'CallNumber' => $source->CallNumber,
            'WorkflowStatus' => Catalog::STATUS_CATALOGING,
            'IsOPAC' => false,
            'MarcTags' => $source->MarcTags,
        ]);

        AuditLogger::record($request, 'COPY_CATALOG', 'catalogs', $copy->ID, ['source_id' => $source->ID]);

        return ApiResponse::success(['id' => $copy->ID, 'bibid' => $copy->BIBID], 'Katalog berhasil disalin ke antrean katalogisasi', 201);
    }

    public function listArticles(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 5), 100);
        $search = trim((string) $request->query('search', ''));
        $likeOp = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';

        $query = CatalogArticle::query()
            ->with('catalog:ID,BIBID,Title')
            ->orderByDesc('ID');

        if ($search !== '') {
            $escaped = addcslashes($search, '\\%_');
            $query->where(function ($q) use ($escaped, $likeOp) {
                $q->where('Title', $likeOp, "%{$escaped}%")
                    ->orWhere('Author', $likeOp, "%{$escaped}%")
                    ->orWhere('Subject', $likeOp, "%{$escaped}%")
                    ->orWhere('Abstract', $likeOp, "%{$escaped}%")
                    ->orWhereHas('catalog', fn ($cq) => $cq->where('Title', $likeOp, "%{$escaped}%")->orWhere('BIBID', $likeOp, "%{$escaped}%"));
            });
        }

        $paginator = $query->paginate($perPage);
        $paginator->getCollection()->transform(fn (CatalogArticle $a) => [
            'id' => $a->ID,
            'catalog_id' => $a->Catalog_id,
            'catalog_title' => $a->catalog?->Title,
            'catalog_bibid' => $a->catalog?->BIBID,
            'title' => $a->Title,
            'author' => $a->Author,
            'subject' => $a->Subject,
            'pages' => $a->Pages,
            'publish_year' => $a->PublishYear,
            'abstract' => $a->Abstract,
        ]);

        return ApiResponse::paginated($paginator);
    }

    public function storeArticle(Request $request): JsonResponse
    {
        $data = $request->validate([
            'catalog_id' => ['nullable', 'integer', 'exists:catalogs,ID'],
            'title' => ['required', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:255'],
            'subject' => ['nullable', 'string', 'max:255'],
            'pages' => ['nullable', 'string', 'max:32'],
            'publish_year' => ['nullable', 'string', 'max:16'],
            'abstract' => ['nullable', 'string', 'max:5000'],
        ]);

        $article = CatalogArticle::create([
            'Catalog_id' => $data['catalog_id'] ?? null,
            'Title' => $data['title'],
            'Author' => $data['author'] ?? null,
            'Subject' => $data['subject'] ?? null,
            'Pages' => $data['pages'] ?? null,
            'PublishYear' => $data['publish_year'] ?? date('Y'),
            'Abstract' => $data['abstract'] ?? null,
            'CreateDate' => now(),
        ]);

        AuditLogger::record($request, 'catalog.article_create', 'catalog_articles', $article->ID, [
            'title' => $article->Title,
            'catalog_id' => $article->Catalog_id,
        ]);

        return ApiResponse::success(['id' => $article->ID], 'Artikel berhasil ditambahkan', 201);
    }

    public function updateArticle(Request $request, int $id): JsonResponse
    {
        $article = CatalogArticle::find($id);
        if (! $article) {
            return ApiResponse::error('ARTICLE_NOT_FOUND', 'Artikel tidak ditemukan.', 404);
        }

        $data = $request->validate([
            'catalog_id' => ['nullable', 'integer', 'exists:catalogs,ID'],
            'title' => ['required', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:255'],
            'subject' => ['nullable', 'string', 'max:255'],
            'pages' => ['nullable', 'string', 'max:32'],
            'publish_year' => ['nullable', 'string', 'max:16'],
            'abstract' => ['nullable', 'string', 'max:5000'],
        ]);

        $article->update([
            'Catalog_id' => $data['catalog_id'] ?? null,
            'Title' => $data['title'],
            'Author' => $data['author'] ?? null,
            'Subject' => $data['subject'] ?? null,
            'Pages' => $data['pages'] ?? null,
            'PublishYear' => $data['publish_year'] ?? $article->PublishYear,
            'Abstract' => $data['abstract'] ?? null,
        ]);

        AuditLogger::record($request, 'catalog.article_update', 'catalog_articles', $article->ID, [
            'title' => $article->Title,
            'catalog_id' => $article->Catalog_id,
        ]);

        return ApiResponse::success(['id' => $article->ID], 'Artikel berhasil diperbarui.');
    }

    public function destroyArticle(Request $request, int $id): JsonResponse
    {
        $article = CatalogArticle::find($id);
        if (! $article) {
            return ApiResponse::error('ARTICLE_NOT_FOUND', 'Artikel tidak ditemukan.', 404);
        }

        $title = $article->Title;
        $article->delete();

        AuditLogger::record($request, 'catalog.article_delete', 'catalog_articles', $id, [
            'title' => $title,
        ]);

        return ApiResponse::success(['id' => $id], "Artikel \"{$title}\" berhasil dihapus.");
    }

    public function exportMarc(): JsonResponse
    {
        $records = [];
        Catalog::query()
            ->select(['ID', 'BIBID', 'ControlNumber', 'Title', 'Author', 'Publisher', 'PublishLocation', 'PublishYear', 'ISBN', 'DeweyNo', 'Subject', 'MarcTags'])
            ->orderBy('ID')
            ->limit(5000)
            ->chunk(500, function ($chunk) use (&$records) {
                foreach ($chunk as $c) {
                    $records[] = [
                        'bibid' => $c->BIBID,
                        'control_number' => $c->ControlNumber,
                        'marc_tags' => $c->MarcTags ?? Catalog::buildDefaultMarcTags($c->toArray()),
                    ];
                }
            });

        return ApiResponse::success([
            'exported_at' => now()->toIso8601String(),
            'total_records' => count($records),
            'records' => $records,
        ]);
    }

    // --- LOCKER MASTER CRUD ---
    public function storeLocker(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:32', 'unique:master_loker,Code'],
            'name' => ['required', 'string', 'max:100'],
        ]);

        $locker = Locker::create([
            'Code' => strtoupper(trim($data['code'])),
            'Name' => trim($data['name']),
            'Status' => 'AVAILABLE',
        ]);

        return ApiResponse::success(['id' => $locker->ID, 'code' => $locker->Code], 'Master loker berhasil ditambahkan', 201);
    }

    public function updateLockerStatus(Request $request, int $id): JsonResponse
    {
        $locker = Locker::find($id);
        if (! $locker) {
            return ApiResponse::error('LOCKER_NOT_FOUND', 'Loker tidak ditemukan.', 404);
        }

        $data = $request->validate([
            'status' => ['required', 'string', 'in:AVAILABLE,MAINTENANCE'],
        ]);

        if ($locker->Status === 'OCCUPIED') {
            return ApiResponse::error('LOCKER_OCCUPIED', 'Kembalikan kunci loker terlebih dahulu sebelum mengubah status.', 422);
        }

        $locker->update(['Status' => $data['status']]);

        return ApiResponse::success(['id' => $locker->ID, 'status' => $locker->Status], 'Status loker diperbarui');
    }

    // --- SURVEY QUESTION BUILDER ---
    public function listSurveyQuestions(int $id): JsonResponse
    {
        $questions = SurveyQuestion::where('Survey_id', $id)->orderBy('SortOrder')->get()->map(fn (SurveyQuestion $q) => [
            'id' => $q->ID,
            'question_text' => $q->QuestionText,
            'question_type' => $q->QuestionType,
            'options' => $q->Options ?? [],
            'sort_order' => $q->SortOrder,
        ]);

        return ApiResponse::success($questions);
    }

    public function storeSurveyQuestion(Request $request, int $id): JsonResponse
    {
        $survey = Survey::find($id);
        if (! $survey) {
            return ApiResponse::error('SURVEY_NOT_FOUND', 'Survei tidak ditemukan.', 404);
        }

        $data = $request->validate([
            'question_text' => ['required', 'string', 'max:500'],
            'question_type' => ['required', 'string', 'in:RATING,CHOICE,TEXT'],
            'options' => ['nullable', 'array'],
        ]);

        $q = SurveyQuestion::create([
            'Survey_id' => $survey->ID,
            'QuestionText' => $data['question_text'],
            'QuestionType' => $data['question_type'],
            'Options' => $data['options'] ?? [],
            'SortOrder' => SurveyQuestion::where('Survey_id', $survey->ID)->count() + 1,
        ]);

        return ApiResponse::success(['id' => $q->ID], 'Pertanyaan survei berhasil ditambahkan', 201);
    }

    // --- EXPORT GUESTBOOK (XLSX / CSV) ---
    public function exportGuests(Request $request): BinaryFileResponse|Response
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        $query = MemberGuest::query()
            ->select(['ID', 'VisitedAt', 'MemberNo', 'VisitorName', 'VisitorType', 'Purpose', 'Location'])
            ->orderByDesc('ID');

        if ($format === 'csv') {
            $lines = ["Waktu,No Anggota,Nama Pengunjung,Jenis,Tujuan,Lokasi"];
            $query->chunk(500, function ($chunk) use (&$lines) {
                foreach ($chunk as $g) {
                    $lines[] = implode(',', [
                        '"'.($g->VisitedAt?->format('Y-m-d H:i') ?? '').'"',
                        '"'.str_replace('"', '""', (string) ($g->MemberNo ?? '')).'"',
                        '"'.str_replace('"', '""', (string) $g->VisitorName).'"',
                        '"'.str_replace('"', '""', (string) $g->VisitorType).'"',
                        '"'.str_replace('"', '""', (string) ($g->Purpose ?? '')).'"',
                        '"'.str_replace('"', '""', (string) ($g->Location ?? '')).'"',
                    ]);
                }
            });

            return response(implode("\n", $lines), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="buku-tamu-inlislite.csv"',
            ]);
        }

        $headers = ['Waktu', 'No Anggota', 'Nama Pengunjung', 'Jenis', 'Tujuan', 'Lokasi'];
        $data = [];
        $query->chunk(500, function ($chunk) use (&$data) {
            foreach ($chunk as $g) {
                $data[] = [
                    $g->VisitedAt?->format('Y-m-d H:i') ?? '-',
                    $g->MemberNo ?? '-',
                    $g->VisitorName,
                    $g->VisitorType,
                    $g->Purpose ?? '-',
                    $g->Location ?? '-',
                ];
            }
        });

        return $this->downloadSpreadsheet($headers, $data, 'buku-tamu-inlislite.xlsx', 'Buku Tamu');
    }

    // --- EXCEL TEMPLATE & IMPORT MEMBERS (Format ImportMemberForm INLISLite v3) ---
    public function downloadMemberImportTemplate(): BinaryFileResponse
    {
        $headers = [
            'NO ANGGOTA',
            'NAMA',
            'TEMPAT LAHIR',
            'TANGGAL LAHIR',
            'ALAMAT SESUAI KTP',
            'NO. HP',
            'JENIS IDENTITAS',
            'NO. IDENTITAS',
            'JENIS KELAMIN',
            'TANGGAL PENDAFTARAN',
            'TANGGAL AKHIR BERLAKU',
            'EMAIL',
        ];
        $sample = [[
            'MBR20269001',
            'Contoh Anggota Baru',
            'Jakarta',
            '1998-05-14',
            'Jl. Merdeka Selatan No. 11, Jakarta',
            '081234567890',
            'KTP',
            '3174011405980001',
            'Perempuan',
            date('Y-m-d'),
            date('Y-m-d', strtotime('+1 year')),
            'contoh.anggota@example.com',
        ]];

        return $this->downloadSpreadsheet($headers, $sample, 'sample_data_anggota_inlislite.xlsx', 'Import Anggota');
    }

    public function importMembersExcel(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
        ]);

        $spreadsheet = IOFactory::load($request->file('file')->getRealPath());
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
        if (count($rows) < 2) {
            return ApiResponse::error('EMPTY_EXCEL', 'File Excel anggota kosong atau tidak memiliki baris data.', 422);
        }

        $headers = array_map(
            fn ($h) => strtoupper(preg_replace('/\s+/', ' ', trim((string) $h))),
            $rows[0]
        );
        $dataRows = array_values(array_filter(
            array_slice($rows, 1),
            fn ($r) => implode('', array_map(fn ($v) => trim((string) $v), $r)) !== ''
        ));

        $imported = 0;
        $skipped = 0;
        $today = Carbon::today();

        DB::transaction(function () use ($dataRows, $headers, &$imported, &$skipped, $today) {
            foreach ($dataRows as $rawRow) {
                $assoc = [];
                foreach ($headers as $idx => $col) {
                    if ($col !== '') {
                        $assoc[$col] = trim((string) ($rawRow[$idx] ?? ''));
                    }
                }

                $fullname = $assoc['NAMA'] ?? $assoc['FULLNAME'] ?? '';
                $identityNo = $assoc['NO. IDENTITAS'] ?? $assoc['NO IDENTITAS'] ?? $assoc['IDENTITY_NO'] ?? '';
                $memberNo = $assoc['NO ANGGOTA'] ?? $assoc['MEMBER_NO'] ?? '';

                if ($fullname === '' || ($identityNo === '' && $memberNo === '')) {
                    $skipped++;
                    continue;
                }

                if ($identityNo !== '' && Member::where('IdentityNo', $identityNo)->exists()) {
                    $skipped++;
                    continue;
                }

                if ($memberNo === '') {
                    $memberNo = 'MBR'.$today->format('Ym').str_pad((string) (Member::count() + 1), 4, '0', STR_PAD_LEFT);
                } elseif (Member::where('MemberNo', $memberNo)->exists()) {
                    $skipped++;
                    continue;
                }

                $regDate = $this->parseDateOrDefault($assoc['TANGGAL PENDAFTARAN'] ?? '', $today->format('Y-m-d'));
                $endDate = $this->parseDateOrDefault($assoc['TANGGAL AKHIR BERLAKU'] ?? '', $today->copy()->addYear()->format('Y-m-d'));

                Member::create([
                    'MemberNo' => $memberNo,
                    'Fullname' => $fullname,
                    'IdentityNo' => $identityNo ?: $memberNo,
                    'Email' => ($assoc['EMAIL'] ?? '') ?: null,
                    'Phone' => ($assoc['NO. HP'] ?? $assoc['NO. TELP RUMAH'] ?? '') ?: null,
                    'Address' => ($assoc['ALAMAT SESUAI KTP'] ?? $assoc['ALAMAT'] ?? '') ?: null,
                    'StatusAnggota_id' => Member::STATUS_ACTIVE,
                    'RegisterDate' => $regDate,
                    'EndDate' => $endDate,
                    'MaxLoanQuota' => 5,
                ]);
                $imported++;
            }
        });

        AuditLogger::record($request, 'IMPORT_MEMBERS_EXCEL', 'members', null, [
            'imported' => $imported,
            'skipped' => $skipped,
        ]);

        return ApiResponse::success(
            ['imported' => $imported, 'skipped' => $skipped],
            "{$imported} anggota berhasil diimpor dari Excel ({$skipped} dilewati)."
        );
    }

    public function exportMembers(): BinaryFileResponse
    {
        $headers = ['No Anggota', 'Nama Lengkap', 'No Identitas', 'Email', 'No HP', 'Alamat', 'Tgl Daftar', 'Masa Berlaku', 'Status'];
        $data = [];
        Member::query()
            ->select(['ID', 'MemberNo', 'Fullname', 'IdentityNo', 'Email', 'Phone', 'Address', 'RegisterDate', 'EndDate', 'StatusAnggota_id'])
            ->orderByDesc('ID')
            ->chunk(500, function ($chunk) use (&$data) {
                foreach ($chunk as $m) {
                    $data[] = [
                        $m->MemberNo,
                        $m->Fullname,
                        $m->IdentityNo ?? '-',
                        $m->Email ?? '-',
                        $m->Phone ?? '-',
                        $m->Address ?? '-',
                        $m->RegisterDate?->format('Y-m-d') ?? '-',
                        $m->EndDate?->format('Y-m-d') ?? '-',
                        $m->StatusAnggota_id === Member::STATUS_ACTIVE ? 'Aktif' : 'Non-Aktif/Suspend',
                    ];
                }
            });

        return $this->downloadSpreadsheet($headers, $data, 'daftar-anggota-inlislite.xlsx', 'Anggota');
    }

    public function exportCatalogTagsExcel(Request $request): BinaryFileResponse
    {
        $idsParam = trim((string) $request->query('ids', ''));
        $query = Catalog::query()
            ->select(['ID', 'BIBID', 'ControlNumber', 'ISBN', 'DeweyNo', 'Author', 'Title', 'Publisher', 'PublishYear', 'Subject', 'CallNumber'])
            ->orderByDesc('ID');
        if ($idsParam !== '') {
            $ids = array_values(array_unique(array_map(
                'intval',
                array_filter(explode(',', $idsParam), fn ($v) => ctype_digit(trim($v)) && (int) $v > 0)
            )));
            if (count($ids) > 0) {
                $query->whereIn('ID', array_slice($ids, 0, 200));
            }
        }

        $headers = ['ID', 'BIBID', 'Control Number', '020 (ISBN)', '082 (UDC)', '100 (Pengarang)', '245 (Judul)', '260 (Penerbit)', 'Tahun Terbit', '650 (Subjek)', 'No. Panggil'];
        $data = [];
        $query->chunk(500, function ($chunk) use (&$data) {
            foreach ($chunk as $c) {
                $data[] = [
                    $c->ID,
                    $this->sanitizeSpreadsheetCell($c->BIBID),
                    $this->sanitizeSpreadsheetCell($c->ControlNumber),
                    $this->sanitizeSpreadsheetCell($c->ISBN ?? '-'),
                    $this->sanitizeSpreadsheetCell($c->DeweyNo ?? '-'),
                    $this->sanitizeSpreadsheetCell($c->Author ?? '-'),
                    $this->sanitizeSpreadsheetCell($c->Title),
                    $this->sanitizeSpreadsheetCell($c->Publisher ?? '-'),
                    $this->sanitizeSpreadsheetCell($c->PublishYear ?? '-'),
                    $this->sanitizeSpreadsheetCell($c->Subject ?? '-'),
                    $this->sanitizeSpreadsheetCell($c->CallNumber ?? '-'),
                ];
            }
        });

        return $this->downloadSpreadsheet($headers, $data, 'ExportDataTagKatalog.xlsx', 'Data Tag Katalog');
    }

    public function exportCollections(): BinaryFileResponse
    {
        $headers = [
            'No Barcode',
            'Tanggal Pengadaan',
            'Nomor Induk',
            'Judul',
            'Pengarang',
            'Call Number',
            'Bentuk Fisik',
            'Jenis Sumber',
            'Kategori',
            'Akses',
            'Ketersediaan',
            'Lokasi Perpustakaan',
            'Lokasi Ruang',
            'OPAC',
        ];
        $data = [];
        Collection::query()
            ->select([
                'ID', 'NomorBarcode', 'TanggalPengadaan', 'NoInduk', 'Title', 'Author',
                'CallNumber', 'MediaName', 'SourceName', 'CategoryName', 'RuleName',
                'Status_id', 'LocationLibraryName', 'LocationName', 'IsOPAC',
            ])
            ->orderByDesc('ID')
            ->chunk(500, function ($chunk) use (&$data) {
                foreach ($chunk as $c) {
                    $data[] = [
                        $this->sanitizeSpreadsheetCell($c->NomorBarcode),
                        $this->sanitizeSpreadsheetCell($c->TanggalPengadaan?->format('Y-m-d') ?? '-'),
                        $this->sanitizeSpreadsheetCell($c->NoInduk ?? '-'),
                        $this->sanitizeSpreadsheetCell($c->Title),
                        $this->sanitizeSpreadsheetCell($c->Author ?? '-'),
                        $this->sanitizeSpreadsheetCell($c->CallNumber ?? '-'),
                        $this->sanitizeSpreadsheetCell($c->MediaName ?? 'Buku'),
                        $this->sanitizeSpreadsheetCell($c->SourceName ?? 'Pembelian'),
                        $this->sanitizeSpreadsheetCell($c->CategoryName ?? 'Koleksi Umum'),
                        $this->sanitizeSpreadsheetCell($c->RuleName ?? 'Dapat dipinjam'),
                        $this->sanitizeSpreadsheetCell($c->status_label),
                        $this->sanitizeSpreadsheetCell($c->LocationLibraryName ?? 'Pusat'),
                        $this->sanitizeSpreadsheetCell($c->LocationName ?? 'Ruang Layanan Utama'),
                        $c->IsOPAC ? 'Tampil' : 'Tidak',
                    ];
                }
            });

        return $this->downloadSpreadsheet($headers, $data, 'daftar-koleksi-inlislite.xlsx', 'Daftar Koleksi');
    }

    // --- IMPORT MARC TEXT/LINE (Format Tag MARC21 INLISLite) ---
    public function importMarc(Request $request): JsonResponse
    {
        $data = $request->validate([
            'marc_text' => ['required', 'string'],
        ]);

        $blocks = preg_split('/\R\s*\R/', trim($data['marc_text']));
        $imported = 0;

        DB::transaction(function () use ($blocks, &$imported) {
            foreach ($blocks as $block) {
                $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $block))));
                if (count($lines) === 0) {
                    continue;
                }

                $attrs = [
                    'Title' => '',
                    'Author' => null,
                    'ISBN' => null,
                    'DeweyNo' => null,
                    'Publisher' => null,
                    'PublishLocation' => null,
                    'PublishYear' => null,
                    'Subject' => null,
                ];
                $marcTags = [];

                foreach ($lines as $line) {
                    $clean = ltrim($line, '=');
                    if (preg_match('/^(\d{3})\s+(.{2})\s+(.*)$/', $clean, $m)) {
                        $tag = $m[1];
                        $ind1 = $m[2][0] ?? ' ';
                        $ind2 = $m[2][1] ?? ' ';
                        $val = trim($m[3]);
                    } elseif (preg_match('/^(\d{3})\s+(.*)$/', $clean, $m)) {
                        $tag = $m[1];
                        $ind1 = ' ';
                        $ind2 = ' ';
                        $val = trim($m[2]);
                    } else {
                        continue;
                    }

                    $marcTags[] = ['tag' => $tag, 'ind1' => $ind1, 'ind2' => $ind2, 'value' => $val];
                    $plainVal = trim(preg_replace('/\$[a-z0-9]\s*/i', '', $val));

                    if ($tag === '245') {
                        $attrs['Title'] = $plainVal;
                    } elseif ($tag === '100') {
                        $attrs['Author'] = $plainVal;
                    } elseif ($tag === '020') {
                        $attrs['ISBN'] = $plainVal;
                    } elseif ($tag === '082') {
                        $attrs['DeweyNo'] = $plainVal;
                    } elseif ($tag === '650') {
                        $attrs['Subject'] = $plainVal;
                    } elseif ($tag === '260') {
                        $attrs['Publisher'] = $plainVal;
                    }
                }

                if ($attrs['Title'] === '') {
                    continue;
                }

                Catalog::create(array_merge($attrs, [
                    'ControlNumber' => $this->catalogService->generateControlNumber(),
                    'BIBID' => $this->catalogService->generateBibId(),
                    'CallNumber' => $attrs['DeweyNo'] ? $attrs['DeweyNo'].' IMP' : null,
                    'WorkflowStatus' => Catalog::STATUS_CATALOGING,
                    'IsOPAC' => false,
                    'MarcTags' => $marcTags,
                ]));
                $imported++;
            }
        });

        AuditLogger::record($request, 'IMPORT_MARC', 'catalogs', null, ['imported' => $imported]);

        return ApiResponse::success(['imported' => $imported], "{$imported} rekod katalog MARC berhasil diimpor.");
    }

    private function sanitizeSpreadsheetCell(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$str;
        }

        return $str;
    }

    private function downloadSpreadsheet(array $headers, array $rows, string $filename, string $sheetTitle): BinaryFileResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(substr($sheetTitle, 0, 31));
        $sheet->fromArray($headers, null, 'A1');
        if (count($rows) > 0) {
            $sheet->fromArray($rows, null, 'A2');
        }

        $baseTmp = tempnam(sys_get_temp_dir(), 'inlis_xlsx_');
        $tmpPath = $baseTmp.'.xlsx';
        if ($baseTmp && file_exists($baseTmp)) {
            @unlink($baseTmp);
        }
        (new Xlsx($spreadsheet))->save($tmpPath);

        return response()->download($tmpPath, $filename)->deleteFileAfterSend(true);
    }

    private function parseDateOrDefault(string $raw, string $default): string
    {
        if ($raw === '') {
            return $default;
        }
        try {
            return Carbon::parse($raw)->format('Y-m-d');
        } catch (\Throwable) {
            return $default;
        }
    }
}
