<?php

namespace Tests\Feature;

use App\Mail\ContactMessageReceived;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactTest extends TestCase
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
            'subject' => 'Feature idea',
            'message' => 'Could you add a PDF compressor? Thanks!',
            'locale' => 'ar',
        ], $overrides);
    }

    public function test_message_is_stored_and_emailed_to_the_inbox(): void
    {
        Mail::fake();
        config(['mail.contact_inbox' => 'inbox@example.com']);

        $this->postJson('/api/v1/contact', $this->payload())->assertAccepted();

        $this->assertDatabaseHas('contact_messages', ['email' => 'lina@example.com', 'subject' => 'Feature idea']);
        Mail::assertSent(ContactMessageReceived::class, fn (ContactMessageReceived $m) => $m->hasTo('inbox@example.com') && $m->hasReplyTo('lina@example.com'));
    }

    public function test_honeypot_submissions_look_accepted_but_are_dropped(): void
    {
        Mail::fake();

        $this->postJson('/api/v1/contact', $this->payload(['website' => 'http://spam.example']))->assertAccepted();

        $this->assertDatabaseCount('contact_messages', 0);
        Mail::assertNothingSent();
    }

    public function test_invalid_or_oversized_fields_are_rejected(): void
    {
        $this->postJson('/api/v1/contact', $this->payload(['email' => 'not-an-email', 'message' => 'short']))
            ->assertUnprocessable()
            ->assertJsonStructure(['error' => ['details' => ['email', 'message']]]);
        $this->postJson('/api/v1/contact', $this->payload(['message' => str_repeat('a', 5001)]))->assertUnprocessable();
    }

    public function test_fourth_message_in_ten_minutes_is_throttled(): void
    {
        Mail::fake();
        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/v1/contact', $this->payload())->assertAccepted();
        }

        $this->postJson('/api/v1/contact', $this->payload())->assertTooManyRequests();
    }

    public function test_requests_from_other_sites_are_refused(): void
    {
        $this->withHeader('Origin', 'https://evil.example')
            ->postJson('/api/v1/contact', $this->payload())
            ->assertForbidden();
    }

    public function test_messages_and_audit_logs_older_than_a_year_are_pruned(): void
    {
        ContactMessage::create($this->payload() + ['ip_hash' => null])->forceFill(['created_at' => now()->subMonths(13)])->save();
        ContactMessage::create($this->payload(['subject' => 'recent']) + ['ip_hash' => null]);
        AuditLog::create(['action' => 'login'])->forceFill(['created_at' => now()->subMonths(13)])->save();
        AuditLog::create(['action' => 'login']);

        Artisan::call('model:prune');

        $this->assertSame(['recent'], ContactMessage::pluck('subject')->all());
        $this->assertSame(1, AuditLog::count());
    }
}
