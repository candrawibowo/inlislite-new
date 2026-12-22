<?php

namespace App\Services;

use App\Models\Collection;
use App\Models\CollectionLoan;
use App\Models\CollectionLoanItem;
use App\Models\Member;
use App\Models\Pelanggaran;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CirculationService
{
    public const FINE_PER_DAY = 1000;

    public function evaluateMemberEligibility(string $memberNo): array
    {
        $member = Member::with(['activeLoans.collection'])
            ->where('MemberNo', trim($memberNo, '* '))
            ->first();

        if (! $member) {
            throw new RuntimeException('MEMBER_NOT_FOUND');
        }

        $today = Carbon::today();
        $reasons = [];

        if ($member->StatusAnggota_id === Member::STATUS_SUSPENDED) {
            $reasons[] = [
                'code' => 'MEMBER_SUSPENDED',
                'message' => 'Status anggota sedang disuspend karena pelanggaran.',
            ];
        } elseif ($member->StatusAnggota_id !== Member::STATUS_ACTIVE) {
            $reasons[] = [
                'code' => 'MEMBER_INACTIVE',
                'message' => 'Status anggota belum aktif.',
            ];
        }

        if ($member->SuspendUntil && $today->lt(Carbon::parse($member->SuspendUntil))) {
            $reasons[] = [
                'code' => 'SUSPEND_PERIOD_ACTIVE',
                'message' => 'Anggota dalam masa suspend hingga '.$member->SuspendUntil->format('Y-m-d').'.',
            ];
        }

        if ($member->EndDate && $today->gt(Carbon::parse($member->EndDate))) {
            $reasons[] = [
                'code' => 'MEMBERSHIP_EXPIRED',
                'message' => 'Masa berlaku keanggotaan habis pada '.$member->EndDate->format('Y-m-d').'.',
            ];
        }

        $activeLoans = $member->activeLoans()
            ->with(['collection:ID,NomorBarcode,Title,Author,Catalog_id', 'collection.catalog:ID,Publisher'])
            ->get();
        $activeCount = $activeLoans->count();
        $remainingQuota = max(0, $member->MaxLoanQuota - $activeCount);

        $loanHistory = CollectionLoanItem::query()
            ->select(['ID', 'CollectionLoan_id', 'Collection_id', 'LoanDate', 'ActualReturn'])
            ->with(['collection:ID,NomorBarcode,Title,CallNumber'])
            ->where('member_id', $member->ID)
            ->where('LoanStatus', 'Return')
            ->orderByDesc('ID')
            ->limit(10)
            ->get();

        if ($remainingQuota === 0) {
            $reasons[] = [
                'code' => 'QUOTA_EXCEEDED',
                'message' => 'Kuota peminjaman maksimal ('.$member->MaxLoanQuota.' koleksi) telah tercapai.',
            ];
        }

        return [
            'eligible' => count($reasons) === 0,
            'reasons' => $reasons,
            'member' => [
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
                'register_date' => $member->RegisterDate?->format('Y-m-d'),
                'status_id' => $member->StatusAnggota_id,
                'status_label' => $member->status_label,
                'end_date' => $member->EndDate?->format('Y-m-d'),
                'max_quota' => $member->MaxLoanQuota,
                'active_loans_count' => $activeCount,
                'remaining_quota' => $remainingQuota,
                'loan_locations' => $member->LoanLocations ?? ['Perpustakaan Pusat Penelitian Kelapa Sawit', 'Perpustakaan Keliling 01'],
                'loan_collection_types' => $member->LoanCollectionTypes ?? ['** Tidak Diketahui ***', 'Koleksi Umum', 'Koleksi Referensi'],
            ],
            'active_loans' => $activeLoans->map(fn (CollectionLoanItem $item) => [
                'loan_item_id' => $item->ID,
                'loan_id' => $item->CollectionLoan_id,
                'barcode' => $item->collection?->NomorBarcode,
                'title' => $item->collection?->Title,
                'author' => $item->collection?->Author,
                'publisher' => $item->collection?->catalog?->Publisher,
                'loan_date' => $item->LoanDate?->format('Y-m-d'),
                'due_date' => $item->DueDate?->format('Y-m-d'),
                'late_days' => $item->DueDate && Carbon::today()->gt($item->DueDate) ? Carbon::today()->diffInDays($item->DueDate) : 0,
                'is_overdue' => $item->DueDate ? Carbon::today()->gt($item->DueDate) : false,
            ])->values()->all(),
            'loan_history' => $loanHistory->map(fn (CollectionLoanItem $h) => [
                'id' => $h->ID,
                'barcode' => $h->collection?->NomorBarcode,
                'title' => $h->collection?->Title,
                'call_number' => $h->collection?->CallNumber,
                'loan_date' => $h->LoanDate?->format('Y-m-d'),
                'actual_return' => $h->ActualReturn?->format('Y-m-d'),
            ])->values()->all(),
        ];
    }

    public function checkCollection(string $barcode): array
    {
        $collection = Collection::where('NomorBarcode', trim($barcode, '* '))->first();

        if (! $collection) {
            throw new RuntimeException('COLLECTION_NOT_FOUND');
        }

        $activeLoan = CollectionLoanItem::with('member')
            ->where('Collection_id', $collection->ID)
            ->where('LoanStatus', 'Loan')
            ->latest('ID')
            ->first();

        return [
            'id' => $collection->ID,
            'barcode' => $collection->NomorBarcode,
            'no_induk' => $collection->NoInduk,
            'title' => $collection->Title,
            'author' => $collection->Author,
            'call_number' => $collection->CallNumber,
            'status_id' => $collection->Status_id,
            'status_label' => $collection->status_label,
            'available_for_loan' => $collection->Status_id === Collection::STATUS_AVAILABLE && ! $activeLoan,
            'loan_duration_days' => $collection->LoanDurationDays,
            'active_loan' => $activeLoan ? [
                'loan_item_id' => $activeLoan->ID,
                'loan_id' => $activeLoan->CollectionLoan_id,
                'member_id' => $activeLoan->member_id,
                'member_no' => $activeLoan->member?->MemberNo,
                'member_name' => $activeLoan->member?->Fullname,
                'loan_date' => $activeLoan->LoanDate?->format('Y-m-d'),
                'due_date' => $activeLoan->DueDate?->format('Y-m-d'),
            ] : null,
        ];
    }

    public function createLoan(string $memberNo, array $barcodes, ?int $userId = null): array
    {
        $uniqueBarcodes = array_values(array_unique(array_map(fn (string $b) => trim($b, "* \t\r\n"), $barcodes)));

        return DB::transaction(function () use ($memberNo, $uniqueBarcodes, $userId) {
            $member = Member::where('MemberNo', trim($memberNo, "* \t\r\n"))
                ->lockForUpdate()
                ->first();

            if (! $member) {
                throw new RuntimeException('MEMBER_NOT_FOUND:Nomor anggota tidak ditemukan.');
            }

            $eligibility = $this->evaluateMemberEligibility($member->MemberNo);

            if (! $eligibility['eligible']) {
                throw new RuntimeException($eligibility['reasons'][0]['code'].':'.$eligibility['reasons'][0]['message']);
            }

            if (count($uniqueBarcodes) > $eligibility['member']['remaining_quota']) {
                throw new RuntimeException('QUOTA_EXCEEDED:Jumlah koleksi melebihi sisa kuota anggota.');
            }

            $collections = Collection::whereIn('NomorBarcode', $uniqueBarcodes)
                ->lockForUpdate()
                ->get()
                ->keyBy('NomorBarcode');

            foreach ($uniqueBarcodes as $barcode) {
                if (! $collections->has($barcode)) {
                    throw new RuntimeException("COLLECTION_NOT_FOUND:Barcode {$barcode} tidak ditemukan.");
                }
                $col = $collections->get($barcode);
                if ($col->QuarantinedAt !== null) {
                    throw new RuntimeException("COLLECTION_QUARANTINED:Koleksi {$barcode} sedang berada di karantina.");
                }
                if ($col->Status_id !== Collection::STATUS_AVAILABLE) {
                    throw new RuntimeException("COLLECTION_UNAVAILABLE:Koleksi {$barcode} sedang tidak tersedia.");
                }
            }

            $now = Carbon::now();
            $loanId = 'LN'.$now->format('YmdHis').str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT);

            $loan = CollectionLoan::create([
                'ID' => $loanId,
                'CollectionCount' => count($uniqueBarcodes),
                'LateCount' => 0,
                'ExtendCount' => 0,
                'LoanCount' => count($uniqueBarcodes),
                'ReturnCount' => 0,
                'Member_id' => $eligibility['member']['id'],
                'Branch_id' => 1,
                'CreateBy' => $userId,
            ]);

            $memberLoanDays = Member::loanDurationDaysFor($eligibility['member']['jenis_anggota_id'] ?? null);

            $items = [];
            foreach ($uniqueBarcodes as $barcode) {
                $col = $collections->get($barcode);
                $dueDate = $now->copy()->addDays($memberLoanDays);

                $item = CollectionLoanItem::create([
                    'CollectionLoan_id' => $loan->ID,
                    'LoanDate' => $now,
                    'DueDate' => $dueDate,
                    'LateDays' => 0,
                    'LoanStatus' => 'Loan',
                    'Collection_id' => $col->ID,
                    'member_id' => $eligibility['member']['id'],
                    'CreateBy' => $userId,
                ]);

                $col->update(['Status_id' => Collection::STATUS_LOANED]);

                $items[] = [
                    'loan_item_id' => $item->ID,
                    'barcode' => $col->NomorBarcode,
                    'title' => $col->Title,
                    'loan_duration_days' => $memberLoanDays,
                    'due_date' => $dueDate->format('Y-m-d'),
                ];
            }

            return [
                'loan_id' => $loan->ID,
                'member_no' => $eligibility['member']['member_no'],
                'member_name' => $eligibility['member']['fullname'],
                'loan_date' => $now->format('Y-m-d H:i:s'),
                'items' => $items,
            ];
        });
    }

    public function previewReturn(array $barcodes, ?string $returnDate = null): array
    {
        $today = $returnDate ? Carbon::parse($returnDate)->startOfDay() : Carbon::today();
        $results = [];

        foreach (array_values(array_unique($barcodes)) as $rawBarcode) {
            $barcode = trim($rawBarcode, "* \t\r\n");
            $collection = Collection::where('NomorBarcode', $barcode)->first();

            if (! $collection) {
                throw new RuntimeException("COLLECTION_NOT_FOUND:Barcode {$barcode} tidak ditemukan.");
            }

            $activeLoan = CollectionLoanItem::with('member')
                ->where('Collection_id', $collection->ID)
                ->where('LoanStatus', 'Loan')
                ->latest('ID')
                ->first();

            if (! $activeLoan) {
                throw new RuntimeException("NO_ACTIVE_LOAN:Koleksi {$barcode} tidak sedang dipinjam.");
            }

            $dueDate = Carbon::parse($activeLoan->DueDate)->startOfDay();
            $lateDays = $today->gt($dueDate) ? (int) $dueDate->diffInDays($today) : 0;
            $estimatedFine = $lateDays * self::FINE_PER_DAY;

            $results[] = [
                'loan_item_id' => $activeLoan->ID,
                'loan_id' => $activeLoan->CollectionLoan_id,
                'collection_id' => $collection->ID,
                'barcode' => $collection->NomorBarcode,
                'title' => $collection->Title,
                'member_id' => $activeLoan->member_id,
                'member_no' => $activeLoan->member?->MemberNo,
                'member_name' => $activeLoan->member?->Fullname,
                'loan_date' => $activeLoan->LoanDate?->format('Y-m-d'),
                'due_date' => $dueDate->format('Y-m-d'),
                'late_days' => $lateDays,
                'has_violation' => $lateDays > 0,
                'estimated_fine' => $estimatedFine,
            ];
        }

        return [
            'items' => $results,
            'total_items' => count($results),
            'total_violations' => count(array_filter($results, fn (array $r) => $r['has_violation'])),
            'total_estimated_fine' => array_sum(array_column($results, 'estimated_fine')),
        ];
    }

    public function commitReturn(array $itemsPayload, ?int $userId = null, ?string $returnDate = null): array
    {
        return DB::transaction(function () use ($itemsPayload, $userId, $returnDate) {
            $now = $returnDate ? Carbon::parse($returnDate)->setTimeFrom(Carbon::now()) : Carbon::now();
            $today = $returnDate ? Carbon::parse($returnDate)->startOfDay() : Carbon::today();
            $processed = [];

            foreach ($itemsPayload as $entry) {
                $barcode = trim($entry['barcode'], "* \t\r\n");
                $collection = Collection::where('NomorBarcode', $barcode)->lockForUpdate()->first();

                if (! $collection) {
                    throw new RuntimeException("COLLECTION_NOT_FOUND:Barcode {$barcode} tidak ditemukan.");
                }

                $loanItem = CollectionLoanItem::where('Collection_id', $collection->ID)
                    ->where('LoanStatus', 'Loan')
                    ->lockForUpdate()
                    ->latest('ID')
                    ->first();

                if (! $loanItem) {
                    throw new RuntimeException("NO_ACTIVE_LOAN:Koleksi {$barcode} tidak sedang dipinjam.");
                }

                $dueDate = Carbon::parse($loanItem->DueDate)->startOfDay();
                $lateDays = $today->gt($dueDate) ? (int) $dueDate->diffInDays($today) : 0;

                $loanItem->update([
                    'LoanStatus' => 'Return',
                    'ActualReturn' => $now,
                    'LateDays' => $lateDays,
                ]);

                $collection->update([
                    'Status_id' => Collection::STATUS_AVAILABLE,
                ]);

                CollectionLoan::where('ID', $loanItem->CollectionLoan_id)->increment('ReturnCount');
                if ($lateDays > 0) {
                    CollectionLoan::where('ID', $loanItem->CollectionLoan_id)->increment('LateCount');
                }

                $fineAmount = isset($entry['fine_amount'])
                    ? (float) $entry['fine_amount']
                    : ($lateDays * self::FINE_PER_DAY);
                $suspendDays = (int) ($entry['suspend_days'] ?? 0);
                $violationRecorded = false;

                if ($lateDays > 0 || $fineAmount > 0 || $suspendDays > 0) {
                    Pelanggaran::create([
                        'CollectionLoan_id' => $loanItem->CollectionLoan_id,
                        'CollectionLoanItem_id' => $loanItem->ID,
                        'JenisPelanggaran_id' => (int) ($entry['violation_type_id'] ?? 1),
                        'JumlahDenda' => $fineAmount,
                        'JumlahSuspend' => $suspendDays,
                        'Paid' => (bool) ($entry['paid'] ?? false),
                        'Notes' => $entry['notes'] ?? ($lateDays > 0 ? "Terlambat {$lateDays} hari" : null),
                        'Member_id' => $loanItem->member_id,
                        'Collection_id' => $collection->ID,
                        'CreateBy' => $userId,
                        'CreateDate' => $now,
                    ]);

                    if ($suspendDays > 0) {
                        $newSuspendUntil = $today->copy()->addDays($suspendDays);
                        $memberRecord = Member::where('ID', $loanItem->member_id)->lockForUpdate()->first();
                        if ($memberRecord && (! $memberRecord->SuspendUntil || $newSuspendUntil->gt(Carbon::parse($memberRecord->SuspendUntil)))) {
                            $memberRecord->update([
                                'SuspendUntil' => $newSuspendUntil->format('Y-m-d'),
                            ]);
                        }
                    }
                    $violationRecorded = true;
                }

                $processed[] = [
                    'loan_item_id' => $loanItem->ID,
                    'loan_id' => $loanItem->CollectionLoan_id,
                    'barcode' => $collection->NomorBarcode,
                    'title' => $collection->Title,
                    'late_days' => $lateDays,
                    'violation_recorded' => $violationRecorded,
                    'fine_amount' => $violationRecorded ? $fineAmount : 0,
                ];
            }

            return [
                'returned_at' => $now->format('Y-m-d H:i:s'),
                'items' => $processed,
                'total_returned' => count($processed),
            ];
        });
    }
}
