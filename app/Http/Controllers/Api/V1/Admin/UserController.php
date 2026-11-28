<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    private const PER_PAGE = 50;

    /** @return array{data: list<array<string, mixed>>, meta: array{per_page: int, next_page: int|null}} */
    public function index(Request $request): array
    {
        $search = $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? null;

        $page = User::query()
            ->select(['id', 'name', 'email', 'role', 'email_verified_at', 'created_at'])
            ->when($search, function (Builder $q, string $search) {
                // Escape LIKE wildcards so the search term is matched literally.
                $term = '%'.addcslashes($search, '%_\\').'%';
                $q->where(fn (Builder $q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->orderByDesc('id')
            ->simplePaginate(self::PER_PAGE);

        return [
            'data' => array_map(fn (User $u) => $this->row($u), $page->items()),
            'meta' => ['per_page' => self::PER_PAGE, 'next_page' => $page->hasMorePages() ? $page->currentPage() + 1 : null],
        ];
    }

    /** @return array{data: array<string, mixed>} */
    public function show(int $id): array
    {
        $user = User::withCount('favoriteTools')->findOrFail($id);

        return ['data' => $this->row($user) + [
            'locale' => $user->locale,
            'favorites_count' => (int) $user->getAttribute('favorite_tools_count'),
        ]];
    }

    public function destroy(Request $request, int $id): Response
    {
        $admin = $request->user();
        if ($admin instanceof User && $admin->id === $id) {
            throw new ApiException(422, 'cannot_delete_self', 'You cannot delete your own account here.');
        }

        $user = User::findOrFail($id);
        DB::transaction(function () use ($user) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->delete(); // favorites cascade; audit rows keep the event with user_id = null
        });
        AuditLog::record('admin_deleted_user', $admin instanceof User ? $admin->id : null);

        return response()->noContent();
    }

    /** @return array<string, mixed> */
    private function row(User $u): array
    {
        return [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'role' => $u->role,
            'email_verified' => $u->hasVerifiedEmail(),
            'created_at' => $u->created_at?->toIso8601String(),
        ];
    }
}
