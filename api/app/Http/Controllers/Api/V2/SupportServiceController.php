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
    public function listReadOnLocation(): JsonResponse
    {
        $items = ReadOnLocation::with('collection')
            ->orderByDesc('ID')
            ->limit(30)
            ->get()
            ->map(fn (ReadOnLocation $r) => [
                'id' => $r->ID,
                'barcode' => $r->collection?->NomorBarcode,
                'title' => $r->collection?->Title,
                'member_no' => $r->MemberNo,
                'location' => $r->LocationName,
                'read_at' => $r->ReadAt?->format('Y-m-d H:i'),
                'returned_at' => $r->ReturnedAt?->format('Y-m-d H:i'),
                'is_active' => $r->ReturnedAt === null,
            ]);

        return ApiResponse::success($items);
    }

    public function scanReadOnLocation(Request $request): JsonResponse
    {
        $data = $request->validate([
            'barcode' => ['required', 'string'],
            'mode' => ['required', 'string', 'in:in,out'],
            'member_no' => ['nullable', 'string', 'max:50'],
            'location' => ['nullable', 'string', 'max:120'],
        ]);

        $collection = Collection::where('NomorBarcode', trim($data['barcode'], '* '))->first();
        if (! $collection) {
            return ApiResponse::error('COLLECTION_NOT_FOUND', 'Barcode koleksi tidak ditemukan.', 404);
        }

        if ($data['mode'] === 'out') {
            $active = ReadOnLocation::where('Collection_id', $collection->ID)
                ->whereNull('ReturnedAt')
                ->latest('ID')
                ->first();

            if (! $active) {
                return ApiResponse::error('NOT_BEING_READ', 'Koleksi ini tidak sedang tercatat dibaca di tempat.', 422);
            }

            $active->update(['ReturnedAt' => now()]);

            return ApiResponse::success(['id' => $active->ID, 'barcode' => $collection->NomorBarcode], 'Koleksi baca di tempat berhasil dikembalikan');
        }

        $record = ReadOnLocation::create([
            'Collection_id' => $collection->ID,
            'MemberNo' => $data['member_no'] ?? null,
            'LocationName' => $data['location'] ?? 'Ruang Baca Umum',
            'ReadAt' => now(),
        ]);

        return ApiResponse::success([
            'id' => $record->ID,
            'barcode' => $collection->NomorBarcode,
            'title' => $collection->Title,
        ], 'Koleksi tercatat dibaca di tempat', 201);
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
