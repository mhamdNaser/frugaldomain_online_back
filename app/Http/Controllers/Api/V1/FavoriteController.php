<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Tool;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/** Always scoped to the signed-in user: no user id is ever taken from the request. */
class FavoriteController extends Controller
{
    private const PER_PAGE = 50;

    /** @return array{data: list<string>, meta: array{per_page: int, next_page: int|null}} */
    public function index(Request $request): array
    {
        $page = $this->user($request)->favoriteTools()
            ->select('tools.slug')
            ->orderByPivot('created_at', 'desc')
            ->simplePaginate(self::PER_PAGE);

        return [
            'data' => array_map(fn (Tool $tool) => $tool->slug, $page->items()),
            'meta' => ['per_page' => self::PER_PAGE, 'next_page' => $page->hasMorePages() ? $page->currentPage() + 1 : null],
        ];
    }

    public function store(Request $request, string $slug): Response
    {
        // insertOrIgnore: idempotent and safe under concurrent double-clicks (primary key dedupes).
        DB::table('favorites')->insertOrIgnore([
            'user_id' => $this->user($request)->id,
            'tool_id' => $this->toolId($slug),
            'created_at' => now(),
        ]);

        return response()->noContent();
    }

    public function destroy(Request $request, string $slug): Response
    {
        $this->user($request)->favoriteTools()->detach($this->toolId($slug));

        return response()->noContent();
    }

    private function toolId(string $slug): int
    {
        return Tool::where('slug', $slug)->valueOrFail('id');
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
