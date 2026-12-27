<?php

namespace App\Mail;

use App\Models\CollectionLoanItem;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookReturnReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public const REMINDER_APPROACHING = 'approaching';
    public const REMINDER_OVERDUE = 'overdue';

    public string $reminderType;

    /**
     * @param  array<int, array{
     *     title: string,
     *     barcode: string,
     *     loan_date: string|null,
     *     due_date: string|null,
     *     days_remaining_or_late: int,
     *     is_overdue: bool
     * }>  $items
     */
    public function __construct(
        public string $memberName,
        public string $memberNo,
        public array $items,
        string $reminderType = self::REMINDER_APPROACHING,
    ) {
        $this->reminderType = in_array($reminderType, [self::REMINDER_APPROACHING, self::REMINDER_OVERDUE], true)
            ? $reminderType
            : self::REMINDER_APPROACHING;
    }

    public function envelope(): Envelope
    {
        $subject = $this->reminderType === self::REMINDER_OVERDUE
            ? 'Pengingat Keterlambatan Pengembalian Koleksi — Perpustakaan PPKS'
            : 'Pengingat Batas Waktu Pengembalian Koleksi — Perpustakaan PPKS';

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.book-return-reminder',
            with: [
                'memberName' => $this->memberName,
                'memberNo' => $this->memberNo,
                'items' => $this->items,
                'reminderType' => $this->reminderType,
                'finePerDay' => 1000,
            ],
        );
    }

    /**
     * Format a loan item record into the normalized reminder item structure.
     *
     * @return array{
     *     loan_item_id: int,
     *     loan_id: string,
     *     title: string,
     *     barcode: string,
     *     loan_date: string|null,
     *     due_date: string|null,
     *     days_remaining_or_late: int,
     *     is_overdue: bool
     * }
     */
    public static function formatLoanItem(CollectionLoanItem $item, ?Carbon $referenceDate = null): array
    {
        $today = ($referenceDate ?? Carbon::today())->copy()->startOfDay();
        $dueDate = $item->DueDate ? Carbon::parse($item->DueDate)->startOfDay() : null;
        $isOverdue = $dueDate !== null && $today->gt($dueDate);
        $daysRemainingOrLate = $dueDate !== null
            ? (int) abs($today->diffInDays($dueDate))
            : 0;

        return [
            'loan_item_id' => (int) $item->ID,
            'loan_id' => (string) $item->CollectionLoan_id,
            'title' => (string) ($item->collection?->Title ?: 'Koleksi Tanpa Judul'),
            'barcode' => (string) ($item->collection?->NomorBarcode ?: '-'),
            'loan_date' => $item->LoanDate?->format('Y-m-d'),
            'due_date' => $item->DueDate?->format('Y-m-d'),
            'days_remaining_or_late' => $daysRemainingOrLate,
            'is_overdue' => $isOverdue,
        ];
    }
}
