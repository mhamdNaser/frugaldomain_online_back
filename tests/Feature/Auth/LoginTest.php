<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_logs_in_with_correct_credentials(): void
    {
        $user = User::factory()->create(['email' => 'a@example.com']);

        $this->postJson('/api/v1/auth/login', ['email' => 'A@example.com', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('audit_logs', ['action' => 'login', 'user_id' => $user->id]);
    }

    public function test_wrong_password_and_unknown_email_get_the_same_generic_error(): void
    {
        User::factory()->create(['email' => 'a@example.com']);

        $wrong = $this->postJson('/api/v1/auth/login', ['email' => 'a@example.com', 'password' => 'nope-nope'])
            ->assertUnauthorized()->json('error');
        $unknown = $this->postJson('/api/v1/auth/login', ['email' => 'ghost@example.com', 'password' => 'nope-nope'])
            ->assertUnauthorized()->json('error');

        $this->assertSame($wrong, $unknown);
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'login_failed']);
    }

    public function test_sixth_attempt_in_a_minute_is_throttled_even_with_the_right_password(): void
    {
        User::factory()->create(['email' => 'a@example.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => 'a@example.com', 'password' => 'wrong-pass'])->assertUnauthorized();
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'a@example.com', 'password' => 'password'])
            ->assertTooManyRequests()
            ->assertJsonPath('error.code', 'too_many_requests')
            ->assertHeader('Retry-After');
    }

    public function test_login_from_a_foreign_origin_is_refused_cleanly(): void
    {
        User::factory()->create(['email' => 'a@example.com']);

        $this->withHeader('Origin', 'https://evil.example')
            ->postJson('/api/v1/auth/login', ['email' => 'a@example.com', 'password' => 'password'])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'origin_not_allowed');
        $this->assertGuest();
    }

    public function test_current_user_endpoint_requires_auth(): void
    {
        $this->getJson('/api/v1/auth/user')->assertUnauthorized()->assertJsonPath('error.code', 'unauthenticated');

        $user = User::factory()->create();
        $this->actingAs($user)->getJson('/api/v1/auth/user')->assertOk()->assertJsonPath('data.is_admin', false);
    }

    public function test_logout_ends_the_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/v1/auth/logout')->assertNoContent();

        $this->assertGuest('web');
        $this->assertDatabaseHas('audit_logs', ['action' => 'logout', 'user_id' => $user->id]);
    }
}
