<?php

namespace Database\Seeders;

use App\Models\Tool;
use Illuminate\Database\Seeder;

class ToolSeeder extends Seeder
{
    /** Idempotent: safe to run on every deploy. */
    public function run(): void
    {
        $now = now();
        Tool::upsert(
            array_map(fn (string $slug) => ['slug' => $slug, 'created_at' => $now, 'updated_at' => $now], config('tools.slugs')),
            ['slug'],
            ['updated_at'],
        );
    }
}
