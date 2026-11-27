<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function link(User $user, ?string $hash = null): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => $hash ?? sha1($user->email),
        ]);
    }

    public function test_signed_link_verifies_and_redirects_to_the_account_page(): void
    {
        $user = User::factory()->unverified()->create(['locale' => 'ar']);

        $this->get($this->link($user))->assertRedirect('/ar/account?verified=1');

        $this->assertTrue((bool) $user->fresh()?->hasVerifiedEmail());
    }

    public function test_tampered_or_unsigned_links_are_rejected(): void
    {
        $user = User::factory()->unverified()->create();

        $this->get($this->link($user, sha1('someone-else@example.com')))->assertForbidden();
        $this->get("/api/v1/auth/email/verify/{$user->id}/".sha1($user->email))->assertForbidden();

        $this->assertFalse((bool) $user->fresh()?->hasVerifiedEmail());
    }
}
