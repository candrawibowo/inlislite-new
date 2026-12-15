<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExternalCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_external_search_openlibrary_isbn_and_copy_to_catalog(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        Http::fake([
            'https://openlibrary.org/api/books*' => Http::response([
                'ISBN:9786020332956' => [
                    'title' => 'Budidaya Kelapa Sawit Modern',
                    'authors' => [['name' => 'Adlin U. Lubis']],
                    'publishers' => [['name' => 'Pusat Penelitian Kelapa Sawit']],
                    'publish_places' => [['name' => 'Medan']],
                    'publish_date' => '2022',
                    'number_of_pages' => 240,
                    'subjects' => [['name' => 'Kelapa Sawit']],
                ],
            ], 200),
        ]);

        $search = $this->getJson('/api/v2/catalogs/external-search?source=openlibrary&query=9786020332956');
        $search->assertStatus(200)
            ->assertJsonPath('data.items.0.title', 'Budidaya Kelapa Sawit Modern')
            ->assertJsonPath('data.items.0.author', 'Adlin U. Lubis');

        $copy = $this->postJson('/api/v2/catalogs/external-copy', $search->json('data.items.0'));
        $copy->assertStatus(201)
            ->assertJsonPath('data.title', 'Budidaya Kelapa Sawit Modern');

        $this->assertDatabaseHas('catalogs', [
            'Title' => 'Budidaya Kelapa Sawit Modern',
            'ISBN' => '9786020332956',
        ]);
    }
}
