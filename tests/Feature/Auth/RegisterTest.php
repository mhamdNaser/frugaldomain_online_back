<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Lina',
            'email' => 'lina@example.com',
            'password' => 'correct-horse-9',
            'password_confirmation' => 'correct-horse-9',
            'locale' => 'ar',
        ], $overrides);
    }

    public function test_registers_logs_in_and_sends_verification_email(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/auth/register', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.email', 'lina@example.com')
            ->assertJsonPath('data.email_verified', false)
            ->assertJsonPath('data.locale', 'ar')
            ->assertJsonMissingPath('data.password');

        $this->assertAuthenticated();
        Notification::assertSentTo(User::firstWhere('email', 'lina@example.com'), VerifyEmail::class);
        $this->assertDatabaseHas('audit_logs', ['action' => 'register']);
    }

    public function test_signed_in_user_gets_json_409_not_a_redirect(): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload())->assertCreated();

        $this->postJson('/api/v1/auth/register', $this->payload(['email' => 'second@example.com']))
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'already_authenticated');
        $this->assertSame(1, User::count());
    }

    public function test_guest_calling_a_protected_route_from_a_browser_gets_json_401(): void
    {
        // Accept: text/html used to try route('login'), which does not exist: a 500.
        $this->get('/api/v1/auth/user', ['Accept' => 'text/html'])->assertStatus(401);
    }

    public function test_role_in_request_body_is_ignored(): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload(['role' => 'admin']))->assertCreated();

        $this->assertSame('user', User::firstWhere('email', 'lina@example.com')?->role);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        User::factory()->create(['email' => 'lina@example.com']);

        $this->postJson('/api/v1/auth/register', $this->payload())
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonStructure(['error' => ['details' => ['email']]]);
    }

    public function test_short_or_oversized_password_is_rejected(): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload(['password' => 'short', 'password_confirmation' => 'short']))
            ->assertUnprocessable();
        $long = str_repeat('a', 129);
        $this->postJson('/api/v1/auth/register', $this->payload(['password' => $long, 'password_confirmation' => $long]))
            ->assertUnprocessable();
    }
}
