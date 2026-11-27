<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\ToolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoritesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ToolSeeder::class); // inside the test transaction, rolled back after
    }

    public function test_guests_cannot_use_favorites(): void
    {
        $this->getJson('/api/v1/favorites')->assertUnauthorized();
        $this->putJson('/api/v1/favorites/qr-code-generator')->assertUnauthorized();
    }

    public function test_add_list_remove_are_idempotent(): void
    {
        $this->actingAs(User::factory()->create());

        $this->putJson('/api/v1/favorites/qr-code-generator')->assertNoContent();
        $this->putJson('/api/v1/favorites/qr-code-generator')->assertNoContent();
        $this->getJson('/api/v1/favorites')->assertOk()->assertExactJson([
            'data' => ['qr-code-generator'],
            'meta' => ['per_page' => 50, 'next_page' => null],
        ]);

        $this->deleteJson('/api/v1/favorites/qr-code-generator')->assertNoContent();
        $this->deleteJson('/api/v1/favorites/qr-code-generator')->assertNoContent();
        $this->getJson('/api/v1/favorites')->assertJsonPath('data', []);
    }

    public function test_users_only_ever_see_and_change_their_own_favorites(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $this->actingAs($alice)->putJson('/api/v1/favorites/image-compressor')->assertNoContent();

        $this->actingAs($bob)->getJson('/api/v1/favorites')->assertJsonPath('data', []);
        $this->actingAs($bob)->deleteJson('/api/v1/favorites/image-compressor')->assertNoContent();

        $this->actingAs($alice)->getJson('/api/v1/favorites')->assertJsonPath('data', ['image-compressor']);
    }

    public function test_unknown_or_malformed_slug_is_404(): void
    {
        $this->actingAs(User::factory()->create());

        $this->putJson('/api/v1/favorites/no-such-tool')->assertNotFound()->assertJsonPath('error.code', 'not_found');
        $this->putJson('/api/v1/favorites/'.str_repeat('a', 65))->assertNotFound();
        $this->putJson('/api/v1/favorites/..%2F..%2Fetc')->assertNotFound();
    }
}
