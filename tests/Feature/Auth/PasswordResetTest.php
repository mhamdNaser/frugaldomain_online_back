<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_answers_the_same_for_known_and_unknown_emails(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'a@example.com', 'locale' => 'ar']);

        $known = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'a@example.com'])->assertAccepted()->json();
        $unknown = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'ghost@example.com'])->assertAccepted()->json();

        $this->assertSame($known, $unknown);
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $n) use ($user) {
            return str_contains($n->toMail($user)->actionUrl, '/ar/account/reset-password?token=');
        });
    }

    public function test_reset_changes_password_kills_other_sessions_and_token_is_single_use(): void
    {
        $user = User::factory()->create(['email' => 'a@example.com']);
        DB::table('sessions')->insert([
            'id' => 'other-device', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time(),
        ]);
        $token = Password::broker()->createToken($user);
        $body = ['email' => 'a@example.com', 'token' => $token, 'password' => 'brand-new-pass-1', 'password_confirmation' => 'brand-new-pass-1'];

        $this->postJson('/api/v1/auth/reset-password', $body)->assertOk();

        $this->assertTrue(Hash::check('brand-new-pass-1', (string) $user->fresh()?->password));
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'password_reset', 'user_id' => $user->id]);

        $this->postJson('/api/v1/auth/reset-password', $body)
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'invalid_reset_token');
    }
}
