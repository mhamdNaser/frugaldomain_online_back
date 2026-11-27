<?php

namespace App\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Single error shape for /api/*: { "error": { "code", "message", "details"? } }.
 * Never includes exception messages from unexpected errors, traces, SQL or paths.
 */
class ApiErrorRenderer
{
    private const CODES = [
        400 => ['bad_request', 'Bad request.'],
        401 => ['unauthenticated', 'Authentication required.'],
        403 => ['forbidden', 'You are not allowed to do this.'],
        404 => ['not_found', 'Not found.'],
        405 => ['method_not_allowed', 'Method not allowed.'],
        413 => ['payload_too_large', 'Request is too large.'],
        415 => ['unsupported_media_type', 'Send JSON (Content-Type: application/json).'],
        419 => ['csrf_token_mismatch', 'Your session expired. Refresh and try again.'],
        422 => ['validation_failed', 'Some fields are invalid.'],
        429 => ['too_many_requests', 'Too many requests. Try again later.'],
        503 => ['service_unavailable', 'Service temporarily unavailable.'],
    ];

    public function __invoke(Throwable $e, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*')) {
            return null;
        }

        return match (true) {
            $e instanceof ApiException => $this->json($e->getStatusCode(), $e->errorCode, $e->getMessage()),
            $e instanceof ValidationException => $this->json(422, details: $e->errors()),
            $e instanceof AuthenticationException => $this->json(401),
            $e instanceof AuthorizationException => $this->json(403),
            $e instanceof ModelNotFoundException => $this->json(404),
            $e instanceof TokenMismatchException => $this->json(419),
            $e instanceof HttpExceptionInterface => $this->json($e->getStatusCode(), headers: $e->getHeaders()),
            default => $this->json(500),
        };
    }

    /**
     * @param  array<string, mixed>|null  $details
     * @param  array<string, string>  $headers
     */
    private function json(int $status, ?string $code = null, ?string $message = null, ?array $details = null, array $headers = []): JsonResponse
    {
        [$defaultCode, $defaultMessage] = self::CODES[$status] ?? ($status >= 500
            ? ['server_error', 'Something went wrong.']
            : ['error', 'Request failed.']);

        $error = ['code' => $code ?? $defaultCode, 'message' => $message ?? $defaultMessage];
        if ($details !== null) {
            $error['details'] = $details;
        }

        return new JsonResponse(['error' => $error], $status, $headers);
    }
}
