<?php

namespace Database\Seeders;

use App\Models\Catalog;
use App\Models\CatalogArticle;
use App\Models\MemberDonation;
use App\Models\MemberGuest;
use App\Models\SerialCardex;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use Illuminate\Database\Seeder;

class Task2Seeder extends Seeder
{
    public function run(): void
    {
        if (MemberGuest::count() === 0) {
            MemberGuest::create([
                'MemberNo' => 'MBR20260001',
                'VisitorName' => 'Siti Rahmawati',
                'VisitorType' => 'ANGGOTA',
                'Purpose' => 'Meminjam buku & membaca',
                'Location' => 'Ruang Layanan Utama',
                'VisitedAt' => now()->subHours(2),
            ]);
            MemberGuest::create([
                'MemberNo' => null,
                'VisitorName' => 'Hendra Wijaya',
                'VisitorType' => 'UMUM',
                'Purpose' => 'Riset arsip koran lama',
                'Location' => 'Ruang Referensi',
                'VisitedAt' => now()->subHour(),
            ]);
        }

        if (MemberDonation::count() === 0) {
            MemberDonation::create([
                'MemberNo' => 'MBR20260002',
                'DonorName' => 'Budi Santoso',
                'ItemTitle' => 'Kumpulan Esai Teknologi Informasi',
                'Quantity' => 2,
                'Notes' => 'Hibah koleksi pribadi kondisi sangat baik',
                'DonatedAt' => now()->subDays(3),
            ]);
        }

        if (SerialCardex::count() === 0) {
            SerialCardex::create([
                'SerialTitle' => 'Jurnal Perpustakaan Nasional RI',
                'ISSN' => '2549-1234',
                'Volume' => 'Vol. 12',
                'IssueNumber' => 'No. 1',
                'PublishDate' => now()->subMonths(2)->format('Y-m-d'),
                'ReceivedAt' => now()->subMonth(),
                'IsBound' => false,
            ]);
            SerialCardex::create([
                'SerialTitle' => 'Jurnal Perpustakaan Nasional RI',
                'ISSN' => '2549-1234',
                'Volume' => 'Vol. 12',
                'IssueNumber' => 'No. 2',
                'PublishDate' => now()->subMonth()->format('Y-m-d'),
                'ReceivedAt' => now()->subDays(10),
                'IsBound' => true,
                'BindingCode' => 'JLD-2026-001',
            ]);
        }

        $firstCatalog = Catalog::first();
        if (CatalogArticle::count() === 0) {
            CatalogArticle::create([
                'Catalog_id' => $firstCatalog?->ID,
                'Title' => 'Penerapan Metadata MARC21 pada Repositori Digital Modern',
                'Author' => 'Dr. Aris Munandar',
                'Subject' => 'Metadata & Perpustakaan Digital',
                'Pages' => '14-29',
                'PublishYear' => '2026',
                'Abstract' => 'Kajian integrasi standar MARC21 dengan arsitektur REST API untuk layanan OPAC.',
                'CreateDate' => now()->subDays(5),
            ]);
        }

        $survey = Survey::first();
        if ($survey && SurveyQuestion::where('Survey_id', $survey->ID)->count() === 0) {
            SurveyQuestion::create([
                'Survey_id' => $survey->ID,
                'QuestionText' => 'Bagaimana kecepatan layanan peminjaman dan pengembalian koleksi?',
                'QuestionType' => 'RATING',
                'Options' => ['1', '2', '3', '4', '5'],
                'SortOrder' => 1,
            ]);
            SurveyQuestion::create([
                'Survey_id' => $survey->ID,
                'QuestionText' => 'Fasilitas mana yang paling sering Anda gunakan?',
                'QuestionType' => 'CHOICE',
                'Options' => ['Ruang Baca', 'Koleksi Digital', 'Sirkulasi Pinjam', 'Loker'],
                'SortOrder' => 2,
            ]);
        }
    }
}
