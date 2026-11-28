<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function message(string $subject = 'Hello', ?string $readAt = null): ContactMessage
    {
        $m = ContactMessage::create([
            'name' => 'Lina', 'email' => 'lina@example.com', 'subject' => $subject,
            'message' => 'A message long enough.', 'locale' => 'en',
        ]);
        $m->forceFill(['read_at' => $readAt])->save();

        return $m;
    }

    /** @return list<array{string, string}> */
    public static function adminEndpoints(): array
    {
        return [
            ['GET', '/api/v1/admin/stats'],
            ['GET', '/api/v1/admin/users'],
            ['GET', '/api/v1/admin/users/1'],
            ['DELETE', '/api/v1/admin/users/1'],
            ['GET', '/api/v1/admin/messages'],
            ['PATCH', '/api/v1/admin/messages/1'],
            ['DELETE', '/api/v1/admin/messages/1'],
            ['GET', '/api/v1/admin/audit'],
        ];
    }

    /** @dataProvider adminEndpoints */
    public function test_every_admin_endpoint_rejects_guests_and_regular_users(string $method, string $uri): void
    {
        $this->json($method, $uri)->assertUnauthorized();
        $this->actingAs(User::factory()->create())->json($method, $uri)->assertForbidden();
    }

    public function test_stats_count_users_messages_and_failed_logins(): void
    {
        User::factory()->count(2)->create();
        User::factory()->unverified()->create(['created_at' => now()->subDays(30)]);
        $this->message();
        $this->message('read', now()->toDateTimeString());
        AuditLog::create(['action' => 'login_failed']);
        AuditLog::create(['action' => 'login_failed'])->forceFill(['created_at' => now()->subDays(2)])->save();

        $this->actingAs($this->admin())->getJson('/api/v1/admin/stats')
            ->assertOk()
            ->assertExactJson(['data' => [
                'users_total' => 4,
                'users_new_7d' => 3,
                'users_verified' => 3,
                'messages_unread' => 1,
                'failed_logins_24h' => 1,
            ]]);
    }

    public function test_users_can_be_searched_and_paginated(): void
    {
        User::factory()->create(['name' => 'Omar Haddad', 'email' => 'omar@example.com']);
        User::factory()->count(3)->create();

        $this->actingAs($this->admin())->getJson('/api/v1/admin/users?search=haddad')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'omar@example.com');
        $this->getJson('/api/v1/admin/users?search='.str_repeat('a', 101))->assertUnprocessable();
    }

    public function test_user_detail_shows_counts_without_secrets(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin())->getJson("/api/v1/admin/users/{$user->id}")
            ->assertOk()
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.favorites_count', 0)
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.remember_token');
    }

    public function test_admin_can_delete_a_user_but_not_themselves(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create();

        $this->actingAs($admin)->deleteJson("/api/v1/admin/users/{$user->id}")->assertNoContent();
        $this->assertModelMissing($user);
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin_deleted_user', 'user_id' => $admin->id]);

        $this->deleteJson("/api/v1/admin/users/{$admin->id}")
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'cannot_delete_self');
    }

    public function test_messages_inbox_filters_marks_read_and_deletes(): void
    {
        $unread = $this->message('new one');
        $this->message('old one', now()->toDateTimeString());
        $this->actingAs($this->admin());

        $this->getJson('/api/v1/admin/messages?unread=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.subject', 'new one');

        $this->patchJson("/api/v1/admin/messages/{$unread->id}", ['read' => true])
            ->assertOk()
            ->assertJsonPath('data.read', true);
        $this->getJson('/api/v1/admin/messages?unread=1')->assertJsonCount(0, 'data');

        $this->deleteJson("/api/v1/admin/messages/{$unread->id}")->assertNoContent();
        $this->assertModelMissing($unread);
        $this->deleteJson('/api/v1/admin/messages/999999')->assertNotFound();
    }

    public function test_security_log_filters_by_action_and_hides_ip_hashes(): void
    {
        AuditLog::create(['action' => 'login', 'ip_hash' => str_repeat('a', 64)]);
        AuditLog::create(['action' => 'login_failed', 'ip_hash' => str_repeat('b', 64)]);

        $this->actingAs($this->admin())->getJson('/api/v1/admin/audit?action=login_failed')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.action', 'login_failed')
            ->assertJsonMissingPath('data.0.ip_hash');
        $this->getJson('/api/v1/admin/audit?action=drop_tables')->assertUnprocessable();
    }

    public function test_make_admin_command_promotes_an_existing_user_only(): void
    {
        $user = User::factory()->create(['email' => 'boss@example.com']);

        $this->artisan('app:make-admin', ['email' => 'boss@example.com'])->assertSuccessful();
        $this->assertTrue($user->fresh()?->isAdmin());

        $this->artisan('app:make-admin', ['email' => 'nobody@example.com'])->assertFailed();
    }
}
