<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_and_regular_users_are_rejected(): void
    {
        $this->getJson('/api/v1/admin/users')->assertUnauthorized();
        $this->actingAs(User::factory()->create())
            ->getJson('/api/v1/admin/users')
            ->assertForbidden()
            ->assertJsonPath('error.code', 'forbidden');
    }

    public function test_admins_get_a_bounded_page_without_secrets(): void
    {
        User::factory()->count(60)->create();
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->getJson('/api/v1/admin/users')->assertOk();

        $this->assertCount(50, $response->json('data'));
        $this->assertSame(2, $response->json('meta.next_page'));
        $response->assertJsonMissingPath('data.0.password')->assertJsonMissingPath('data.0.remember_token');
    }
}
