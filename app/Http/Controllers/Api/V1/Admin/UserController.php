<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;

class UserController extends Controller
{
    private const PER_PAGE = 50;

    /** @return array{data: list<array<string, mixed>>, meta: array{per_page: int, next_page: int|null}} */
    public function index(): array
    {
        $page = User::query()
            ->select(['id', 'name', 'email', 'role', 'email_verified_at', 'created_at'])
            ->orderBy('id')
            ->simplePaginate(self::PER_PAGE);

        return [
            'data' => $page->getCollection()->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->role,
                'email_verified' => $u->hasVerifiedEmail(),
                'created_at' => $u->created_at?->toIso8601String(),
            ])->values()->all(),
            'meta' => ['per_page' => self::PER_PAGE, 'next_page' => $page->hasMorePages() ? $page->currentPage() + 1 : null],
        ];
    }
}
