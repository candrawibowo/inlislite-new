<?php

namespace Tests\Feature\Api\V2;

use App\Models\Collection;
use App\Models\Pelanggaran;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase1ApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_and_me_endpoint(): void
    {
        $response = $this->postJson('/api/v2/auth/login', [
            'email' => 'admin@inlislite.local',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['token', 'user' => ['id', 'email']]]);
    }

    public function test_member_list_and_create(): void
    {
        Sanctum::actingAs(User::first());

        $res = $this->getJson('/api/v2/members')
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertGreaterThanOrEqual(20, $res->json('meta.total'));

        $this->postJson('/api/v2/members', [
            'fullname' => 'Rina Kartika',
            'identity_no' => '3174019901010099',
            'email' => 'rina@example.com',
        ])->assertCreated()
            ->assertJsonPath('data.fullname', 'Rina Kartika');
    }

    public function test_circulation_atomic_loan_and_return_with_violation(): void
    {
        Sanctum::actingAs(User::first());

        // 1. Check active member eligibility
        $this->getJson('/api/v2/circulation/members/MBR20260001/eligibility')
            ->assertOk()
            ->assertJsonPath('data.eligible', true);

        // 2. Suspended member should not be eligible
        $this->getJson('/api/v2/circulation/members/MBR20260003/eligibility')
            ->assertOk()
            ->assertJsonPath('data.eligible', false);

        // 3. Create loan atomically
        $this->postJson('/api/v2/circulation/loans', [
            'member_no' => 'MBR20260001',
            'barcodes' => ['B0001', 'B0002'],
        ])->assertCreated()
            ->assertJsonPath('success', true);

        $this->assertEquals(Collection::STATUS_LOANED, Collection::where('NomorBarcode', 'B0001')->value('Status_id'));

        // 4. Preview overdue return (B0004 seeded 3 days late)
        $this->postJson('/api/v2/circulation/returns/preview', [
            'barcodes' => ['B0004'],
        ])->assertOk()
            ->assertJsonPath('data.total_violations', 1);

        // 5. Commit return + violation atomically
        $this->postJson('/api/v2/circulation/returns/commit', [
            'items' => [
                [
                    'barcode' => 'B0004',
                    'fine_amount' => 3000,
                    'paid' => true,
                    'notes' => 'Denda lunas di loket',
                ],
            ],
        ])->assertOk()
            ->assertJsonPath('data.items.0.violation_recorded', true);

        $this->assertEquals(Collection::STATUS_AVAILABLE, Collection::where('NomorBarcode', 'B0004')->value('Status_id'));
        $this->assertEquals(1, Pelanggaran::count());
    }
}
