<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ApiConventionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_api_response_has_request_id_and_is_never_cached(): void
    {
        $response = $this->getJson('/api/v1/auth/user');

        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', (string) $response->headers->get('X-Request-Id'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_write_requests_must_be_json(): void
    {
        $this->call('POST', '/api/v1/auth/login', [], [], [], [
            'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_ORIGIN' => 'http://localhost',
        ], 'email=a%40b.c&password=x')
            ->assertStatus(415)
            ->assertJsonPath('error.code', 'unsupported_media_type');
    }

    public function test_unknown_endpoint_is_json_404_without_internals(): void
    {
        $this->getJson('/api/v1/nope')
            ->assertNotFound()
            ->assertExactJson(['error' => ['code' => 'not_found', 'message' => 'Not found.']]);
    }

    public function test_server_errors_hide_details(): void
    {
        config(['app.debug' => false]);
        Route::middleware('api')->get('/api/v1/_boom', fn () => throw new \RuntimeException('secret SQL detail'));

        $this->getJson('/api/v1/_boom')
            ->assertStatus(500)
            ->assertExactJson(['error' => ['code' => 'server_error', 'message' => 'Something went wrong.']]);
    }

    public function test_oversized_input_is_rejected(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => str_repeat('a', 300).'@x.com', 'password' => 'x'])
            ->assertUnprocessable();
        $this->postJson('/api/v1/auth/login', ['email' => 'a@b.co', 'password' => str_repeat('x', 300)])
            ->assertUnprocessable();
    }
}
