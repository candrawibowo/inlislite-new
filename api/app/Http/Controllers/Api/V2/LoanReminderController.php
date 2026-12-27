<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Mail\BookReturnReminderMail;
use App\Models\CollectionLoanItem;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class LoanReminderController extends Controller
{
    private const MAX_SUMMARY_ITEMS = 50;

    public function dueSummary(Request $request): JsonResponse
    {
        $days = min(max((int) $request->integer('days', 2), 0), 30);
        $today = Carbon::today();
        $startOfToday = $today->copy()->startOfDay();
        $cutoff = $today->copy()->addDays($days)->endOfDay();

        $overdueCount = CollectionLoanItem::query()
            ->where('LoanStatus', 'Loan')
            ->whereNotNull('DueDate')
            ->where('DueDate', '<', $startOfToday)
            ->count();

        $approachingCount = CollectionLoanItem::query()
            ->where('LoanStatus', 'Loan')
            ->whereNotNull('DueDate')
            ->whereBetween('DueDate', [$startOfToday, $cutoff])
            ->count();

        $loanItems = CollectionLoanItem::query()
            ->select([
                'ID',
                'CollectionLoan_id',
                'LoanDate',
                'DueDate',
                'LoanStatus',
                'Collection_id',
                'member_id',
            ])
            ->with([
                'member:ID,MemberNo,Fullname,Email',
                'collection:ID,NomorBarcode,Title',
            ])
            ->where('LoanStatus', 'Loan')
            ->whereNotNull('DueDate')
            ->where('DueDate', '<=', $cutoff)
            ->orderBy('DueDate')
            ->orderBy('ID')
            ->limit(self::MAX_SUMMARY_ITEMS)
            ->get();

        $items = $loanItems->map(function (CollectionLoanItem $item) use ($today) {
            $formatted = BookReturnReminderMail::formatLoanItem($item, $today);
            $email = trim((string) ($item->member?->Email ?? ''));

            return array_merge($formatted, [
                'member_id' => $item->member_id ? (int) $item->member_id : null,
                'member_no' => $item->member?->MemberNo,
                'member_name' => $item->member?->Fullname,
                'member_email' => $email !== '' ? $email : null,
                'has_email' => $email !== '' && (bool) filter_var($email, FILTER_VALIDATE_EMAIL),
                'estimated_fine' => $formatted['is_overdue'] ? $formatted['days_remaining_or_late'] * 1000 : 0,
            ]);
        })->values()->all();

        return ApiResponse::success([
            'approaching_count' => $approachingCount,
            'overdue_count' => $overdueCount,
            'total_count' => $approachingCount + $overdueCount,
            'items' => $items,
        ]);
    }

    public function sendReminders(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'days' => ['nullable', 'integer', 'min:1', 'max:14'],
            'loan_item_ids' => ['nullable', 'array', 'max:100'],
            'loan_item_ids.*' => ['integer', 'min:1'],
            'preview_only' => ['nullable', 'boolean'],
        ]);

        $days = (int) ($validated['days'] ?? 2);
        $loanItemIds = $validated['loan_item_ids'] ?? null;
        $previewOnly = (bool) ($validated['preview_only'] ?? false);

        $today = Carbon::today();
        $cutoff = $today->copy()->addDays($days)->endOfDay();

        $query = CollectionLoanItem::query()
            ->select([
                'ID',
                'CollectionLoan_id',
                'LoanDate',
                'DueDate',
                'LoanStatus',
                'Collection_id',
                'member_id',
            ])
            ->with([
                'member:ID,MemberNo,Fullname,Email',
                'collection:ID,NomorBarcode,Title',
            ])
            ->where('LoanStatus', 'Loan')
            ->whereNotNull('DueDate')
            ->orderBy('DueDate');

        if (is_array($loanItemIds) && count($loanItemIds) > 0) {
            $query->whereIn('ID', $loanItemIds);
        } else {
            $query->where('DueDate', '<=', $cutoff);
        }

        $loanItems = $query->get();
        $groupedByMember = $loanItems->groupBy('member_id');

        $sentCount = 0;
        $skippedNoEmail = 0;
        $failedCount = 0;

        foreach ($groupedByMember as $memberId => $memberItems) {
            $member = $memberItems->first()?->member;
            $email = trim((string) ($member?->Email ?? ''));

            if (! $member || $email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $skippedNoEmail++;
                continue;
            }

            $formattedItems = $memberItems
                ->map(fn (CollectionLoanItem $item) => BookReturnReminderMail::formatLoanItem($item, $today))
                ->values()
                ->all();

            $hasOverdue = collect($formattedItems)->contains(fn (array $item) => $item['is_overdue'] === true);
            $reminderType = $hasOverdue
                ? BookReturnReminderMail::REMINDER_OVERDUE
                : BookReturnReminderMail::REMINDER_APPROACHING;

            $memberName = (string) ($member->Fullname ?: 'Anggota Perpustakaan');
            $memberNo = (string) ($member->MemberNo ?: '-');

            if ($previewOnly) {
                continue;
            }

            try {
                Mail::to($email)->send(new BookReturnReminderMail(
                    memberName: $memberName,
                    memberNo: $memberNo,
                    items: $formattedItems,
                    reminderType: $reminderType,
                ));
                $sentCount++;
            } catch (Throwable $e) {
                $failedCount++;
                Log::warning('Gagal mengirim email pengingat pengembalian buku.', [
                    'member_id' => $memberId,
                    'member_no' => $memberNo,
                    'email' => $email,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $message = $previewOnly
            ? 'Pratinjau pengingat pengembalian berhasil disiapkan.'
            : 'Proses pengiriman email pengingat selesai.';

        return ApiResponse::success([
            'sent_count' => $sentCount,
            'skipped_no_email' => $skippedNoEmail,
            'failed_count' => $failedCount,
            'preview_only' => $previewOnly,
        ], $message);
    }
}
