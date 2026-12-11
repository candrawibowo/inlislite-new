<?php

namespace Tests\Feature\Api\V2;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BugAuditRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_non_admin_is_blocked_from_rbac_and_settings_mutation(): void
    {
        $sirkulasiUser = User::where('email', 'sirkulasi@inlislite.local')->first();
        Sanctum::actingAs($sirkulasiUser);

        $this->getJson('/api/v2/admin/users')
            ->assertForbidden()
            ->assertJsonPath('error.code', 'FORBIDDEN');

        $this->putJson('/api/v2/settings/umum', [
            'settings' => [['key' => 'library_name', 'value' => 'Hack']],
        ])->assertForbidden()
            ->assertJsonPath('error.code', 'FORBIDDEN');
    }

    public function test_admin_cannot_self_deactivate_and_invalid_report_date_returns_422(): void
    {
        $admin = User::where('email', 'admin@inlislite.local')->first();
        Sanctum::actingAs($admin);

        $this->patchJson("/api/v2/admin/users/{$admin->id}", [
            'is_active' => false,
        ])->assertStatus(422)
            ->assertJsonPath('error.code', 'SELF_DEACTIVATE_FORBIDDEN');

        $this->getJson('/api/v2/reports?domain=circulation&from=not-a-valid-date')
            ->assertStatus(422);
    }
}
