<?php

namespace Tests\Feature\Api\V2;

use App\Models\Catalog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase2ApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Sanctum::actingAs(User::first());
    }

    public function test_proposal_to_acquisition_to_catalog_publish_workflow(): void
    {
        // 1. Create a proposal
        $createRes = $this->postJson('/api/v2/acquisitions/proposals', [
            'title' => 'Vue 3 Enterprise Patterns',
            'author' => 'Evan You',
            'publisher' => 'Vue Press',
            'publish_year' => '2026',
            'isbn' => '978-0-00-123456-7',
            'copies_requested' => 2,
        ])->assertCreated();

        $proposalId = $createRes->json('data.id');

        // 2. Acquire proposal -> creates AKUISISI_DRAFT catalog + 2 barcodes
        $acquireRes = $this->patchJson("/api/v2/acquisitions/proposals/{$proposalId}", [
            'action' => 'acquire',
            'copies' => 2,
        ])->assertOk()
            ->assertJsonCount(2, 'data.barcodes');

        $catalogId = $acquireRes->json('data.catalog_id');

        // 3. Trying to publish without CallNumber fails validation
        $this->postJson("/api/v2/catalogs/{$catalogId}/publish")
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'INCOMPLETE_METADATA');

        // 4. Update MARC metadata & CallNumber
        $this->putJson("/api/v2/catalogs/{$catalogId}", [
            'subject' => 'Ilmu Komputer & Pemrograman',
            'dewey_no' => '005.1',
            'call_number' => '005.1 YOU v',
            'workflow_status' => Catalog::STATUS_CATALOGING,
        ])->assertOk();

        // 5. Link digital asset
        $this->postJson("/api/v2/catalogs/{$catalogId}/digital-assets", [
            'file_name' => 'vue3-guide.pdf',
            'file_url' => '/storage/digital/vue3-guide.pdf',
            'file_type' => 'PDF',
        ])->assertCreated();

        // 6. Publish to SIAP_LAYAN & OPAC
        $this->postJson("/api/v2/catalogs/{$catalogId}/publish")
            ->assertOk()
            ->assertJsonPath('data.workflow_status', Catalog::STATUS_READY)
            ->assertJsonPath('data.is_opac', true);

        // 7. Batch quarantine & restore
        $this->postJson('/api/v2/catalogs/batch-action', [
            'action' => 'quarantine',
            'ids' => [$catalogId],
        ])->assertOk()
            ->assertJsonPath('data.affected_count', 1);

        $this->assertEquals(Catalog::STATUS_QUARANTINE, Catalog::find($catalogId)->WorkflowStatus);
    }

    public function test_authority_suggest_returns_dewey_matches(): void
    {
        $this->getJson('/api/v2/authority/suggest?q=Perpustakaan')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data');
    }
}
