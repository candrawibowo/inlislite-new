<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Catalog;
use App\Models\CatalogFile;
use App\Models\Collection;
use App\Models\CollectionLoan;
use App\Models\DepositTransaction;
use App\Models\Member;
use App\Services\SupabaseStorageService;
use App\Support\ApiResponse;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class MediaPrintController extends Controller
{
    public function __construct(private readonly SupabaseStorageService $storage) {}

    public function uploadMemberPhoto(Request $request, int $id): JsonResponse
    {
        $member = Member::find($id);
        if (! $member) {
            return ApiResponse::error('MEMBER_NOT_FOUND', 'Anggota tidak ditemukan.', 404);
        }

        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        try {
            $uploaded = $this->storage->upload($request->file('photo'), 'members');
        } catch (RuntimeException $e) {
            return ApiResponse::error('STORAGE_UPLOAD_FAILED', $e->getMessage(), 502);
        }

        $url = $uploaded['url'];
        $member->update(['PhotoUrl' => $url]);

        AuditLogger::record($request, 'UPLOAD_MEMBER_PHOTO', 'members', $member->ID, [
            'url' => $url,
            'driver' => $uploaded['driver'],
        ]);

        return ApiResponse::success([
            'photo_url' => $url,
            'storage_driver' => $uploaded['driver'],
        ], 'Foto anggota berhasil diunggah');
    }

    public function uploadCatalogCover(Request $request, int $id): JsonResponse
    {
        $catalog = Catalog::find($id);
        if (! $catalog) {
            return ApiResponse::error('CATALOG_NOT_FOUND', 'Katalog tidak ditemukan.', 404);
        }

        $request->validate([
            'cover' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        try {
            $uploaded = $this->storage->upload($request->file('cover'), 'covers');
        } catch (RuntimeException $e) {
            return ApiResponse::error('STORAGE_UPLOAD_FAILED', $e->getMessage(), 502);
        }

        $url = $uploaded['url'];
        $catalog->update(['CoverURL' => $url]);

        AuditLogger::record($request, 'UPLOAD_CATALOG_COVER', 'catalogs', $catalog->ID, [
            'url' => $url,
            'driver' => $uploaded['driver'],
        ]);

        return ApiResponse::success([
            'cover_url' => $url,
            'storage_driver' => $uploaded['driver'],
        ], 'Cover katalog berhasil diunggah');
    }

    public function uploadCatalogDigitalFile(Request $request, int $id): JsonResponse
    {
        $catalog = Catalog::find($id);
        if (! $catalog) {
            return ApiResponse::error('CATALOG_NOT_FOUND', 'Katalog tidak ditemukan.', 404);
        }

        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,epub,mp3,mp4,txt', 'max:20480'],
        ]);

        $file = $request->file('file');

        try {
            $uploaded = $this->storage->upload($file, 'digital');
        } catch (RuntimeException $e) {
            return ApiResponse::error('STORAGE_UPLOAD_FAILED', $e->getMessage(), 502);
        }

        $record = CatalogFile::create([
            'Catalog_id' => $catalog->ID,
            'FileName' => $file->getClientOriginalName(),
            'FileURL' => $uploaded['url'],
            'FileType' => strtoupper($file->getClientOriginalExtension()),
            'FileSize' => $file->getSize() ?: 0,
            'IsPublish' => true,
            'CreateDate' => now(),
        ]);

        AuditLogger::record($request, 'UPLOAD_DIGITAL_FILE', 'catalogs', $catalog->ID, [
            'file_name' => $record->FileName,
            'driver' => $uploaded['driver'],
        ]);

        return ApiResponse::success([
            'id' => $record->ID,
            'file_name' => $record->FileName,
            'file_url' => $record->FileURL,
            'file_type' => $record->FileType,
            'file_size' => $record->FileSize,
            'storage_driver' => $uploaded['driver'],
        ], 'File konten digital berhasil diunggah', 201);
    }

    public function printMemberCard(int $id): JsonResponse
    {
        $member = Member::find($id);
        if (! $member) {
            return ApiResponse::error('MEMBER_NOT_FOUND', 'Anggota tidak ditemukan.', 404);
        }

        $libraryName = AppSetting::where('Key', 'library_name')->value('Value') ?? 'Perpustakaan Pusat Penelitian Kelapa Sawit';

        return ApiResponse::success([
            'library_name' => $libraryName,
            'member_no' => $member->MemberNo,
            'fullname' => $member->Fullname,
            'identity_no' => $member->IdentityNo,
            'jenis_anggota_id' => $member->JenisAnggota_id,
            'jenis_anggota_label' => $member->jenis_anggota_label,
            'loan_duration_days' => $member->loan_duration_days,
            'institution_name' => $member->InstitutionName,
            'status_label' => $member->status_label,
            'register_date' => $member->RegisterDate?->format('Y-m-d'),
            'end_date' => $member->EndDate?->format('Y-m-d'),
            'photo_url' => $member->PhotoUrl,
            'qr_payload' => "IOPRI-MEMBER:{$member->MemberNo}",
        ]);
    }

    public function printCollectionLabels(Request $request): JsonResponse
    {
        $rawIds = trim((string) $request->query('ids', ''));
        $source = strtolower((string) $request->query('call_number_source', 'catalog')) === 'collection'
            ? 'collection'
            : 'catalog';

        $query = Collection::query()
            ->with('catalog:ID,Title,Author,CallNumber')
            ->orderByDesc('ID');

        if ($rawIds !== '') {
            $ids = array_values(array_unique(array_map(
                'intval',
                array_filter(explode(',', $rawIds), fn ($v) => ctype_digit(trim($v)) && (int) $v > 0)
            )));

            if ($ids === []) {
                return ApiResponse::success([]);
            }

            $query->whereIn('ID', array_slice($ids, 0, 200));
        } else {
            $query->limit(200);
        }

        $libraryName = AppSetting::where('Key', 'library_name')->value('Value') ?? 'Iopri Library';

        $labels = $query->get()->map(function (Collection $c) use ($libraryName, $source) {
            $catalogCallNumber = trim((string) ($c->catalog?->CallNumber ?? ''));
            $collectionCallNumber = trim((string) ($c->CallNumber ?? ''));
            $activeCallNumber = $source === 'collection'
                ? ($collectionCallNumber !== '' ? $collectionCallNumber : $catalogCallNumber)
                : ($catalogCallNumber !== '' ? $catalogCallNumber : $collectionCallNumber);
            $effectiveCallNumber = $activeCallNumber !== '' ? $activeCallNumber : '-';

            return [
                'id' => $c->ID,
                'library_name' => $libraryName,
                'barcode' => (string) ($c->NomorBarcode ?? ''),
                'no_induk' => (string) ($c->NoInduk ?? ''),
                'call_number' => $effectiveCallNumber,
                'catalog_call_number' => $catalogCallNumber !== '' ? $catalogCallNumber : '-',
                'collection_call_number' => $collectionCallNumber !== '' ? $collectionCallNumber : '-',
                'call_parts' => preg_split('/\s+/', $effectiveCallNumber) ?: [$effectiveCallNumber],
                'title' => (string) ($c->Title ?: ($c->catalog?->Title ?? 'Tanpa Judul')),
                'author' => (string) ($c->catalog?->Author ?? ''),
            ];
        });

        return ApiResponse::success($labels);
    }

    public function printLoanReceipt(string $loanId): JsonResponse
    {
        $loan = CollectionLoan::with(['member', 'items.collection'])->find($loanId);
        if (! $loan) {
            return ApiResponse::error('LOAN_NOT_FOUND', 'Transaksi peminjaman tidak ditemukan.', 404);
        }

        $libraryName = AppSetting::where('Key', 'library_name')->value('Value') ?? 'Perpustakaan INLISLite';

        return ApiResponse::success([
            'library_name' => $libraryName,
            'loan_id' => $loan->ID,
            'date' => $loan->CreateDate?->format('Y-m-d H:i'),
            'member_no' => $loan->member?->MemberNo,
            'member_name' => $loan->member?->Fullname,
            'items' => $loan->items->map(fn ($i) => [
                'barcode' => $i->collection?->NomorBarcode,
                'title' => $i->collection?->Title,
                'due_date' => $i->DueDate?->format('Y-m-d'),
                'status' => $i->LoanStatus,
            ]),
        ]);
    }

    public function printDepositLetter(int $id): JsonResponse
    {
        $deposit = DepositTransaction::find($id);
        if (! $deposit) {
            return ApiResponse::error('DEPOSIT_NOT_FOUND', 'Transaksi deposit tidak ditemukan.', 404);
        }

        $libraryName = AppSetting::where('Key', 'library_name')->value('Value') ?? 'Perpustakaan INLISLite';
        $libraryAddress = AppSetting::where('Key', 'library_address')->value('Value') ?? 'Jakarta';

        return ApiResponse::success([
            'library_name' => $libraryName,
            'library_address' => $libraryAddress,
            'letter_no' => $deposit->LetterNo,
            'thank_you_letter_no' => $deposit->ThankYouLetterNo,
            'publisher_name' => $deposit->PublisherName,
            'title' => $deposit->Title,
            'author' => $deposit->Author,
            'isbn' => $deposit->ISBN,
            'deposit_type' => $deposit->DepositType,
            'copies' => $deposit->Copies,
            'received_at' => $deposit->ReceivedAt?->format('Y-m-d'),
        ]);
    }

    public function printCatalogCard(int $id): JsonResponse
    {
        $catalog = Catalog::find($id);
        if (! $catalog) {
            return ApiResponse::error('CATALOG_NOT_FOUND', 'Katalog tidak ditemukan.', 404);
        }

        $libraryName = AppSetting::where('Key', 'library_name')->value('Value') ?? 'Perpustakaan INLISLite';

        return ApiResponse::success([
            'library_name' => $libraryName,
            'bibid' => $catalog->BIBID,
            'call_number' => $catalog->CallNumber ?? 'DRAFT',
            'call_parts' => preg_split('/\s+/', trim((string) ($catalog->CallNumber ?? 'DRAFT'))),
            'author' => $catalog->Author ?? '-',
            'title' => $catalog->Title,
            'imprint' => trim(($catalog->PublishLocation ?? 'Jakarta').' : '.($catalog->Publisher ?? '-').', '.($catalog->PublishYear ?? '-')),
            'isbn' => $catalog->ISBN ?? '-',
            'subject' => $catalog->Subject ?? '-',
            'dewey_no' => $catalog->DeweyNo ?? '-',
        ]);
    }
}
