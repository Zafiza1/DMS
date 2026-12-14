<?php

namespace App\Support\Errors;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * The one exception handler of the API (T-058): turns every exception on an API route into the standard envelope
 * `{error: {code, message, details, correlationId}}` of API-SPEC 4 with a catalogue code and an Indonesian message.
 *
 * Nothing from the exception (class, SQL, file, trace) reaches the body unless `app.debug` is on, in which case
 * 500 responses carry an extra `error.debug` block for developers.
 *
 * Legacy keys kept for one release (API-SPEC 4): 422 bodies also carry Laravel's `message` and `errors`, except
 * `BUSINESS_RULE_VIOLATION`, whose legacy keys are exactly the former ones: `message` (the engine's own text, an
 * `extra` of the problem) and `validation`; it gets no `errors` key because the UI would print it twice.
 *
 * Mapping of exceptions that carry no catalogue code:
 *   ApiProblem               its own status and code
 *   ValidationException      422 VALIDATION_FAILED
 *   AuthenticationException  401 UNAUTHENTICATED
 *   ThrottleRequests / 429   429 RATE_LIMITED (Retry-After kept)
 *   HttpException 401        UNAUTHENTICATED
 *                 403        FORBIDDEN       404 NOT_FOUND     405 METHOD_NOT_ALLOWED (Allow kept)
 *                 409        CONFLICT        422 VALIDATION_FAILED
 *                 other 4xx  BAD_REQUEST, status kept (410, 413, 415 ... get their own code when their owner task
 *                            throws an ApiProblem; codes of other statuses are never reused for a different meaning)
 *                 5xx        INTERNAL_ERROR, status kept
 *   ModelNotFound, AuthorizationException, TokenMismatch ... are turned into HttpExceptions by Laravel first
 *   anything else            500 INTERNAL_ERROR
 */
final class ErrorRenderer
{
    public static function render(Throwable $e, Request $request): ?JsonResponse
    {
        if (! ($request->is('api/*') || $request->expectsJson())) {
            return null;
        }

        $problem = self::toProblem($e);
        $body = [
            'error' => [
                'code' => $problem->errorCode,
                'message' => $problem->getMessage(),
                'details' => $problem->details,
                'correlationId' => CorrelationId::for($request),
            ],
        ];
        if ($problem->status === 422 && $problem->errorCode !== 'BUSINESS_RULE_VIOLATION') {
            $legacy = $e instanceof ValidationException ? $e->getMessage() : $problem->getMessage();
            $body = ['message' => $legacy, 'errors' => self::legacyErrors($e, $problem) ?: new \stdClass] + $body;
        }
        $body = array_merge($body, $problem->extra);
        if ($problem->status >= 500 && config('app.debug')) {
            $body['error']['debug'] = ['exception' => $e::class, 'message' => $e->getMessage(), 'file' => $e->getFile().':'.$e->getLine()];
        }

        $response = response()->json($body, $problem->status, $problem->headers);
        $response->headers->set(CorrelationId::HEADER, CorrelationId::for($request));

        return $response;
    }

    public static function toProblem(Throwable $e): ApiProblem
    {
        if ($e instanceof ApiProblem) {
            return $e;
        }
        if ($e instanceof ValidationException) {
            return ApiProblem::of('VALIDATION_FAILED', [], self::validationDetails($e));
        }
        if ($e instanceof AuthenticationException) {
            return ApiProblem::of('UNAUTHENTICATED');
        }
        if ($e instanceof ThrottleRequestsException) {
            $headers = $e->getHeaders();
            $seconds = (int) ($headers['Retry-After'] ?? 60);

            return ApiProblem::of(
                'RATE_LIMITED',
                ['n' => $seconds],
                [['issue' => 'RATE_LIMITED', 'retryAfterSeconds' => $seconds]],
                headers: array_intersect_key($headers, array_flip(['Retry-After', 'X-RateLimit-Limit', 'X-RateLimit-Remaining'])),
            );
        }
        if ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();

            // Literal codes only: ErrorCatalogueTest scans these calls.
            return match (true) {
                $status === 401 => ApiProblem::of('UNAUTHENTICATED', status: $status),
                $status === 403 => ApiProblem::of('FORBIDDEN', status: $status),
                $status === 404 => ApiProblem::of('NOT_FOUND', status: $status),
                $status === 405 => ApiProblem::of('METHOD_NOT_ALLOWED', status: $status, headers: array_intersect_key($e->getHeaders(), ['Allow' => 1])),
                $status === 409 => ApiProblem::of('CONFLICT', status: $status),
                $status === 422 => ApiProblem::of('VALIDATION_FAILED', status: $status),
                $status === 429 => ApiProblem::of('RATE_LIMITED', ['n' => (int) ($e->getHeaders()['Retry-After'] ?? 60)], status: $status),
                $status >= 500 => ApiProblem::of('INTERNAL_ERROR', status: $status),
                default => ApiProblem::of('BAD_REQUEST', status: $status),
            };
        }

        return ApiProblem::of('INTERNAL_ERROR');
    }

    /**
     * `details[]` of a failed validation: one entry per field and failed rule; `issue` is the rule name
     * (`required`, `max`, ...) or, when the message starts with a catalogue code (`LOCATION_INACTIVE: ...`),
     * that code with the prefix removed from `message`.
     *
     * @return list<array{field: string, issue: string, message: string}>
     */
    public static function validationDetails(ValidationException $e): array
    {
        $failed = $e->validator->failed();
        $details = [];
        foreach ($e->errors() as $field => $messages) {
            $rules = array_keys($failed[$field] ?? []);
            foreach (array_values($messages) as $i => $message) {
                $issue = isset($rules[$i]) ? strtolower((string) $rules[$i]) : 'invalid';
                if (preg_match('/^([A-Z][A-Z0-9_]+): (.+)$/s', $message, $m) === 1 && ErrorCatalogue::has($m[1])) {
                    $issue = $m[1];
                    $message = $m[2];
                }
                $details[] = ['field' => $field, 'issue' => $issue, 'message' => $message];
            }
        }

        return $details;
    }

    /** @return array<string, list<string>> Laravel's `errors` key, as before the catalogue */
    private static function legacyErrors(Throwable $e, ApiProblem $problem): array
    {
        if ($e instanceof ValidationException) {
            return $e->errors();
        }
        $errors = [];
        foreach ($problem->details as $detail) {
            $errors[$detail['field'] ?? 'error'][] = $detail['message'] ?? $problem->getMessage();
        }

        return $errors;
    }
}
