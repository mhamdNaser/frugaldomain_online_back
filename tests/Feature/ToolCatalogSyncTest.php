<?php

namespace Tests\Feature;

use Tests\TestCase;

class ToolCatalogSyncTest extends TestCase
{
    public function test_backend_tool_slugs_match_the_frontend(): void
    {
        $frontend = json_decode((string) file_get_contents(base_path('../frontend/src/content/tool-slugs.json')), true);

        $this->assertSame($frontend, config('tools.slugs'));
    }
}
