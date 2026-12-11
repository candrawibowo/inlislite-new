<?php

namespace Tests\Feature\Api\V2;

use App\Models\Catalog;
use App\Models\CollectionTransfer;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Parity100BackOfficeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Sanctum::actingAs(User::where('email', 'admin@inlislite.local')->first());
    }

    public function test_master_reference_crud_and_catalog_card_print(): void
    {
        $created = $this->postJson('/api/v2/masters/holidays', [
            'code' => 'HOL-TEST',
            'name' => 'Libur Uji',
            'meta' => ['date' => '2026-12-31'],
        ])->assertCreated();

        $id = $created->json('data.id');
        $this->putJson("/api/v2/masters/holidays/{$id}", ['name' => 'Libur Uji Updated'])->assertOk();
        $this->deleteJson("/api/v2/masters/holidays/{$id}")->assertOk();

        $catalog = Catalog::first();
        $this->getJson("/api/v2/print/catalog-card/{$catalog->ID}")
            ->assertOk()
            ->assertJsonPath('data.bibid', $catalog->BIBID);
    }

    public function test_transfers_search_histories_sms_and_utilities(): void
    {
        $trf = $this->postJson('/api/v2/transfers', [
            'barcode' => 'B0001',
            'from_location' => 'Ruang Layanan Utama Lt. 1',
            'to_location' => 'Ruang Referensi Lt. 2',
        ])->assertCreated();

        $this->postJson('/api/v2/transfers/'.$trf->json('data.id').'/receive')
            ->assertOk()
            ->assertJsonPath('data.status', 'RECEIVED');
        $this->assertEquals('RECEIVED', CollectionTransfer::find($trf->json('data.id'))->Status);

        $this->getJson('/api/v2/analytics/search-histories?channel=OPAC')->assertOk()->assertJsonPath('success', true);

        $this->postJson('/api/v2/sms/send', [
            'recipient_phone' => '081234567890',
            'message' => 'Test notifikasi',
        ])->assertCreated();

        $this->postJson('/api/v2/sms/queue-overdue')->assertOk();
        $this->getJson('/api/v2/reports?domain=sms')->assertOk();

        $this->postJson('/api/v2/admin/utilities/backup')->assertCreated();
        $this->postJson('/api/v2/admin/utilities/reindex')->assertOk();
    }
}
