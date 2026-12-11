<?php

namespace Database\Seeders;

use App\Models\AcquisitionProposal;
use App\Models\Catalog;
use App\Models\CatalogArticle;
use App\Models\CatalogFile;
use App\Models\Collection;
use App\Models\CollectionBooking;
use App\Models\CollectionLoan;
use App\Models\CollectionLoanItem;
use App\Models\CollectionTransfer;
use App\Models\Member;
use App\Models\MemberDonation;
use App\Models\ReadOnLocation;
use App\Models\SearchHistory;
use App\Models\SerialCardex;
use App\Models\SmsLog;
use App\Models\StockOpname;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DummyData20Seeder extends Seeder
{
    public function run(): void
    {
        $today = Carbon::today();
        $admin = User::first();
        $catalogs = Catalog::orderBy('ID')->get();
        $collections = Collection::orderBy('ID')->get();

        // 1. Members -> minimal 24 data
        for ($i = 5; $i <= 24; $i++) {
            $num = str_pad((string) $i, 4, '0', STR_PAD_LEFT);
            $memberNo = 'MBR2026'.$num;
            Member::updateOrCreate(
                ['MemberNo' => $memberNo],
                [
                    'Fullname' => "Anggota Perpustakaan #{$i}",
                    'IdentityNo' => '317401'.str_pad((string) (1000000000 + $i), 10, '0', STR_PAD_LEFT),
                    'Email' => "anggota{$i}@example.com",
                    'Phone' => '08123456'.str_pad((string) (7800 + $i), 4, '0', STR_PAD_LEFT),
                    'Address' => "Jl. Literasi Nasional No. {$i}, Jakarta",
                    'StatusAnggota_id' => $i % 9 === 0 ? Member::STATUS_SUSPENDED : Member::STATUS_ACTIVE,
                    'RegisterDate' => $today->copy()->subDays(15 + $i * 5)->format('Y-m-d'),
                    'EndDate' => $today->copy()->addMonths(6 + ($i % 6))->format('Y-m-d'),
                    'MaxLoanQuota' => 3,
                ]
            );
        }
        $members = Member::orderBy('ID')->get();

        // 2. Acquisition Proposals -> minimal 22 data
        $proposalStatuses = [
            AcquisitionProposal::STATUS_PENDING,
            AcquisitionProposal::STATUS_APPROVED,
            AcquisitionProposal::STATUS_ACQUIRED,
            AcquisitionProposal::STATUS_REJECTED,
        ];
        for ($i = 1; $i <= 22; $i++) {
            AcquisitionProposal::updateOrCreate(
                ['Title' => "Usulan Pengadaan Referensi Publik #{$i}"],
                [
                    'Author' => "Penulis Referensi {$i}",
                    'Publisher' => 'Pustaka Nasional',
                    'PublishYear' => (string) (2021 + ($i % 5)),
                    'ISBN' => '978-602-500-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT).'-1',
                    'ProposedBy' => $i % 2 === 0 ? 'Unit Layanan Referensi' : 'Pemustaka Aktif',
                    'CopiesRequested' => ($i % 4) + 1,
                    'Status' => $proposalStatuses[$i % count($proposalStatuses)],
                    'Notes' => "Usulan pengadaan koleksi prioritas #{$i}.",
                ]
            );
        }

        // 3. Serial Cardex -> minimal 22 data
        for ($i = 1; $i <= 22; $i++) {
            SerialCardex::updateOrCreate(
                ['SerialTitle' => 'Jurnal Perpustakaan & Informasi', 'IssueNumber' => "No. {$i}"],
                [
                    'ISSN' => '2549-8800',
                    'Volume' => 'Vol. '.((int) (($i - 1) / 4) + 1),
                    'PublishDate' => $today->copy()->subMonths($i)->format('Y-m-d'),
                    'ReceivedAt' => $today->copy()->subMonths($i)->addDays(3),
                    'IsBound' => $i <= 10,
                    'BindingCode' => $i <= 10 ? 'JILID-2026-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT) : null,
                ]
            );
        }

        // 4. Catalog Articles -> minimal 22 data
        for ($i = 1; $i <= 22; $i++) {
            $cat = $catalogs->get($i % max(1, $catalogs->count()));
            CatalogArticle::updateOrCreate(
                ['Title' => "Artikel Kajian Literasi Digital #{$i}"],
                [
                    'Catalog_id' => $cat?->ID,
                    'Author' => "Peneliti Literasi {$i}",
                    'Subject' => 'Literasi Informasi',
                    'Pages' => ($i * 5).'–'.($i * 5 + 12),
                    'PublishYear' => (string) (2022 + ($i % 4)),
                    'Abstract' => "Ringkasan kajian ilmiah mengenai pengelolaan koleksi dan layanan perpustakaan modern seri #{$i}.",
                ]
            );
        }

        // 5. Member Donations -> minimal 22 data
        for ($i = 1; $i <= 22; $i++) {
            $m = $members->get($i % max(1, $members->count()));
            MemberDonation::updateOrCreate(
                ['ItemTitle' => "Koleksi Sumbangan Masyarakat #{$i}"],
                [
                    'MemberNo' => $m?->MemberNo,
                    'DonorName' => $m?->Fullname ?? "Donatur {$i}",
                    'Quantity' => ($i % 3) + 1,
                    'Notes' => 'Hibah koleksi bacaan umum.',
                    'DonatedAt' => $today->copy()->subDays($i * 2)->format('Y-m-d'),
                ]
            );
        }

        // 6. Collection Loan Items (riwayat pinjam-kembali selesai pada B0010-B0031 agar tidak ganggu B0001..B0005) -> minimal 22 data
        for ($i = 10; $i <= 29; $i++) {
            $barcode = 'B'.str_pad((string) $i, 4, '0', STR_PAD_LEFT);
            $col = Collection::where('NomorBarcode', $barcode)->first();
            $m = $members->get($i % max(1, $members->count()));
            if (! $col || ! $m) {
                continue;
            }
            $loanId = 'LN2026HIST'.str_pad((string) $i, 4, '0', STR_PAD_LEFT);
            CollectionLoan::updateOrCreate(
                ['ID' => $loanId],
                [
                    'CollectionCount' => 1,
                    'LoanCount' => 1,
                    'ReturnCount' => 1,
                    'Member_id' => $m->ID,
                    'Branch_id' => 1,
                    'CreateBy' => $admin?->id,
                ]
            );
            if (! CollectionLoanItem::where('CollectionLoan_id', $loanId)->exists()) {
                CollectionLoanItem::create([
                    'CollectionLoan_id' => $loanId,
                    'LoanDate' => $today->copy()->subDays(20 + $i),
                    'DueDate' => $today->copy()->subDays(13 + $i),
                    'ActualReturn' => $today->copy()->subDays(14 + $i),
                    'LateDays' => 0,
                    'LoanStatus' => 'Returned',
                    'Collection_id' => $col->ID,
                    'member_id' => $m->ID,
                    'CreateBy' => $admin?->id,
                ]);
            }
        }

        // 7. Collection Bookings -> minimal 22 data
        for ($i = 1; $i <= 22; $i++) {
            $m = $members->get($i % max(1, $members->count()));
            $col = Collection::where('NomorBarcode', 'B'.str_pad((string) (10 + ($i % 20)), 4, '0', STR_PAD_LEFT))->first()
                ?? $collections->last();
            if (! $m || ! $col) {
                continue;
            }
            if (CollectionBooking::count() < 22) {
                CollectionBooking::create([
                    'Member_id' => $m->ID,
                    'Collection_id' => $col->ID,
                    'Status' => $i % 3 === 0 ? 'FULFILLED' : ($i % 4 === 0 ? 'CANCELLED' : 'PENDING'),
                    'BookedAt' => $today->copy()->subDays($i),
                    'ExpiresAt' => $today->copy()->addDays(2),
                ]);
            }
        }

        // 8. Stock Opname Sessions -> minimal 20 data
        for ($i = 1; $i <= 20; $i++) {
            StockOpname::updateOrCreate(
                ['SessionCode' => 'OPNAME-2026-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT)],
                [
                    'Name' => "Stock Opname Rak Layanan #{$i}",
                    'Status' => $i <= 15 ? 'CLOSED' : 'OPEN',
                    'StartedAt' => $today->copy()->subDays($i * 3),
                    'CompletedAt' => $i <= 15 ? $today->copy()->subDays($i * 3 - 1) : null,
                ]
            );
        }

        // 9. Read On Location -> minimal 22 data
        for ($i = 1; $i <= 22; $i++) {
            $col = Collection::where('NomorBarcode', 'B'.str_pad((string) (10 + ($i % 20)), 4, '0', STR_PAD_LEFT))->first();
            $m = $members->get($i % max(1, $members->count()));
            if (! $col) {
                continue;
            }
            if (ReadOnLocation::count() < 22) {
                ReadOnLocation::create([
                    'Collection_id' => $col->ID,
                    'MemberNo' => $m?->MemberNo,
                    'LocationName' => $i % 2 === 0 ? 'Ruang Baca Umum' : 'Ruang Referensi',
                    'ReadAt' => $today->copy()->subDays($i)->setTime(10, $i % 50),
                    'ReturnedAt' => $i <= 18 ? $today->copy()->subDays($i)->setTime(12, $i % 50) : null,
                ]);
            }
        }

        // 10. Catalog Files (Layanan Koleksi Digital) -> minimal 22 data
        for ($i = 1; $i <= 22; $i++) {
            $cat = $catalogs->get($i % max(1, $catalogs->count()));
            if (! $cat) {
                continue;
            }
            CatalogFile::updateOrCreate(
                ['FileName' => "dokumen-digital-perpustakaan-{$i}.pdf"],
                [
                    'Catalog_id' => $cat->ID,
                    'FileURL' => "/storage/digital/dokumen-digital-perpustakaan-{$i}.pdf",
                    'FileType' => 'PDF',
                    'FileSize' => 1024000 + ($i * 45000),
                    'IsPublish' => $i % 5 !== 0,
                    'CreateDate' => $today->copy()->subDays($i),
                ]
            );
        }

        // 11. Search Histories (OPAC & LKD masing-masing minimal 22 data)
        $keywords = ['arsitektur', 'perpustakaan', 'basis data', 'literasi', 'sejarah', 'marc21', 'manajemen', 'hukum', 'ekonomi', 'sastra', 'pendidikan'];
        for ($i = 1; $i <= 22; $i++) {
            $kw = $keywords[$i % count($keywords)]." #{$i}";
            SearchHistory::updateOrCreate(
                ['Channel' => 'OPAC', 'QueryText' => $kw],
                [
                    'SearchMode' => $i % 3 === 0 ? 'PENGARANG' : 'JUDUL',
                    'ResultCount' => ($i % 12) + 1,
                    'IpAddress' => '127.0.0.1',
                    'SearchedAt' => $today->copy()->subHours($i * 2),
                ]
            );
            SearchHistory::updateOrCreate(
                ['Channel' => 'LKD', 'QueryText' => 'ebook '.$kw],
                [
                    'SearchMode' => 'DIGITAL',
                    'ResultCount' => ($i % 8) + 1,
                    'IpAddress' => '127.0.0.1',
                    'SearchedAt' => $today->copy()->subHours($i * 3),
                ]
            );
        }

        // 12. Collection Transfers (Mutasi) -> minimal 22 data
        for ($i = 1; $i <= 22; $i++) {
            $col = Collection::where('NomorBarcode', 'B'.str_pad((string) (10 + ($i % 20)), 4, '0', STR_PAD_LEFT))->first();
            if (! $col) {
                continue;
            }
            CollectionTransfer::updateOrCreate(
                ['TransferCode' => 'MUT-2026-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT)],
                [
                    'Collection_id' => $col->ID,
                    'FromLocation' => 'Pusat — Ruang Layanan Utama',
                    'ToLocation' => $i % 2 === 0 ? 'Cabang Timur — Ruang Baca' : 'Cabang Barat — Ruang Referensi',
                    'Status' => $i <= 14 ? 'RECEIVED' : 'IN_TRANSIT',
                    'SentBy' => $admin?->name ?? 'Pustakawan Admin',
                    'ReceivedBy' => $i <= 14 ? 'Petugas Cabang' : null,
                    'SentAt' => $today->copy()->subDays($i),
                    'ReceivedAt' => $i <= 14 ? $today->copy()->subDays(max(0, $i - 1)) : null,
                    'Notes' => "Mutasi koleksi antar cabang #{$i}",
                ]
            );
        }

        // 13. SMS Logs -> minimal 22 data
        for ($i = 1; $i <= 22; $i++) {
            $m = $members->get($i % max(1, $members->count()));
            if (! $m) {
                continue;
            }
            if (SmsLog::count() < 22) {
                SmsLog::create([
                    'MemberNo' => $m->MemberNo,
                    'RecipientPhone' => $m->Phone ?? '081234567890',
                    'Category' => $i % 2 === 0 ? 'OVERDUE_REMINDER' : 'INFO_LAYANAN',
                    'Message' => "Pengingat INLISLite #{$i}: Mohon kembalikan koleksi tepat waktu.",
                    'Status' => $i % 6 === 0 ? 'QUEUED' : 'SENT',
                    'SentAt' => $today->copy()->subDays($i),
                ]);
            }
        }
    }
}
