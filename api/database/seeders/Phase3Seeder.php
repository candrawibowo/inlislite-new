<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use App\Models\Collection;
use App\Models\CollectionBooking;
use App\Models\DepositTransaction;
use App\Models\Locker;
use App\Models\Member;
use App\Models\StockOpname;
use App\Models\Survey;
use App\Models\SurveyResponse;
use Illuminate\Database\Seeder;

class Phase3Seeder extends Seeder
{
    public function run(): void
    {
        // Lockers L-01 .. L-08
        for ($i = 1; $i <= 8; $i++) {
            $code = 'L-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            Locker::updateOrCreate(
                ['Code' => $code],
                ['Name' => "Loker Penitipan {$code}", 'Status' => 'AVAILABLE']
            );
        }

        // Sample Deposit UU No. 4/1990
        DepositTransaction::updateOrCreate(
            ['LetterNo' => 'DEP/2026/0001'],
            [
                'ThankYouLetterNo' => 'STK/2026/0001',
                'PublisherName' => 'Perpusnas Press',
                'Title' => 'Transformasi Digital Perpustakaan Indonesia',
                'Author' => 'Tim Penulis Nasional',
                'ISBN' => '978-623-313-901-4',
                'DepositType' => 'KARYA_CETAK',
                'Copies' => 2,
                'ReceivedAt' => now()->subDays(2),
                'Notes' => 'Serah simpan wajib karya cetak UU No. 4/1990',
            ]
        );

        // Survey & Responses
        $survey = Survey::updateOrCreate(
            ['Title' => 'Survei Kepuasan Layanan Perpustakaan 2026'],
            [
                'Description' => 'Evaluasi kualitas layanan sirkulasi, ruang baca, dan koleksi digital.',
                'IsActive' => true,
                'CreateDate' => now()->subDays(14),
            ]
        );

        if ($survey->responses()->count() === 0) {
            SurveyResponse::create(['Survey_id' => $survey->ID, 'RespondentName' => 'Siti Rahmawati', 'Rating' => 5, 'Comment' => 'Proses peminjaman baru sangat cepat!', 'CreateDate' => now()->subDays(3)]);
            SurveyResponse::create(['Survey_id' => $survey->ID, 'RespondentName' => 'Budi Santoso', 'Rating' => 4, 'Comment' => 'Koleksi IT sangat membantu, semoga ditambah.', 'CreateDate' => now()->subDays(1)]);
        }

        // Consolidated Settings
        $settings = [
            ['Group' => 'umum', 'Key' => 'library_name', 'Value' => 'Perpustakaan Nasional Demo (INLISLite New)', 'Label' => 'Nama Perpustakaan'],
            ['Group' => 'umum', 'Key' => 'library_address', 'Value' => 'Jl. Medan Merdeka Selatan No. 11, Jakarta', 'Label' => 'Alamat Perpustakaan'],
            ['Group' => 'sirkulasi', 'Key' => 'fine_per_day', 'Value' => '1000', 'Label' => 'Tarif Denda per Hari (Rp)'],
            ['Group' => 'sirkulasi', 'Key' => 'default_loan_days', 'Value' => '7', 'Label' => 'Durasi Peminjaman Default (Hari)'],
            ['Group' => 'sirkulasi', 'Key' => 'max_renewal_days', 'Value' => '7', 'Label' => 'Durasi Perpanjangan (Hari)'],
            ['Group' => 'katalog', 'Key' => 'marc_standard', 'Value' => 'MARC21 / RDA', 'Label' => 'Standar Metadata Katalog'],
            ['Group' => 'opac', 'Key' => 'opac_booking_hours', 'Value' => '48', 'Label' => 'Batas Masa Booking OPAC (Jam)'],
        ];

        foreach ($settings as $s) {
            AppSetting::updateOrCreate(
                ['Key' => $s['Key']],
                array_merge($s, ['UpdateDate' => now()])
            );
        }

        // Seed 1 Pending Booking (Deepening Phase 1)
        $siti = Member::where('MemberNo', 'MBR20260001')->first();
        $colB5 = Collection::where('NomorBarcode', 'B0005')->first();
        if ($siti && $colB5 && ! CollectionBooking::where('Collection_id', $colB5->ID)->where('Status', 'PENDING')->exists()) {
            CollectionBooking::create([
                'Member_id' => $siti->ID,
                'Collection_id' => $colB5->ID,
                'BookedAt' => now()->subHours(4),
                'ExpiresAt' => now()->addHours(44),
                'Status' => 'PENDING',
            ]);
        }

        // Seed 1 Open Stock Opname Session
        StockOpname::updateOrCreate(
            ['SessionCode' => 'SO-2026-Q4'],
            [
                'Name' => 'Stock Opname Triwulan IV 2026',
                'StartedAt' => now()->subDay(),
                'Status' => 'OPEN',
            ]
        );
    }
}
