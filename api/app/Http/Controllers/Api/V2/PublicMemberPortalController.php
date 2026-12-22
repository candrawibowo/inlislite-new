<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\CollectionBooking;
use App\Models\CollectionLoanItem;
use App\Models\Member;
use App\Models\MemberDonation;
use App\Models\MemberGuest;
use App\Models\Pelanggaran;
use App\Models\ReadOnLocation;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class PublicMemberPortalController extends Controller
{
    private const TOKEN_TTL_SECONDS = 86400; // 24 hours

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'member_no' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:120'],
        ]);

        $memberNo = trim($data['member_no']);
        $member = Member::where('MemberNo', $memberNo)
            ->first(['ID', 'MemberNo', 'Fullname', 'Email', 'Phone', 'Address', 'PhotoUrl', 'StatusAnggota_id', 'RegisterDate', 'EndDate', 'MaxLoanQuota', 'Password']);

        if (! $member) {
            return ApiResponse::error('INVALID_CREDENTIALS', 'Nomor Anggota atau Kata Sandi salah.', 401);
        }

        if (empty($member->Password)) {
            return ApiResponse::error(
                'PASSWORD_NOT_SET',
                'Akun anggota ini belum memiliki kata sandi. Silakan klik "Belum memiliki password" untuk aktivasi.',
                422
            );
        }

        if (! Hash::check($data['password'], $member->Password)) {
            return ApiResponse::error('INVALID_CREDENTIALS', 'Nomor Anggota atau Kata Sandi salah.', 401);
        }

        return ApiResponse::success([
            'token' => $this->issueToken($member),
            'member' => $this->formatMemberProfile($member),
        ], 'Berhasil masuk ke Keanggotaan Online.');
    }

    /**
     * Alur "Belum memiliki password" untuk anggota terdaftar.
     */
    public function activatePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'member_no' => ['required', 'string', 'max:50'],
            'identity_or_email' => ['required', 'string', 'max:150'],
            'new_password' => ['required', 'string', 'min:6', 'max:120'],
        ]);

        $memberNo = trim($data['member_no']);
        $verifier = mb_strtolower(trim($data['identity_or_email']));

        $member = Member::where('MemberNo', $memberNo)->first();
        if (! $member) {
            return ApiResponse::error('MEMBER_NOT_FOUND', "Nomor anggota '{$memberNo}' tidak terdaftar.", 404);
        }

        if (! empty($member->Password)) {
            return ApiResponse::error(
                'PASSWORD_ALREADY_SET',
                'Akun ini sudah memiliki kata sandi. Silakan login atau hubungi petugas perpustakaan untuk reset password.',
                422
            );
        }

        $matchesIdentity = $member->IdentityNo && mb_strtolower(trim($member->IdentityNo)) === $verifier;
        $matchesEmail = $member->Email && mb_strtolower(trim($member->Email)) === $verifier;

        if (! $matchesIdentity && ! $matchesEmail) {
            return ApiResponse::error(
                'VERIFICATION_FAILED',
                'No. Identitas atau Email tidak cocok dengan data keanggotaan.',
                422
            );
        }

        $member->Password = Hash::make($data['new_password']);
        $member->save();

        return ApiResponse::success([
            'token' => $this->issueToken($member),
            'member' => $this->formatMemberProfile($member),
        ], 'Kata sandi berhasil diaktifkan. Selamat datang!');
    }

    /**
     * Alur "Lupa password / No. Anggota ?" — lookup aman (hanya mengembalikan petunjuk nomor anggota).
     */
    public function forgotLookup(Request $request): JsonResponse
    {
        $data = $request->validate([
            'identity_or_email' => ['required', 'string', 'max:150'],
        ]);

        $verifier = trim($data['identity_or_email']);
        $member = Member::query()
            ->where('IdentityNo', $verifier)
            ->orWhereRaw('LOWER("Email") = ?', [mb_strtolower($verifier)])
            ->first(['ID', 'MemberNo', 'Fullname']);

        if (! $member) {
            return ApiResponse::error(
                'MEMBER_NOT_FOUND',
                'Data anggota dengan Email atau No. Identitas tersebut tidak ditemukan.',
                404
            );
        }

        $no = (string) $member->MemberNo;
        $masked = strlen($no) > 6
            ? substr($no, 0, 4) . str_repeat('*', strlen($no) - 6) . substr($no, -2)
            : $no;

        return ApiResponse::success([
            'member_no_hint' => $masked,
        ], 'Akun ditemukan. Silakan hubungi petugas perpustakaan untuk reset kata sandi jika lupa.');
    }

    public function changePassword(Request $request): JsonResponse
    {
        $member = $this->resolveMember($request);
        if (! $member) {
            return ApiResponse::error('UNAUTHENTICATED', 'Sesi anggota tidak valid atau sudah berakhir.', 401);
        }

        $data = $request->validate([
            'current_password' => ['required', 'string', 'max:120'],
            'new_password' => ['required', 'string', 'min:6', 'max:120'],
        ]);

        if (! $member->Password || ! Hash::check($data['current_password'], $member->Password)) {
            return ApiResponse::error('INVALID_PASSWORD', 'Kata sandi saat ini tidak sesuai.', 422);
        }

        $member->Password = Hash::make($data['new_password']);
        $member->save();

        return ApiResponse::success(null, 'Kata sandi berhasil diubah.');
    }

    public function dashboard(Request $request): JsonResponse
    {
        $member = $this->resolveMember($request);
        if (! $member) {
            return ApiResponse::error('UNAUTHENTICATED', 'Sesi anggota tidak valid atau sudah berakhir.', 401);
        }

        $activeLoans = CollectionLoanItem::where('member_id', $member->ID)
            ->whereNull('ActualReturn')
            ->count();
        $returnedLoans = CollectionLoanItem::where('member_id', $member->ID)
            ->whereNotNull('ActualReturn')
            ->count();
        $readOnLocation = ReadOnLocation::where('Member_id', $member->ID)->count();
        $violations = Pelanggaran::where('Member_id', $member->ID)->count();
        $bookingsActive = CollectionBooking::where('Member_id', $member->ID)
            ->whereIn('Status', ['PENDING', 'ACTIVE', 'BOOKED'])
            ->count();
        $visits = MemberGuest::where('MemberNo', $member->MemberNo)->count();

        // Statistik 6 bulan terakhir (2 query GROUP BY teroptimasi dengan range index)
        $rangeStart = now()->subMonths(5)->startOfMonth();
        $rangeEnd = now()->endOfMonth();
        $isPgsql = DB::getDriverName() === 'pgsql';
        $ymLoanExpr = $isPgsql ? "to_char(\"LoanDate\", 'YYYY-MM')" : "strftime('%Y-%m', LoanDate)";
        $ymVisitExpr = $isPgsql ? "to_char(\"VisitedAt\", 'YYYY-MM')" : "strftime('%Y-%m', VisitedAt)";

        $loanCounts = DB::table('collectionloanitems')
            ->where('member_id', $member->ID)
            ->whereBetween('LoanDate', [$rangeStart, $rangeEnd])
            ->selectRaw("{$ymLoanExpr} as ym, COUNT(*) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $visitCounts = DB::table('member_guests')
            ->where('MemberNo', $member->MemberNo)
            ->whereBetween('VisitedAt', [$rangeStart, $rangeEnd])
            ->selectRaw("{$ymVisitExpr} as ym, COUNT(*) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $dt = now()->subMonths($i);
            $ym = $dt->format('Y-m');
            $months[] = [
                'month' => $dt->translatedFormat('M Y'),
                'ym' => $ym,
                'loans' => (int) ($loanCounts[$ym] ?? 0),
                'visits' => (int) ($visitCounts[$ym] ?? 0),
            ];
        }

        return ApiResponse::success([
            'member' => $this->formatMemberProfile($member),
            'counts' => [
                'active_loans' => $activeLoans,
                'returned_loans' => $returnedLoans,
                'read_on_location' => $readOnLocation,
                'violations' => $violations,
                'bookings_active' => $bookingsActive,
                'visits' => $visits,
            ],
            'monthly_stats' => $months,
        ]);
    }

    public function loans(Request $request): JsonResponse
    {
        $member = $this->resolveMember($request);
        if (! $member) {
            return ApiResponse::error('UNAUTHENTICATED', 'Sesi anggota tidak valid.', 401);
        }

        $mode = (string) $request->query('mode', 'active'); // active | returned
        $perPage = min(max((int) $request->query('per_page', 10), 1), 50);

        $query = CollectionLoanItem::query()
            ->join('collections', 'collections.ID', '=', 'collectionloanitems.Collection_id')
            ->where('collectionloanitems.member_id', $member->ID)
            ->orderByDesc('collectionloanitems.ID');

        if ($mode === 'returned') {
            $query->whereNotNull('collectionloanitems.ActualReturn');
        } else {
            $query->whereNull('collectionloanitems.ActualReturn');
        }

        $paginator = $query->paginate($perPage, [
            'collectionloanitems.ID as id',
            'collectionloanitems.CollectionLoan_id as loan_no',
            'collections.NomorBarcode as barcode',
            'collections.Title as title',
            'collections.Author as author',
            'collections.CallNumber as call_number',
            'collectionloanitems.LoanDate as loan_date',
            'collectionloanitems.DueDate as due_date',
            'collectionloanitems.ActualReturn as actual_return',
            'collectionloanitems.LateDays as late_days',
            'collectionloanitems.LoanStatus as loan_status',
        ]);

        return ApiResponse::paginated($paginator);
    }

    public function renewLoan(Request $request, int $itemId): JsonResponse
    {
        $member = $this->resolveMember($request);
        if (! $member) {
            return ApiResponse::error('UNAUTHENTICATED', 'Sesi anggota tidak valid.', 401);
        }

        $item = CollectionLoanItem::where('ID', $itemId)
            ->where('member_id', $member->ID)
            ->first();

        if (! $item) {
            return ApiResponse::error('NOT_FOUND', 'Data peminjaman tidak ditemukan.', 404);
        }

        if ($item->ActualReturn !== null) {
            return ApiResponse::error('ALREADY_RETURNED', 'Koleksi sudah dikembalikan dan tidak dapat diperpanjang.', 422);
        }

        $dueDate = $item->DueDate ? Carbon::parse($item->DueDate) : now();
        if ($dueDate->lt(now()->startOfDay())) {
            return ApiResponse::error('OVERDUE', 'Koleksi yang sudah melewati jatuh tempo hanya dapat diperpanjang oleh petugas.', 422);
        }

        DB::transaction(function () use ($item, $dueDate) {
            $item->DueDate = $dueDate->copy()->addDays(7);
            $item->LoanStatus = 'Loan';
            $item->save();
            \App\Models\CollectionLoan::where('ID', $item->CollectionLoan_id)->increment('ExtendCount');
        });

        return ApiResponse::success([
            'id' => $item->ID,
            'due_date' => Carbon::parse($item->DueDate)->format('Y-m-d'),
        ], 'Masa pinjam koleksi berhasil diperpanjang 7 hari.');
    }

    public function violations(Request $request): JsonResponse
    {
        $member = $this->resolveMember($request);
        if (! $member) {
            return ApiResponse::error('UNAUTHENTICATED', 'Sesi anggota tidak valid.', 401);
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 50);
        $paginator = Pelanggaran::query()
            ->leftJoin('collections', 'collections.ID', '=', 'pelanggaran.Collection_id')
            ->where('pelanggaran.Member_id', $member->ID)
            ->orderByDesc('pelanggaran.ID')
            ->paginate($perPage, [
                'pelanggaran.ID as id',
                'pelanggaran.CollectionLoan_id as loan_no',
                'collections.NomorBarcode as barcode',
                'collections.Title as title',
                'pelanggaran.JumlahDenda as fine_amount',
                'pelanggaran.JumlahSuspend as suspend_days',
                'pelanggaran.Paid as paid',
                'pelanggaran.Notes as notes',
                'pelanggaran.CreateDate as created_at',
            ]);

        return ApiResponse::paginated($paginator);
    }

    public function bookings(Request $request): JsonResponse
    {
        $member = $this->resolveMember($request);
        if (! $member) {
            return ApiResponse::error('UNAUTHENTICATED', 'Sesi anggota tidak valid.', 401);
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 50);
        $paginator = CollectionBooking::query()
            ->join('collections', 'collections.ID', '=', 'collection_bookings.Collection_id')
            ->where('collection_bookings.Member_id', $member->ID)
            ->orderByDesc('collection_bookings.ID')
            ->paginate($perPage, [
                'collection_bookings.ID as id',
                'collections.NomorBarcode as barcode',
                'collections.Title as title',
                'collections.Author as author',
                'collection_bookings.BookedAt as booked_at',
                'collection_bookings.ExpiresAt as expires_at',
                'collection_bookings.Status as status',
            ]);

        return ApiResponse::paginated($paginator);
    }

    public function readOnLocation(Request $request): JsonResponse
    {
        $member = $this->resolveMember($request);
        if (! $member) {
            return ApiResponse::error('UNAUTHENTICATED', 'Sesi anggota tidak valid.', 401);
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 50);
        $paginator = ReadOnLocation::query()
            ->join('collections', 'collections.ID', '=', 'bacaditempat.Collection_id')
            ->where('bacaditempat.Member_id', $member->ID)
            ->orderByDesc('bacaditempat.ID')
            ->paginate($perPage, [
                'bacaditempat.ID as id',
                'collections.NomorBarcode as barcode',
                'collections.Title as title',
                'bacaditempat.LocationName as location',
                'bacaditempat.LocationLibraryName as location_library',
                'bacaditempat.ReadAt as read_at',
            ]);

        return ApiResponse::paginated($paginator);
    }

    public function visits(Request $request): JsonResponse
    {
        $member = $this->resolveMember($request);
        if (! $member) {
            return ApiResponse::error('UNAUTHENTICATED', 'Sesi anggota tidak valid.', 401);
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 50);
        $paginator = MemberGuest::query()
            ->where('MemberNo', $member->MemberNo)
            ->orderByDesc('ID')
            ->paginate($perPage, [
                'ID as id',
                'Location as location',
                'LocationLibraryName as location_library',
                'Purpose as purpose',
                'VisitedAt as visited_at',
            ]);

        return ApiResponse::paginated($paginator);
    }

    public function donations(Request $request): JsonResponse
    {
        $member = $this->resolveMember($request);
        if (! $member) {
            return ApiResponse::error('UNAUTHENTICATED', 'Sesi anggota tidak valid.', 401);
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 50);
        $paginator = MemberDonation::query()
            ->where('MemberNo', $member->MemberNo)
            ->orderByDesc('ID')
            ->paginate($perPage, [
                'ID as id',
                'ItemTitle as item_title',
                'Quantity as quantity',
                'Notes as notes',
                'DonatedAt as donated_at',
            ]);

        return ApiResponse::paginated($paginator);
    }

    public function lockers(Request $request): JsonResponse
    {
        $member = $this->resolveMember($request);
        if (! $member) {
            return ApiResponse::error('UNAUTHENTICATED', 'Sesi anggota tidak valid.', 401);
        }

        if (! Schema::hasTable('loker_transaksi')) {
            return ApiResponse::success([
                'data' => [],
                'meta' => ['page' => 1, 'total_pages' => 1, 'per_page' => 10, 'total' => 0],
            ]);
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 50);
        $paginator = DB::table('loker_transaksi')
            ->where('MemberNo', $member->MemberNo)
            ->orderByDesc('ID')
            ->paginate($perPage, ['ID as id', 'LokerName as locker_name', 'NoIdentitas as identity_no', 'Status as status', 'TglPinjam as borrowed_at', 'TglKembali as returned_at']);

        return ApiResponse::paginated($paginator);
    }

    public function profile(Request $request): JsonResponse
    {
        $member = $this->resolveMember($request);
        if (! $member) {
            return ApiResponse::error('UNAUTHENTICATED', 'Sesi anggota tidak valid.', 401);
        }

        return ApiResponse::success([
            ...$this->formatMemberProfile($member),
            'identity_type' => $member->IdentityType,
            'identity_no' => $member->IdentityNo,
            'place_of_birth' => $member->PlaceOfBirth,
            'date_of_birth' => $member->DateOfBirth?->format('Y-m-d'),
            'gender' => $member->Gender,
            'home_phone' => $member->HomePhone,
            'province' => $member->Province,
            'city' => $member->City,
            'address_now' => $member->AddressNow,
            'province_now' => $member->ProvinceNow,
            'city_now' => $member->CityNow,
            'education_level' => $member->EducationLevel,
            'job_name' => $member->JobName,
            'mother_name' => $member->MotherName,
            'institution_name' => $member->InstitutionName,
            'institution_address' => $member->InstitutionAddress,
            'institution_phone' => $member->InstitutionPhone,
            'marital_status' => $member->MaritalStatus,
            'religion' => $member->Religion,
            'unit_kerja' => $member->UnitKerja,
            'loan_locations' => $member->LoanLocations ?? [],
            'loan_collection_types' => $member->LoanCollectionTypes ?? [],
        ]);
    }

    public function renewals(Request $request): JsonResponse
    {
        $member = $this->resolveMember($request);
        if (! $member) {
            return ApiResponse::error('UNAUTHENTICATED', 'Sesi anggota tidak valid.', 401);
        }

        $type = (string) $request->query('type', 'circulation');
        $perPage = min(max((int) $request->query('per_page', 10), 1), 50);

        if ($type === 'membership') {
            if (! Schema::hasTable('member_renewals')) {
                return ApiResponse::success([
                    'data' => [],
                    'meta' => ['page' => 1, 'total_pages' => 1, 'per_page' => 10, 'total' => 0],
                ]);
            }

            $paginator = DB::table('member_renewals')
                ->where('Member_id', $member->ID)
                ->orderByDesc('ID')
                ->paginate($perPage);

            return ApiResponse::paginated($paginator);
        }

        $paginator = CollectionLoanItem::query()
            ->join('collections', 'collections.ID', '=', 'collectionloanitems.Collection_id')
            ->where('collectionloanitems.member_id', $member->ID)
            ->where('collectionloanitems.LoanStatus', 'PERPANJANG')
            ->orderByDesc('collectionloanitems.UpdateDate')
            ->paginate($perPage, [
                'collectionloanitems.ID as id',
                'collectionloanitems.CollectionLoan_id as loan_no',
                'collections.NomorBarcode as barcode',
                'collections.Title as title',
                'collectionloanitems.LoanDate as loan_date',
                'collectionloanitems.DueDate as due_date',
                'collectionloanitems.UpdateDate as renewed_at',
            ]);

        return ApiResponse::paginated($paginator);
    }

    public function favorites(Request $request): JsonResponse
    {
        $member = $this->resolveMember($request);
        if (! $member) {
            return ApiResponse::error('UNAUTHENTICATED', 'Sesi anggota tidak valid.', 401);
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 50);
        $paginator = DB::table('member_favorites')
            ->join('catalogs', 'catalogs.ID', '=', 'member_favorites.Catalog_id')
            ->where('member_favorites.Member_id', $member->ID)
            ->orderByDesc('member_favorites.ID')
            ->paginate($perPage, [
                'member_favorites.ID as id',
                'catalogs.ID as catalog_id',
                'catalogs.BIBID as bibid',
                'catalogs.Title as title',
                'catalogs.Author as author',
                'catalogs.Publisher as publisher',
                'catalogs.PublishYear as publish_year',
                'member_favorites.CreateDate as created_at',
            ]);

        return ApiResponse::paginated($paginator);
    }

    public function storeFavorite(Request $request): JsonResponse
    {
        $member = $this->resolveMember($request);
        if (! $member) {
            return ApiResponse::error('UNAUTHENTICATED', 'Sesi anggota tidak valid.', 401);
        }

        $data = $request->validate([
            'catalog_id' => ['required', 'integer', 'min:1'],
        ]);

        $exists = DB::table('member_favorites')
            ->where('Member_id', $member->ID)
            ->where('Catalog_id', (int) $data['catalog_id'])
            ->exists();

        if (! $exists) {
            DB::table('member_favorites')->insert([
                'Member_id' => $member->ID,
                'Catalog_id' => (int) $data['catalog_id'],
                'CreateDate' => now(),
            ]);
        }

        return ApiResponse::success(['catalog_id' => (int) $data['catalog_id']], 'Koleksi ditambahkan ke favorit.', 201);
    }

    public function destroyFavorite(Request $request, int $id): JsonResponse
    {
        $member = $this->resolveMember($request);
        if (! $member) {
            return ApiResponse::error('UNAUTHENTICATED', 'Sesi anggota tidak valid.', 401);
        }

        DB::table('member_favorites')
            ->where('ID', $id)
            ->where('Member_id', $member->ID)
            ->delete();

        return ApiResponse::success(null, 'Koleksi dihapus dari daftar favorit.');
    }

    public function proposals(Request $request): JsonResponse
    {
        $member = $this->resolveMember($request);
        if (! $member) {
            return ApiResponse::error('UNAUTHENTICATED', 'Sesi anggota tidak valid.', 401);
        }

        $perPage = min(max((int) $request->query('per_page', 10), 1), 50);
        $paginator = DB::table('acquisition_proposals')
            ->where('Member_id', $member->ID)
            ->orderByDesc('ID')
            ->paginate($perPage, [
                'ID as id',
                'WorksheetName as worksheet_name',
                'Title as title',
                'Author as author',
                'Publisher as publisher',
                'PublishLocation as publish_location',
                'PublishYear as publish_year',
                'Comments as comments',
                'Status as status',
                'CreateDate as created_at',
            ]);

        return ApiResponse::paginated($paginator);
    }

    public function storeProposal(Request $request): JsonResponse
    {
        $member = $this->resolveMember($request);
        if (! $member) {
            return ApiResponse::error('UNAUTHENTICATED', 'Sesi anggota tidak valid.', 401);
        }

        $data = $request->validate([
            'worksheet_name' => ['nullable', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:255'],
            'publisher' => ['nullable', 'string', 'max:120'],
            'publish_location' => ['nullable', 'string', 'max:120'],
            'publish_year' => ['nullable', 'string', 'max:20'],
            'comments' => ['nullable', 'string', 'max:1000'],
        ]);

        $id = DB::table('acquisition_proposals')->insertGetId([
            'Member_id' => $member->ID,
            'MemberNo' => $member->MemberNo,
            'WorksheetName' => ($data['worksheet_name'] ?? '') ?: 'Monograf',
            'Title' => trim($data['title']),
            'Author' => $data['author'] ?? null,
            'Publisher' => $data['publisher'] ?? null,
            'PublishLocation' => $data['publish_location'] ?? null,
            'PublishYear' => $data['publish_year'] ?? null,
            'Comments' => $data['comments'] ?? null,
            'Status' => 'USULAN',
            'CreateDate' => now(),
        ], 'ID');

        return ApiResponse::success(['id' => $id], 'Usulan koleksi berhasil dikirim.', 201);
    }

    public function destroyProposal(Request $request, int $id): JsonResponse
    {
        $member = $this->resolveMember($request);
        if (! $member) {
            return ApiResponse::error('UNAUTHENTICATED', 'Sesi anggota tidak valid.', 401);
        }

        DB::table('acquisition_proposals')
            ->where('ID', $id)
            ->where('Member_id', $member->ID)
            ->delete();

        return ApiResponse::success(null, 'Usulan koleksi berhasil dibatalkan.');
    }

    private function issueToken(Member $member): string
    {
        $payload = base64_encode(json_encode([
            'mid' => $member->ID,
            'mno' => $member->MemberNo,
            'exp' => time() + self::TOKEN_TTL_SECONDS,
        ]));
        $sig = hash_hmac('sha256', $payload, (string) config('app.key'));

        return $payload . '.' . $sig;
    }

    private function resolveMember(Request $request): ?Member
    {
        $raw = (string) $request->header('X-Member-Token', '');
        if ($raw === '') {
            $auth = (string) $request->header('Authorization', '');
            if (str_starts_with($auth, 'Bearer ')) {
                $raw = substr($auth, 7);
            }
        }

        if (! str_contains($raw, '.')) {
            return null;
        }

        [$payload, $sig] = explode('.', $raw, 2);
        $expected = hash_hmac('sha256', $payload, (string) config('app.key'));
        if (! hash_equals($expected, $sig)) {
            return null;
        }

        $decoded = json_decode((string) base64_decode($payload, true), true);
        if (! is_array($decoded) || empty($decoded['mid']) || empty($decoded['exp'])) {
            return null;
        }

        if ((int) $decoded['exp'] < time()) {
            return null;
        }

        return Member::where('ID', (int) $decoded['mid'])->first();
    }

    /**
     * @return array<string, mixed>
     */
    private function formatMemberProfile(Member $member): array
    {
        return [
            'id' => $member->ID,
            'member_no' => $member->MemberNo,
            'fullname' => $member->Fullname,
            'email' => $member->Email,
            'phone' => $member->Phone,
            'address' => $member->Address,
            'photo_url' => $member->PhotoUrl,
            'status_id' => $member->StatusAnggota_id,
            'register_date' => $member->RegisterDate?->format('Y-m-d'),
            'end_date' => $member->EndDate?->format('Y-m-d'),
            'max_loan_quota' => $member->MaxLoanQuota,
        ];
    }
}
