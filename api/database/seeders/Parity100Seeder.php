<?php

namespace Database\Seeders;

use App\Models\Collection;
use App\Models\CollectionLoan;
use App\Models\CollectionLoanItem;
use App\Models\CollectionTransfer;
use App\Models\MasterReference;
use App\Models\Member;
use App\Models\MemberGuest;
use App\Models\SearchHistory;
use App\Models\SmsLog;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class Parity100Seeder extends Seeder
{
    public function run(): void
    {
        $masters = [
            // Sirkulasi & Hari Libur
            ['category' => 'holidays', 'code' => 'HOL-2026-1225', 'name' => 'Hari Raya Natal', 'meta' => ['date' => '2026-12-25']],
            ['category' => 'holidays', 'code' => 'HOL-2027-0101', 'name' => 'Tahun Baru Masehi', 'meta' => ['date' => '2027-01-01']],
            ['category' => 'loan_rules', 'code' => 'RULE-BUKU', 'name' => 'Buku Umum', 'meta' => ['max_days' => 7, 'fine_per_day' => 1000, 'max_items' => 3]],
            ['category' => 'loan_rules', 'code' => 'RULE-REF', 'name' => 'Koleksi Referensi (Baca di Tempat)', 'meta' => ['max_days' => 0, 'fine_per_day' => 0, 'max_items' => 0]],
            ['category' => 'fine_types', 'code' => 'FINE-LATE', 'name' => 'Denda Keterlambatan Harian', 'meta' => ['amount' => 1000]],
            ['category' => 'fine_types', 'code' => 'FINE-DAMAGE', 'name' => 'Ganti Rugi Kerusakan Koleksi', 'meta' => ['amount' => 25000]],
            // Lokasi & Jam Buka
            ['category' => 'locations', 'code' => 'LOC-MAIN', 'name' => 'Ruang Layanan Utama Lt. 1', 'meta' => ['branch' => 'Pusat']],
            ['category' => 'locations', 'code' => 'LOC-REF', 'name' => 'Ruang Referensi & Deposit Lt. 2', 'meta' => ['branch' => 'Pusat']],
            ['category' => 'opening_hours', 'code' => 'OPEN-WEEKDAY', 'name' => 'Senin – Jumat', 'meta' => ['open' => '08:00', 'close' => '16:30']],
            ['category' => 'opening_hours', 'code' => 'OPEN-WEEKEND', 'name' => 'Sabtu – Minggu', 'meta' => ['open' => '09:00', 'close' => '15:00']],
            // Akuisisi & Katalog
            ['category' => 'partners', 'code' => 'SUP-GPU', 'name' => 'Gramedia Pustaka Utama', 'meta' => ['phone' => '021-53650110']],
            ['category' => 'partners', 'code' => 'SUP-PERPUS', 'name' => 'Perpusnas Press', 'meta' => ['phone' => '021-3154863']],
            ['category' => 'currencies', 'code' => 'IDR', 'name' => 'Rupiah Indonesia', 'meta' => ['symbol' => 'Rp']],
            ['category' => 'currencies', 'code' => 'USD', 'name' => 'US Dollar', 'meta' => ['symbol' => '$']],
            ['category' => 'collection_sources', 'code' => 'SRC-BUY', 'name' => 'Pembelian Anggaran', 'meta' => []],
            ['category' => 'collection_sources', 'code' => 'SRC-GIFT', 'name' => 'Hadiah / Hibah', 'meta' => []],
            ['category' => 'collection_categories', 'code' => 'CAT-MONO', 'name' => 'Monograf / Buku Cetak', 'meta' => []],
            ['category' => 'collection_categories', 'code' => 'CAT-DIGI', 'name' => 'Koleksi Digital (eBook)', 'meta' => []],
            // Keanggotaan & Akademik & Demografi & Deposit
            ['category' => 'member_types', 'code' => 'MBR-UMUM', 'name' => 'Umum', 'meta' => ['fee' => 0, 'validity_months' => 12, 'loan_duration_days' => 3]],
            ['category' => 'member_types', 'code' => 'MBR-MHS', 'name' => 'Mahasiswa/Pelajar', 'meta' => ['fee' => 0, 'validity_months' => 12, 'loan_duration_days' => 3]],
            ['category' => 'member_types', 'code' => 'MBR-PPKS', 'name' => 'Staff/Karyawan Kantor PPKS', 'meta' => ['fee' => 0, 'validity_months' => 12, 'loan_duration_days' => 14]],
            ['category' => 'academic_units', 'code' => 'FAK-ILKOM', 'name' => 'Fakultas Ilmu Komputer', 'meta' => ['type' => 'Fakultas']],
            ['category' => 'academic_units', 'code' => 'FAK-FIB', 'name' => 'Fakultas Ilmu Budaya', 'meta' => ['type' => 'Fakultas']],
            ['category' => 'demographics', 'code' => 'ID-KTP', 'name' => 'KTP / NIK', 'meta' => ['group' => 'Jenis Identitas']],
            ['category' => 'demographics', 'code' => 'JOB-MHS', 'name' => 'Mahasiswa / Peneliti', 'meta' => ['group' => 'Pekerjaan']],
            ['category' => 'deposit_regions', 'code' => 'DEP-DKI', 'name' => 'DKI Jakarta (31)', 'meta' => ['province_code' => '31']],
        ];

        foreach ($masters as $m) {
            MasterReference::updateOrCreate(
                ['category' => $m['category'], 'code' => $m['code']],
                ['name' => $m['name'], 'meta' => $m['meta'], 'is_active' => true]
            );
        }

        $colB3 = Collection::where('NomorBarcode', 'B0003')->first();
        if ($colB3 && CollectionTransfer::count() === 0) {
            CollectionTransfer::create([
                'TransferCode' => 'TRF-2026-0001',
                'Collection_id' => $colB3->ID,
                'FromLocation' => 'Ruang Layanan Utama Lt. 1',
                'ToLocation' => 'Ruang Referensi & Deposit Lt. 2',
                'Status' => 'IN_TRANSIT',
                'SentBy' => 'Pustakawan Admin',
                'SentAt' => now()->subHours(3),
                'Notes' => 'Pemindahan ke rak referensi ilmu perpustakaan',
            ]);
        }

        if (SearchHistory::count() === 0) {
            SearchHistory::create(['Channel' => 'OPAC', 'SearchMode' => 'SIMPLE', 'QueryText' => 'Clean Architecture', 'ResultCount' => 1, 'IpAddress' => '127.0.0.1', 'SearchedAt' => now()->subHours(5)]);
            SearchHistory::create(['Channel' => 'OPAC', 'SearchMode' => 'ADVANCED', 'QueryText' => 'Subjek: Perpustakaan Digital', 'ResultCount' => 2, 'IpAddress' => '127.0.0.1', 'SearchedAt' => now()->subHours(2)]);
            SearchHistory::create(['Channel' => 'LKD', 'SearchMode' => 'BROWSE', 'QueryText' => 'PDF Manajemen Koleksi', 'ResultCount' => 1, 'IpAddress' => '127.0.0.1', 'SearchedAt' => now()->subHour()]);
        }

        if (SmsLog::count() === 0) {
            SmsLog::create([
                'RecipientPhone' => '081234567802',
                'MemberNo' => 'MBR20260002',
                'Category' => 'JATUH_TEMPO',
                'Message' => 'Pengingat: Koleksi B0004 telah melewati jatuh tempo pengembalian. Mohon segera dikembalikan.',
                'Status' => 'SENT',
                'SentAt' => now()->subDay(),
            ]);
        }

        // Seed 7-day sample returned loans & guests so dashboard trend chart is immediately rich
        $siti = Member::where('MemberNo', 'MBR20260001')->first();
        $colB1 = Collection::where('NomorBarcode', 'B0001')->first();
        if ($siti && $colB1 && CollectionLoanItem::where('LoanStatus', 'Return')->count() === 0) {
            foreach ([5, 4, 3, 2, 1] as $daysAgo) {
                $loanId = 'LN-HIST-'.now()->subDays($daysAgo)->format('Ymd');
                CollectionLoan::updateOrCreate(
                    ['ID' => $loanId],
                    [
                        'CollectionCount' => 1,
                        'LoanCount' => 1,
                        'ReturnCount' => 1,
                        'Member_id' => $siti->ID,
                        'Branch_id' => 1,
                    ]
                );
                CollectionLoanItem::create([
                    'CollectionLoan_id' => $loanId,
                    'LoanDate' => Carbon::today()->subDays($daysAgo)->addHours(10),
                    'DueDate' => Carbon::today()->subDays($daysAgo)->addDays(7),
                    'ActualReturn' => Carbon::today()->subDays(max(0, $daysAgo - 1))->addHours(14),
                    'LateDays' => 0,
                    'LoanStatus' => 'Return',
                    'Collection_id' => $colB1->ID,
                    'member_id' => $siti->ID,
                ]);
            }
        }

        if (MemberGuest::count() <= 2) {
            foreach ([6, 5, 4, 3, 2, 1] as $daysAgo) {
                for ($k = 0; $k < (2 + ($daysAgo % 3)); $k++) {
                    MemberGuest::create([
                        'MemberNo' => $k === 0 ? 'MBR20260001' : null,
                        'VisitorName' => $k === 0 ? 'Siti Rahmawati' : "Pengunjung H-{$daysAgo} #{$k}",
                        'VisitorType' => $k === 0 ? 'ANGGOTA' : 'UMUM',
                        'Purpose' => 'Membaca & Riset',
                        'Location' => 'Ruang Layanan Utama',
                        'VisitedAt' => Carbon::today()->subDays($daysAgo)->addHours(9 + $k),
                    ]);
                }
            }
        }
    }
}
