<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_health_endpoint_is_up(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_unknown_route_returns_404_not_200(): void
    {
        $this->getJson('/api/does-not-exist')->assertNotFound();
    }
}
