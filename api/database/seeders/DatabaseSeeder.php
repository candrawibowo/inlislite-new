<?php

namespace Database\Seeders;

use App\Models\AcquisitionProposal;
use App\Models\Catalog;
use App\Models\CatalogFile;
use App\Models\Collection;
use App\Models\CollectionLoan;
use App\Models\CollectionLoanItem;
use App\Models\Member;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@inlislite.local'],
            [
                'name' => 'Pustakawan Admin',
                'password' => Hash::make('password'),
            ]
        );

        $today = Carbon::today();

        // --- PHASE 1: MEMBERS ---
        $members = [
            [
                'MemberNo' => 'MBR20260001',
                'Fullname' => 'Siti Rahmawati',
                'IdentityNo' => '3174011205950001',
                'Email' => 'siti.rahmawati@example.com',
                'Phone' => '081234567801',
                'Address' => 'Jl. Merdeka Selatan No. 11, Jakarta',
                'StatusAnggota_id' => Member::STATUS_ACTIVE,
                'RegisterDate' => $today->copy()->subMonths(4)->format('Y-m-d'),
                'EndDate' => $today->copy()->addMonths(8)->format('Y-m-d'),
                'MaxLoanQuota' => 3,
            ],
            [
                'MemberNo' => 'MBR20260002',
                'Fullname' => 'Budi Santoso',
                'IdentityNo' => '3174011808920002',
                'Email' => 'budi.santoso@example.com',
                'Phone' => '081234567802',
                'Address' => 'Jl. Salemba Raya No. 28, Jakarta',
                'StatusAnggota_id' => Member::STATUS_ACTIVE,
                'RegisterDate' => $today->copy()->subMonths(2)->format('Y-m-d'),
                'EndDate' => $today->copy()->addMonths(10)->format('Y-m-d'),
                'MaxLoanQuota' => 3,
            ],
            [
                'MemberNo' => 'MBR20260003',
                'Fullname' => 'Dewi Lestari',
                'IdentityNo' => '3174012403980003',
                'Email' => 'dewi.lestari@example.com',
                'Phone' => '081234567803',
                'Address' => 'Jl. Cikini Raya No. 73, Jakarta',
                'StatusAnggota_id' => Member::STATUS_SUSPENDED,
                'RegisterDate' => $today->copy()->subMonths(6)->format('Y-m-d'),
                'EndDate' => $today->copy()->addMonths(6)->format('Y-m-d'),
                'MaxLoanQuota' => 3,
                'SuspendUntil' => $today->copy()->addDays(5)->format('Y-m-d'),
            ],
            [
                'MemberNo' => 'MBR20260004',
                'Fullname' => 'Ahmad Fauzi',
                'IdentityNo' => '3174010511900004',
                'Email' => 'ahmad.fauzi@example.com',
                'Phone' => '081234567804',
                'Address' => 'Jl. Diponegoro No. 45, Bandung',
                'StatusAnggota_id' => Member::STATUS_ACTIVE,
                'RegisterDate' => $today->copy()->subMonths(14)->format('Y-m-d'),
                'EndDate' => $today->copy()->subMonths(2)->format('Y-m-d'),
                'MaxLoanQuota' => 3,
            ],
        ];

        $savedMembers = [];
        foreach ($members as $data) {
            $savedMembers[$data['MemberNo']] = Member::updateOrCreate(
                ['MemberNo' => $data['MemberNo']],
                $data
            );
        }

        // --- PHASE 2: CATALOGS (MARC) & COLLECTIONS ---
        $catalogSeed = [
            [
                'ControlNumber' => 'INLIS202600001',
                'BIBID' => 'BIB-2026-00001',
                'Title' => 'Clean Architecture: A Craftsman Guide',
                'Author' => 'Robert C. Martin',
                'Publisher' => 'Prentice Hall',
                'PublishLocation' => 'Boston',
                'PublishYear' => '2017',
                'ISBN' => '978-0-13-449416-6',
                'Subject' => 'Ilmu Komputer & Pemrograman',
                'DeweyNo' => '005.1',
                'CallNumber' => '005.1 MAR c',
                'WorkflowStatus' => Catalog::STATUS_READY,
                'IsOPAC' => true,
                'barcode' => 'B0001',
                'status_id' => Collection::STATUS_AVAILABLE,
            ],
            [
                'ControlNumber' => 'INLIS202600002',
                'BIBID' => 'BIB-2026-00002',
                'Title' => 'Designing Data-Intensive Applications',
                'Author' => 'Martin Kleppmann',
                'Publisher' => "O'Reilly Media",
                'PublishLocation' => 'Sebastopol',
                'PublishYear' => '2017',
                'ISBN' => '978-1-449-37332-0',
                'Subject' => 'Basis Data & Arsitektur Data',
                'DeweyNo' => '005.74',
                'CallNumber' => '005.74 KLE d',
                'WorkflowStatus' => Catalog::STATUS_READY,
                'IsOPAC' => true,
                'barcode' => 'B0002',
                'status_id' => Collection::STATUS_AVAILABLE,
            ],
            [
                'ControlNumber' => 'INLIS202600003',
                'BIBID' => 'BIB-2026-00003',
                'Title' => 'Pengantar Ilmu Perpustakaan & Informasi',
                'Author' => 'Sulistyo-Basuki',
                'Publisher' => 'Gramedia Pustaka Utama',
                'PublishLocation' => 'Jakarta',
                'PublishYear' => '2019',
                'ISBN' => '978-602-03-1122-4',
                'Subject' => 'Ilmu Perpustakaan & Informasi',
                'DeweyNo' => '020',
                'CallNumber' => '020 SUL p',
                'WorkflowStatus' => Catalog::STATUS_READY,
                'IsOPAC' => true,
                'barcode' => 'B0003',
                'status_id' => Collection::STATUS_AVAILABLE,
            ],
            [
                'ControlNumber' => 'INLIS202600004',
                'BIBID' => 'BIB-2026-00004',
                'Title' => 'Manajemen Koleksi Digital Modern',
                'Author' => 'Putu Laxman Pendit',
                'Publisher' => 'Perpusnas Press',
                'PublishLocation' => 'Jakarta',
                'PublishYear' => '2021',
                'ISBN' => '978-623-313-088-1',
                'Subject' => 'Perpustakaan Digital & Metadata',
                'DeweyNo' => '025.04',
                'CallNumber' => '025.04 PEN m',
                'WorkflowStatus' => Catalog::STATUS_READY,
                'IsOPAC' => true,
                'barcode' => 'B0004',
                'status_id' => Collection::STATUS_LOANED,
            ],
            [
                'ControlNumber' => 'INLIS202600005',
                'BIBID' => 'BIB-2026-00005',
                'Title' => 'Bumi Manusia',
                'Author' => 'Pramoedya Ananta Toer',
                'Publisher' => 'Lentera Dipantara',
                'PublishLocation' => 'Jakarta',
                'PublishYear' => '2005',
                'ISBN' => '979-97312-3-2',
                'Subject' => 'Sastra Indonesia',
                'DeweyNo' => '899.2213',
                'CallNumber' => '899.2213 TOE b',
                'WorkflowStatus' => Catalog::STATUS_READY,
                'IsOPAC' => true,
                'barcode' => 'B0005',
                'status_id' => Collection::STATUS_AVAILABLE,
            ],
            [
                'ControlNumber' => 'INLIS202600006',
                'BIBID' => 'BIB-2026-00006',
                'Title' => 'Laskar Pelangi',
                'Author' => 'Andrea Hirata',
                'Publisher' => 'Bentang Pustaka',
                'PublishLocation' => 'Yogyakarta',
                'PublishYear' => '2008',
                'ISBN' => '979-3062-79-7',
                'Subject' => 'Sastra Indonesia',
                'DeweyNo' => '899.2213',
                'CallNumber' => '899.2213 HIR l',
                'WorkflowStatus' => Catalog::STATUS_READY,
                'IsOPAC' => true,
                'barcode' => 'B0006',
                'status_id' => Collection::STATUS_AVAILABLE,
            ],
            [
                'ControlNumber' => 'INLIS202600007',
                'BIBID' => 'BIB-2026-00007',
                'Title' => 'Panduan Praktis Metadata MARC21 & RDA',
                'Author' => 'Tim Pengolahan Perpusnas',
                'Publisher' => 'Perpusnas Press',
                'PublishLocation' => 'Jakarta',
                'PublishYear' => '2025',
                'ISBN' => '978-623-313-450-6',
                'Subject' => 'Perpustakaan Digital & Metadata',
                'DeweyNo' => '025.3',
                'CallNumber' => '025.3 TIM p',
                'WorkflowStatus' => Catalog::STATUS_CATALOGING,
                'IsOPAC' => false,
                'barcode' => null,
                'status_id' => null,
            ],
        ];

        $savedCols = [];
        foreach ($catalogSeed as $row) {
            $barcode = $row['barcode'];
            $statusId = $row['status_id'];
            unset($row['barcode'], $row['status_id']);
            $row['MarcTags'] = Catalog::buildDefaultMarcTags($row);

            $catalog = Catalog::updateOrCreate(
                ['BIBID' => $row['BIBID']],
                $row
            );

            if ($barcode) {
                $savedCols[$barcode] = Collection::updateOrCreate(
                    ['NomorBarcode' => $barcode],
                    [
                        'NoInduk' => $barcode,
                        'TanggalPengadaan' => $today->copy()->subMonths(2)->format('Y-m-d'),
                        'Title' => $catalog->Title,
                        'Author' => $catalog->Author,
                        'CallNumber' => $catalog->CallNumber,
                        'Catalog_id' => $catalog->ID,
                        'MediaName' => 'Buku',
                        'SourceName' => 'Pembelian',
                        'CategoryName' => 'Koleksi Umum',
                        'RuleName' => 'Dapat dipinjam',
                        'LocationLibraryName' => 'Pusat',
                        'LocationName' => 'Ruang Layanan Utama',
                        'IsOPAC' => (bool) $catalog->IsOPAC,
                        'Status_id' => $statusId,
                        'LoanDurationDays' => 7,
                    ]
                );
            }
        }

        // Seed koleksi tambahan hingga maksimal 50 data (No Barcode == No Induk)
        $subjects = [
            ['Ilmu Komputer & Pemrograman', '005.13', 'Informatika'],
            ['Basis Data & Arsitektur Data', '005.75', 'Andi Publisher'],
            ['Ilmu Perpustakaan & Informasi', '020.9', 'Perpusnas Press'],
            ['Sejarah & Kebudayaan Nusantara', '959.8', 'Kompas'],
            ['Hukum & Kebijakan Publik', '340.5', 'Rajawali Pers'],
            ['Ekonomi & Manajemen', '658.4', 'Erlangga'],
            ['Sastra Indonesia Modern', '899.221', 'Gramedia Pustaka Utama'],
            ['Pendidikan & Literasi', '371.3', 'Prenadamedia'],
        ];
        $medias = ['Buku', 'Buku', 'Buku', 'Majalah', 'Referensi'];
        $sources = ['Pembelian', 'Hadiah / Hibah', 'Deposit', 'Tukar Menukar'];
        $categories = ['Koleksi Umum', 'Koleksi Referensi', 'Koleksi Cadangan', 'Terbitan Berkala'];
        $rules = ['Dapat dipinjam', 'Dapat dipinjam', 'Baca di tempat'];
        $libraries = ['Pusat', 'Cabang Timur', 'Cabang Barat'];
        $rooms = ['Ruang Layanan Utama', 'Ruang Referensi', 'Ruang Baca Anak', 'Ruang Koleksi Daerah'];
        $authors = [
            'Prof. Dr. Haryanto',
            'Dr. Ratna Sari Dewi',
            'Ahmad Dahlan, M.Hum.',
            'Siti Nurhaliza, S.IP.',
            'Bambang Prasetyo',
            'Nadia Kusuma',
            'Hendra Wijaya',
            'Rina Oktaviani',
        ];

        for ($i = 7; $i <= 47; $i++) {
            $num = str_pad((string) $i, 4, '0', STR_PAD_LEFT);
            $barcode = 'B'.$num;
            $bibid = 'BIB-2026-'.str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT);
            $subj = $subjects[$i % count($subjects)];
            $author = $authors[$i % count($authors)];
            $year = (string) (2018 + ($i % 8));
            $title = match ($i % 5) {
                0 => "Pengantar {$subj[0]} Jilid ".(($i % 3) + 1),
                1 => "Metodologi Riset {$subj[0]}",
                2 => "Standar Operasional & Praktik {$subj[0]}",
                3 => "Kajian Kritis {$subj[0]} di Era Digital",
                default => "Panduan Lengkap {$subj[0]}",
            };
            $callNo = $subj[1].' '.strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $author), 0, 3)).' '.strtolower(substr($title, 0, 1));
            $isOpac = ($i % 7) !== 0;

            $catAttrs = [
                'ControlNumber' => 'INLIS2026'.str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT),
                'BIBID' => $bibid,
                'Title' => $title,
                'Author' => $author,
                'Publisher' => $subj[2],
                'PublishLocation' => 'Jakarta',
                'PublishYear' => $year,
                'ISBN' => '978-602-'.str_pad((string) (100 + $i), 3, '0', STR_PAD_LEFT).'-'.($i % 9).'-'.(($i * 3) % 9),
                'Subject' => $subj[0],
                'DeweyNo' => $subj[1],
                'CallNumber' => $callNo,
                'WorkflowStatus' => $isOpac ? Catalog::STATUS_READY : Catalog::STATUS_CATALOGING,
                'IsOPAC' => $isOpac,
            ];
            $catAttrs['MarcTags'] = Catalog::buildDefaultMarcTags($catAttrs);

            $catalog = Catalog::updateOrCreate(['BIBID' => $bibid], $catAttrs);

            Collection::updateOrCreate(
                ['NomorBarcode' => $barcode],
                [
                    'NoInduk' => $barcode,
                    'TanggalPengadaan' => $today->copy()->subDays(10 + ($i * 3))->format('Y-m-d'),
                    'Title' => $catalog->Title,
                    'Author' => $catalog->Author,
                    'CallNumber' => $catalog->CallNumber,
                    'Catalog_id' => $catalog->ID,
                    'MediaName' => $medias[$i % count($medias)],
                    'SourceName' => $sources[$i % count($sources)],
                    'CategoryName' => $categories[$i % count($categories)],
                    'RuleName' => $rules[$i % count($rules)],
                    'LocationLibraryName' => $libraries[$i % count($libraries)],
                    'LocationName' => $rooms[$i % count($rooms)],
                    'IsOPAC' => $isOpac,
                    'Status_id' => Collection::STATUS_AVAILABLE,
                    'LoanDurationDays' => $rules[$i % count($rules)] === 'Baca di tempat' ? 1 : 7,
                ]
            );
        }

        // Seed 1 sample digital file for BIB-2026-00004
        $digitalCatalog = Catalog::where('BIBID', 'BIB-2026-00004')->first();
        if ($digitalCatalog && ! CatalogFile::where('Catalog_id', $digitalCatalog->ID)->exists()) {
            CatalogFile::create([
                'Catalog_id' => $digitalCatalog->ID,
                'FileName' => 'manajemen-koleksi-digital-sample.pdf',
                'FileURL' => '/storage/digital/manajemen-koleksi-digital-sample.pdf',
                'FileType' => 'PDF',
                'FileSize' => 2450000,
                'IsPublish' => true,
                'CreateDate' => now(),
            ]);
        }

        // Seed Acquisition Proposals
        $proposals = [
            [
                'Title' => 'Arsitektur Microservices untuk Layanan Publik',
                'Author' => 'Sam Newman',
                'Publisher' => "O'Reilly Media",
                'PublishYear' => '2024',
                'ISBN' => '978-1-492-03402-5',
                'ProposedBy' => 'Siti Rahmawati (Pemustaka)',
                'CopiesRequested' => 2,
                'Status' => AcquisitionProposal::STATUS_PENDING,
                'Notes' => 'Sangat dibutuhkan untuk referensi tim IT perpustakaan.',
            ],
            [
                'Title' => 'Sejarah Literasi Nusantara',
                'Author' => 'M. C. Ricklefs',
                'Publisher' => 'Serambi Ilmu',
                'PublishYear' => '2023',
                'ISBN' => '978-602-290-011-2',
                'ProposedBy' => 'Unit Layanan Referensi',
                'CopiesRequested' => 3,
                'Status' => AcquisitionProposal::STATUS_APPROVED,
                'Notes' => 'Disetujui anggaran pengadaan triwulan IV.',
            ],
        ];

        foreach ($proposals as $p) {
            AcquisitionProposal::updateOrCreate(
                ['Title' => $p['Title']],
                $p
            );
        }

        // Seed 1 overdue loan so return + violation atomic commit can be tested right away
        $loanId = 'LN202612010001';
        $budi = $savedMembers['MBR20260002'];
        $colB4 = $savedCols['B0004'];

        CollectionLoan::updateOrCreate(
            ['ID' => $loanId],
            [
                'CollectionCount' => 1,
                'LoanCount' => 1,
                'ReturnCount' => 0,
                'Member_id' => $budi->ID,
                'Branch_id' => 1,
                'CreateBy' => $admin->id,
            ]
        );

        if (! CollectionLoanItem::where('CollectionLoan_id', $loanId)->exists()) {
            CollectionLoanItem::create([
                'CollectionLoan_id' => $loanId,
                'LoanDate' => $today->copy()->subDays(10),
                'DueDate' => $today->copy()->subDays(3),
                'LateDays' => 0,
                'LoanStatus' => 'Loan',
                'Collection_id' => $colB4->ID,
                'member_id' => $budi->ID,
                'CreateBy' => $admin->id,
            ]);
        }

        $this->call(Phase3Seeder::class);
        $this->call(Task1Seeder::class);
        $this->call(Task2Seeder::class);
        $this->call(Task3Seeder::class);
        $this->call(Parity100Seeder::class);
        $this->call(DummyData20Seeder::class);
    }
}
