<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Overview numbers, contact inbox and security log for the super admin dashboard. */
class DashboardController extends Controller
{
    private const PER_PAGE = 50;

    /** Actions the security log can be filtered by (must match AuditLog::record calls). */
    private const AUDIT_ACTIONS = ['login', 'login_failed', 'logout', 'register', 'password_reset', 'admin_deleted_user'];

    /** @return array{data: array<string, int>} */
    public function stats(): array
    {
        return ['data' => [
            'users_total' => User::count(),
            'users_new_7d' => User::where('created_at', '>=', now()->subDays(7))->count(),
            'users_verified' => User::whereNotNull('email_verified_at')->count(),
            'messages_unread' => ContactMessage::whereNull('read_at')->count(),
            'failed_logins_24h' => AuditLog::where('created_at', '>=', now()->subDay())->where('action', 'login_failed')->count(),
        ]];
    }

    /** @return array{data: list<array<string, mixed>>, meta: array{per_page: int, next_page: int|null}} */
    public function messages(Request $request): array
    {
        $unreadOnly = $request->boolean('unread');
        $page = ContactMessage::query()
            ->when($unreadOnly, fn ($q) => $q->whereNull('read_at'))
            ->orderByDesc('id')
            ->simplePaginate(self::PER_PAGE);

        return [
            'data' => array_map(fn (ContactMessage $m) => $this->message($m), $page->items()),
            'meta' => ['per_page' => self::PER_PAGE, 'next_page' => $page->hasMorePages() ? $page->currentPage() + 1 : null],
        ];
    }

    /** @return array{data: array<string, mixed>} */
    public function updateMessage(Request $request, int $id): array
    {
        $read = $request->validate(['read' => ['required', 'boolean']])['read'];
        $message = ContactMessage::findOrFail($id);
        $message->forceFill(['read_at' => $read ? ($message->read_at ?? now()) : null])->save();

        return ['data' => $this->message($message)];
    }

    public function destroyMessage(int $id): Response
    {
        ContactMessage::findOrFail($id)->delete();

        return response()->noContent();
    }

    /** @return array{data: list<array<string, mixed>>, meta: array{per_page: int, next_page: int|null}} */
    public function audit(Request $request): array
    {
        $action = $request->validate(['action' => ['nullable', 'in:'.implode(',', self::AUDIT_ACTIONS)]])['action'] ?? null;

        $page = AuditLog::query()
            ->with('user:id,email')
            ->when($action, fn ($q, string $action) => $q->where('action', $action))
            ->orderByDesc('id')
            ->simplePaginate(self::PER_PAGE);

        return [
            'data' => array_map(fn (AuditLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'user_email' => $log->user?->email,
                'created_at' => $log->created_at?->toIso8601String(),
            ], $page->items()),
            'meta' => ['per_page' => self::PER_PAGE, 'next_page' => $page->hasMorePages() ? $page->currentPage() + 1 : null],
        ];
    }

    /** @return array<string, mixed> */
    private function message(ContactMessage $m): array
    {
        return [
            'id' => $m->id,
            'name' => $m->name,
            'email' => $m->email,
            'subject' => $m->subject,
            'message' => $m->message,
            'locale' => $m->locale,
            'read' => $m->read_at !== null,
            'created_at' => $m->created_at?->toIso8601String(),
        ];
    }
}
