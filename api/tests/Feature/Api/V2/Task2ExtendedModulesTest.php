<?php

namespace Tests\Feature\Api\V2;

use App\Models\Catalog;
use App\Models\Locker;
use App\Models\Survey;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Task2ExtendedModulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Sanctum::actingAs(User::where('email', 'admin@inlislite.local')->first());
    }

    public function test_guests_donations_and_csv_import_members(): void
    {
        $this->postJson('/api/v2/members/guests', [
            'member_no' => 'MBR20260001',
            'purpose' => 'Riset',
        ])->assertCreated();

        $this->postJson('/api/v2/members/donations', [
            'donor_name' => 'Budi Santoso',
            'item_title' => 'Buku Sejarah',
            'quantity' => 3,
        ])->assertCreated();

        $this->postJson('/api/v2/members/import-csv', [
            'csv_text' => "fullname,identity_no,email,phone\nAndi Saputra,31740199990001,andi@example.com,081111111\nRina Putri,31740199990002,rina@example.com,082222222",
        ])->assertOk()
            ->assertJsonPath('data.imported', 2);
    }

    public function test_cardex_bind_csv_collections_copy_catalog_articles_locker_and_survey_questions(): void
    {
        $cardex = $this->postJson('/api/v2/acquisitions/cardex', [
            'serial_title' => 'Majalah Literasi',
            'issn' => '1234-5678',
            'volume' => 'Vol. 1',
            'issue_number' => 'No. 3',
        ])->assertCreated();

        $this->patchJson('/api/v2/acquisitions/cardex/'.$cardex->json('data.id').'/bind')
            ->assertOk()
            ->assertJsonStructure(['data' => ['binding_code']]);

        $this->postJson('/api/v2/acquisitions/collections/import-csv', [
            'csv_text' => "title,author,call_number\nAlgoritma Lanjut,Thomas Cormen,005.1 COR a",
        ])->assertOk()->assertJsonPath('data.imported', 1);

        // Excel import using official sample_data_koleksi_AACR.xlsx template
        $templatePath = storage_path('app/templates/sample_data_koleksi_AACR.xlsx');
        if (file_exists($templatePath)) {
            $this->get('/api/v2/acquisitions/collections/import-template')->assertOk();

            $uploaded = new \Illuminate\Http\UploadedFile(
                $templatePath,
                'sample_data_koleksi_AACR.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            $this->post('/api/v2/acquisitions/collections/import-excel', [
                'file' => $uploaded,
            ], ['Accept' => 'application/json'])
                ->assertOk()
                ->assertJsonPath('data.imported', 2);
        }

        $catalog = Catalog::first();
        $this->postJson("/api/v2/catalogs/{$catalog->ID}/copy")->assertCreated();
        $this->postJson('/api/v2/catalogs/articles', [
            'catalog_id' => $catalog->ID,
            'title' => 'Artikel Uji',
            'author' => 'Penulis Uji',
        ])->assertCreated();
        $this->getJson('/api/v2/catalogs/export-marc')->assertOk()->assertJsonPath('success', true);

        $newLocker = $this->postJson('/api/v2/lockers', ['code' => 'L-09', 'name' => 'Loker 09'])->assertCreated();
        $this->patchJson('/api/v2/lockers/'.$newLocker->json('data.id'), ['status' => 'MAINTENANCE'])->assertOk();
        $this->assertEquals('MAINTENANCE', Locker::find($newLocker->json('data.id'))->Status);

        $survey = Survey::first();
        $this->postJson("/api/v2/surveys/{$survey->ID}/questions", [
            'question_text' => 'Bagaimana kenyamanan ruang baca?',
            'question_type' => 'RATING',
            'options' => ['1', '2', '3', '4', '5'],
        ])->assertCreated();
    }
}
