<?php

namespace App\Console\Commands;

use App\Mail\BookReturnReminderMail;
use App\Models\CollectionLoanItem;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendBookReturnReminders extends Command
{
    protected $signature = 'loans:send-reminders
                            {--days=2 : Batas hari ke depan untuk pengingat mendekati jatuh tempo}
                            {--dry-run : Simulasikan pengiriman tanpa benar-benar mengirim email}';

    protected $description = 'Mengirim email pengingat pengembalian buku untuk pinjaman aktif yang terlambat atau mendekati jatuh tempo';

    public function handle(): int
    {
        $days = max(0, (int) $this->option('days'));
        $dryRun = (bool) $this->option('dry-run');
        $today = Carbon::today();
        $cutoff = $today->copy()->addDays($days)->endOfDay();

        $this->info(sprintf(
            'Memeriksa pinjaman aktif hingga %s (H+%d)%s...',
            $cutoff->format('Y-m-d'),
            $days,
            $dryRun ? ' [DRY-RUN]' : '',
        ));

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
            ->get();

        if ($loanItems->isEmpty()) {
            $this->info('Tidak ada pinjaman aktif yang mendekati jatuh tempo atau terlambat.');

            return self::SUCCESS;
        }

        $groupedByMember = $loanItems->groupBy('member_id');

        $sentCount = 0;
        $skippedNoEmail = 0;
        $failedCount = 0;
        $previewRows = [];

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

            if ($dryRun) {
                $previewRows[] = [
                    $memberNo,
                    $memberName,
                    $email,
                    (string) count($formattedItems),
                    $reminderType,
                ];
                $sentCount++;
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
                Log::warning('Gagal mengirim email pengingat pengembalian via Artisan.', [
                    'member_id' => $memberId,
                    'member_no' => $memberNo,
                    'email' => $email,
                    'error' => $e->getMessage(),
                ]);
                $this->warn("Gagal mengirim ke {$memberNo} ({$email}): {$e->getMessage()}");
            }
        }

        if ($dryRun && count($previewRows) > 0) {
            $this->table(
                ['No Anggota', 'Nama', 'Email', 'Jumlah Koleksi', 'Tipe Pengingat'],
                $previewRows,
            );
        }

        $this->newLine();
        $this->table(
            ['Metrik', 'Jumlah'],
            [
                ['Total Item Terdeteksi', (string) $loanItems->count()],
                ['Total Anggota Terkait', (string) $groupedByMember->count()],
                [$dryRun ? 'Akan Dikirim (Dry-Run)' : 'Berhasil Dikirim', (string) $sentCount],
                ['Dilewati (Tanpa Email Valid)', (string) $skippedNoEmail],
                ['Gagal Dikirim', (string) $failedCount],
            ],
        );

        return self::SUCCESS;
    }
}
