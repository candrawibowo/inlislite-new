<?php

namespace Tests\Feature\Api\V2;

use App\Models\Catalog;
use App\Models\DepositTransaction;
use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Task1RbacMediaPrintTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Sanctum::actingAs(User::where('email', 'admin@inlislite.local')->first());
    }

    public function test_rbac_users_roles_and_audit_logs(): void
    {
        $roleRes = $this->postJson('/api/v2/admin/roles', [
            'name' => 'Kepala Perpustakaan',
            'permissions' => ['dashboard.view', 'reports.*'],
        ])->assertCreated();

        $roleId = $roleRes->json('data.id');

        $userRes = $this->postJson('/api/v2/admin/users', [
            'name' => 'Kepala Perpus',
            'email' => 'kepala@inlislite.local',
            'password' => 'secret123',
            'role_id' => $roleId,
        ])->assertCreated();

        $userId = $userRes->json('data.id');

        $this->patchJson("/api/v2/admin/users/{$userId}", [
            'is_active' => false,
        ])->assertOk();

        $this->getJson('/api/v2/admin/audit-logs')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertGreaterThanOrEqual(3, Role::count());
    }

    public function test_media_uploads_and_print_endpoints(): void
    {
        Storage::fake('public');

        $member = Member::first();
        $this->post("/api/v2/members/{$member->ID}/photo", [
            'photo' => UploadedFile::fake()->create('avatar.png', 100, 'image/png'),
        ], ['Accept' => 'application/json'])->assertOk()
            ->assertJsonStructure(['data' => ['photo_url']]);

        $catalog = Catalog::first();
        $this->post("/api/v2/catalogs/{$catalog->ID}/cover", [
            'cover' => UploadedFile::fake()->create('cover.jpg', 120, 'image/jpeg'),
        ], ['Accept' => 'application/json'])->assertOk();

        $this->post("/api/v2/catalogs/{$catalog->ID}/upload-file", [
            'file' => UploadedFile::fake()->create('ebook.pdf', 250, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $this->getJson("/api/v2/print/member-card/{$member->ID}")->assertOk()->assertJsonPath('data.member_no', $member->MemberNo);
        $this->getJson('/api/v2/print/collection-labels')->assertOk()->assertJsonPath('success', true);
        $this->getJson('/api/v2/print/loan-receipt/LN202612010001')->assertOk()->assertJsonPath('data.loan_id', 'LN202612010001');

        $deposit = DepositTransaction::first();
        $this->getJson("/api/v2/print/deposit-letter/{$deposit->ID}")->assertOk()->assertJsonPath('data.letter_no', $deposit->LetterNo);
    }
}
