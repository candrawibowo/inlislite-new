<?php

namespace Tests\Feature\Api\V2;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Task3ReportsSettingsLegacyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Sanctum::actingAs(User::where('email', 'admin@inlislite.local')->first());
    }

    public function test_all_11_report_domains_and_date_filters(): void
    {
        $domains = [
            'circulation',
            'members',
            'catalogs',
            'collections',
            'articles',
            'read_on_location',
            'guests',
            'deposits',
            'lockers',
            'opac',
            'violations',
        ];

        foreach ($domains as $d) {
            $this->getJson("/api/v2/reports?domain={$d}&from=2020-01-01&to=2030-12-31")
                ->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.domain', $d);
        }
    }

    public function test_consolidated_settings_groups_and_legacy_db_status(): void
    {
        $this->getJson('/api/v2/settings')
            ->assertOk()
            ->assertJsonStructure(['data' => ['umum', 'sirkulasi', 'katalog', 'opac', 'member', 'sms', 'audio', 'checkpoint']]);

        $this->getJson('/api/v2/settings/legacy-db-status')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['connected', 'host', 'database']]);
    }
}
