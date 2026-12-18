<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\DepositTransaction;
use App\Models\Locker;
use App\Models\LockerTransaction;
use App\Models\Member;
use App\Models\ReadOnLocation;
use App\Models\Survey;
use App\Models\SurveyResponse;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupportServiceController extends Controller
{
    // --- BACA DI TEMPAT ---
    public function listReadOnLocation(Request $request): JsonResponse
    {
        $tab = (string) $request->query('tab', 'anggota');
        $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $perPage = $request->boolean('all') ? 1000 : min(200, max(1, (int) $request->query('per_page', 10)));

        $query = ReadOnLocation::query()
            ->select([
                'ID',
                'Collection_id',
                'Member_id',
                'MemberNo',
                'NoPengunjung',
                'VisitorName',
                'LocationName',
                'LocationLibraryName',
                'ReadAt',
                'ReturnedAt',
            ])
            ->with([
                'collection:ID,NomorBarcode,Title,MediaName,LocationName,LocationLibraryName',
                'member:ID,MemberNo,Fullname',
            ]);

        if ($tab === 'returned') {
            $query->whereNotNull('ReturnedAt')->orderByDesc('ReturnedAt')->orderByDesc('ID');
        } else {
            $query->orderByDesc('ReadAt')->orderByDesc('ID');
            if ($tab === 'anggota') {
                $query->where(fn ($q) => $q->whereNotNull('Member_id')->orWhere(fn ($sq) => $sq->whereNotNull('MemberNo')->where('MemberNo', '!=', '')));
            } elseif ($tab === 'nonanggota') {
                $query->whereNull('Member_id')->where(fn ($sq) => $sq->whereNull('MemberNo')->orWhere('MemberNo', ''));
            }
        }

        if ($tglKembali = trim((string) $request->query('tgl_kembali', ''))) {
            $query->whereDate('ReturnedAt', $tglKembali);
        }
        if ($barcode = trim((string) $request->query('barcode', ''))) {
            $query->whereHas('collection', fn ($q) => $q->where('NomorBarcode', $likeOp, "%{$barcode}%"));
        }
        if ($memberNo = trim((string) $request->query('member_no', ''))) {
            $query->where('MemberNo', $likeOp, "%{$memberNo}%");
        }
        if ($memberName = trim((string) $request->query('member_name', ''))) {
            $query->whereHas('member', fn ($q) => $q->where('Fullname', $likeOp, "%{$memberName}%"));
        }
        if ($noPengunjung = trim((string) $request->query('no_pengunjung', ''))) {
            $query->where('NoPengunjung', $likeOp, "%{$noPengunjung}%");
        }
        if ($visitorName = trim((string) $request->query('visitor_name', ''))) {
            $query->where('VisitorName', $likeOp, "%{$visitorName}%");
        }
        if ($title = trim((string) $request->query('title', ''))) {
            $query->whereHas('collection', fn ($q) => $q->where('Title', $likeOp, "%{$title}%"));
        }
        if ($media = trim((string) $request->query('media_name', ''))) {
            $query->whereHas('collection', fn ($q) => $q->where('MediaName', $likeOp, "%{$media}%"));
        }
        if ($perpus = trim((string) $request->query('location_library', ''))) {
            $query->where(fn ($q) => $q
                ->where('LocationLibraryName', $likeOp, "%{$perpus}%")
                ->orWhereHas('collection', fn ($cq) => $cq->where('LocationLibraryName', $likeOp, "%{$perpus}%")));
        }
        if ($ruang = trim((string) $request->query('location_name', ''))) {
            $query->where('LocationName', $likeOp, "%{$ruang}%");
        }

        $paginator = $query->paginate($perPage);
        $paginator->getCollection()->transform(fn (ReadOnLocation $r) => [
            'id' => $r->ID,
            'barcode' => $r->collection?->NomorBarcode ?? '-',
            'title' => $r->collection?->Title ?? '-',
            'media_name' => $r->collection?->MediaName ?? 'Buku',
            'member_no' => $r->member?->MemberNo ?? $r->MemberNo,
            'member_name' => $r->member?->Fullname ?? null,
            'no_pengunjung' => $r->NoPengunjung ?? '-',
            'visitor_name' => $r->VisitorName ?? 'Pengunjung Umum',
            'location' => $r->LocationName ?? $r->collection?->LocationName ?? 'Ruang Baca Umum',
            'location_library' => $r->LocationLibraryName ?? $r->collection?->LocationLibraryName ?? 'Perpustakaan Pusat Penelitian Kelapa Sawit',
            'read_at' => $r->ReadAt?->format('d-m-Y H:i:s'),
            'returned_at' => $r->ReturnedAt?->format('d-m-Y H:i:s'),
            'is_active' => $r->ReturnedAt === null,
        ]);

        return ApiResponse::paginated($paginator);
    }

    public function scanReadOnLocation(Request $request): JsonResponse
    {
        $data = $request->validate([
            'barcode' => ['required', 'string'],
            'mode' => ['required', 'string', 'in:in,out'],
            'member_no' => ['nullable', 'string', 'max:50'],
            'no_pengunjung' => ['nullable', 'string', 'max:64'],
            'visitor_name' => ['nullable', 'string', 'max:150'],
            'location' => ['nullable', 'string', 'max:120'],
            'location_library' => ['nullable', 'string', 'max:150'],
        ]);

        $collection = Collection::where('NomorBarcode', trim($data['barcode'], '* '))->first();
        if (! $collection) {
            return ApiResponse::error('COLLECTION_NOT_FOUND', 'Data buku tidak ditemukan.', 404);
        }

        if ($data['mode'] === 'out') {
            $activeCount = ReadOnLocation::where('Collection_id', $collection->ID)
                ->whereNull('ReturnedAt')
                ->count();

            if ($activeCount === 0) {
                return ApiResponse::error(
                    'NOT_BEING_READ',
                    'Data buku tidak ada di daftar baca ditempat atau sudah tercatat di pengembalian koleksi Bacaditempat.',
                    422
                );
            }

            DB::transaction(function () use ($collection) {
                ReadOnLocation::where('Collection_id', $collection->ID)
                    ->whereNull('ReturnedAt')
                    ->update(['ReturnedAt' => now()]);

                Collection::where('ID', $collection->ID)->update([
                    'Status_id' => Collection::STATUS_AVAILABLE,
                ]);
            });

            return ApiResponse::success(
                ['barcode' => $collection->NomorBarcode, 'title' => $collection->Title],
                'Koleksi baca di tempat berhasil dikembalikan dan status koleksi tersedia kembali.'
            );
        }

        $memberNo = trim((string) ($data['member_no'] ?? ''));
        $member = $memberNo !== ''
            ? Member::where('MemberNo', $memberNo)->first(['ID', 'MemberNo', 'Fullname'])
            : null;

        if ($memberNo !== '' && ! $member) {
            return ApiResponse::error('MEMBER_NOT_FOUND', "Nomor anggota '{$memberNo}' tidak terdaftar di sistem.", 422);
        }

        $record = ReadOnLocation::create([
            'Collection_id' => $collection->ID,
            'Member_id' => $member?->ID,
            'MemberNo' => $member?->MemberNo ?? (($data['member_no'] ?? '') ?: null),
            'NoPengunjung' => $member ? null : (($data['no_pengunjung'] ?? '') ?: 'BUKAN_ANGGOTA'),
            'VisitorName' => $member?->Fullname ?? (($data['visitor_name'] ?? '') ?: 'Pengunjung Umum'),
            'LocationName' => ($data['location'] ?? '') ?: ($collection->LocationName ?? 'Ruang Baca Umum'),
            'LocationLibraryName' => ($data['location_library'] ?? '') ?: ($collection->LocationLibraryName ?? 'Perpustakaan Pusat Penelitian Kelapa Sawit'),
            'ReadAt' => now(),
        ]);

        return ApiResponse::success([
            'id' => $record->ID,
            'barcode' => $collection->NomorBarcode,
            'title' => $collection->Title,
        ], 'Koleksi tercatat dibaca di tempat', 201);
    }

    public function destroyReadOnLocation(int $id): JsonResponse
    {
        $deleted = ReadOnLocation::where('ID', $id)->delete();
        if (! $deleted) {
            return ApiResponse::error('NOT_FOUND', 'Data baca di tempat tidak ditemukan.', 404);
        }

        return ApiResponse::success(null, 'Data baca di tempat berhasil dihapus');
    }

    // --- LOKER ---
    public function listLockers(): JsonResponse
    {
        $lockers = Locker::with('activeTransaction')->orderBy('Code')->get()->map(fn (Locker $l) => [
            'id' => $l->ID,
            'code' => $l->Code,
            'name' => $l->Name,
            'status' => $l->Status,
            'active_transaction' => $l->activeTransaction ? [
                'id' => $l->activeTransaction->ID,
                'member_no' => $l->activeTransaction->MemberNo,
                'member_name' => $l->activeTransaction->MemberName,
                'checked_in_at' => $l->activeTransaction->CheckedInAt?->format('Y-m-d H:i'),
            ] : null,
        ]);

        return ApiResponse::success($lockers);
    }

    public function lockerTransaction(Request $request): JsonResponse
    {
        $data = $request->validate([
            'locker_id' => ['required', 'integer', 'exists:master_loker,ID'],
            'action' => ['required', 'string', 'in:checkin,checkout'],
            'member_no' => ['required_if:action,checkin', 'nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        return DB::transaction(function () use ($data) {
            $locker = Locker::lockForUpdate()->findOrFail($data['locker_id']);

            if ($data['action'] === 'checkin') {
                if ($locker->Status !== 'AVAILABLE') {
                    return ApiResponse::error('LOCKER_UNAVAILABLE', "Loker {$locker->Code} sedang tidak tersedia.", 422);
                }

                $member = Member::where('MemberNo', trim((string) $data['member_no']))->first();
                $tx = LockerTransaction::create([
                    'Locker_id' => $locker->ID,
                    'MemberNo' => $member?->MemberNo ?? trim((string) $data['member_no']),
                    'MemberName' => $member?->Fullname ?? 'Pengunjung Umum',
                    'CheckedInAt' => now(),
                    'Notes' => $data['notes'] ?? null,
                ]);

                $locker->update(['Status' => 'OCCUPIED']);

                return ApiResponse::success(['transaction_id' => $tx->ID, 'locker_code' => $locker->Code], "Kunci loker {$locker->Code} berhasil dipinjamkan", 201);
            }

            $activeTx = LockerTransaction::where('Locker_id', $locker->ID)
                ->whereNull('CheckedOutAt')
                ->latest('ID')
                ->first();

            if ($activeTx) {
                $activeTx->update(['CheckedOutAt' => now()]);
            }
            $locker->update(['Status' => 'AVAILABLE']);

            return ApiResponse::success(['locker_code' => $locker->Code], "Loker {$locker->Code} telah dikembalikan & tersedia");
        });
    }

    // --- DEPOSIT (UU No. 4/1990) ---
    public function listDeposits(): JsonResponse
    {
        $items = DepositTransaction::orderByDesc('ID')->limit(50)->get()->map(fn (DepositTransaction $d) => [
            'id' => $d->ID,
            'letter_no' => $d->LetterNo,
            'thank_you_letter_no' => $d->ThankYouLetterNo,
            'publisher_name' => $d->PublisherName,
            'title' => $d->Title,
            'author' => $d->Author,
            'isbn' => $d->ISBN,
            'deposit_type' => $d->DepositType,
            'copies' => $d->Copies,
            'received_at' => $d->ReceivedAt?->format('Y-m-d'),
            'notes' => $d->Notes,
        ]);

        return ApiResponse::success($items);
    }

    public function storeDeposit(Request $request): JsonResponse
    {
        $data = $request->validate([
            'publisher_name' => ['required', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:255'],
            'isbn' => ['nullable', 'string', 'max:64'],
            'deposit_type' => ['required', 'string', 'in:KARYA_CETAK,KARYA_REKAM'],
            'copies' => ['nullable', 'integer', 'min:1', 'max:50'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $seq = str_pad((string) (DepositTransaction::count() + 1), 4, '0', STR_PAD_LEFT);
        $year = date('Y');

        $deposit = DepositTransaction::create([
            'LetterNo' => "DEP/{$year}/{$seq}",
            'ThankYouLetterNo' => "STK/{$year}/{$seq}",
            'PublisherName' => $data['publisher_name'],
            'Title' => $data['title'],
            'Author' => $data['author'] ?? null,
            'ISBN' => $data['isbn'] ?? null,
            'DepositType' => $data['deposit_type'],
            'Copies' => (int) ($data['copies'] ?? 2),
            'ReceivedAt' => now(),
            'Notes' => $data['notes'] ?? null,
        ]);

        return ApiResponse::success([
            'id' => $deposit->ID,
            'letter_no' => $deposit->LetterNo,
            'thank_you_letter_no' => $deposit->ThankYouLetterNo,
        ], 'Transaksi serah simpan & surat terima kasih berhasil dibuat', 201);
    }

    // --- SURVEI ---
    public function listSurveys(): JsonResponse
    {
        $surveys = Survey::with('responses')->orderByDesc('ID')->get()->map(function (Survey $s) {
            $count = $s->responses->count();
            $avg = $count > 0 ? round($s->responses->avg('Rating'), 2) : 0;

            return [
                'id' => $s->ID,
                'title' => $s->Title,
                'description' => $s->Description,
                'is_active' => $s->IsActive,
                'responses_count' => $count,
                'average_rating' => $avg,
                'recent_responses' => $s->responses->sortByDesc('ID')->take(5)->values()->map(fn (SurveyResponse $r) => [
                    'id' => $r->ID,
                    'respondent_name' => $r->RespondentName,
                    'rating' => $r->Rating,
                    'comment' => $r->Comment,
                    'date' => $r->CreateDate?->format('Y-m-d'),
                ]),
            ];
        });

        return ApiResponse::success($surveys);
    }

    public function storeSurveyResponse(Request $request, int $id): JsonResponse
    {
        $survey = Survey::find($id);
        if (! $survey) {
            return ApiResponse::error('SURVEY_NOT_FOUND', 'Survei tidak ditemukan.', 404);
        }

        $data = $request->validate([
            'respondent_name' => ['nullable', 'string', 'max:120'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        $response = SurveyResponse::create([
            'Survey_id' => $survey->ID,
            'RespondentName' => $data['respondent_name'] ?? 'Pemustaka',
            'Rating' => $data['rating'],
            'Comment' => $data['comment'] ?? null,
            'CreateDate' => now(),
        ]);

        return ApiResponse::success(['id' => $response->ID], 'Respon survei berhasil dicatat', 201);
    }
}
