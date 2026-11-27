<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Sanctum only starts a session for requests from a stateful (first-party) origin.
        $this->withHeader('Origin', 'http://localhost');
    }
}
