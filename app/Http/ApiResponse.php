<?php

namespace App\Http;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;
use Tymon\JWTAuth\Exceptions\JWTException;

class ApiResponse
{
    public static function success(string $message, mixed $data = null, int $status = 200, array $meta = []): JsonResponse
    {
        return self::envelope(true, $message, $status, $data, $meta);
    }

    public static function error(string $message, int $status = 400, mixed $errors = null): JsonResponse
    {
        return self::envelope(false, $message, $status, null, [], $errors);
    }

    public static function paginated(string $message, array $payload): JsonResponse
    {
        return self::envelope(true, $message, 200, $payload['data'] ?? [], $payload['meta'] ?? []);
    }

    public static function token(string $message, array $authPayload, int $status = 200): JsonResponse
    {
        return self::success(
            $message,
            array_merge(['user' => $authPayload['user']], $authPayload['token']),
            $status
        )->withHeaders([
            'Cache-Control' => 'no-store, private',
            'Pragma' => 'no-cache',
        ]);
    }

    
    public static function fromException(Throwable $exception): JsonResponse
    {
        return match (true) {
            $exception instanceof ValidationException => self::error($exception->getMessage(), 422, $exception->errors()),
            $exception instanceof JWTException => self::error('Invalid or expired authentication token.', 401)
                ->withHeaders(['WWW-Authenticate' => 'Bearer error="invalid_token"']),
            $exception instanceof AuthenticationException => self::error($exception->getMessage() ?: 'Unauthenticated.', 401)
                ->withHeaders(['WWW-Authenticate' => 'Bearer']),
            $exception instanceof HttpExceptionInterface => self::httpException($exception),
            default => self::serverError($exception),
        };
    }

    private static function httpException(HttpExceptionInterface $exception): JsonResponse
    {
        $status = $exception->getStatusCode();

        $response = self::error(match ($status) {
            403 => 'You are not authorized to perform this action.',
            404 => 'Resource not found.',
            429 => 'Too many requests. Please try again later.',
            default => filled($exception->getMessage()) ? $exception->getMessage() : 'Request error.',
        }, $status);

        foreach ($exception->getHeaders() as $name => $values) {
            $response->headers->set($name, $values);
        }

        return $response;
    }

    private static function serverError(Throwable $exception): JsonResponse
    {
        if (! config('app.debug')) {
            return self::error('Server Error', 500);
        }

        return response()->json([
            'message' => $exception->getMessage(),
            'exception' => $exception::class,
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => collect($exception->getTrace())
                ->map(fn (array $frame): array => Arr::except($frame, ['args']))
                ->all(),
            'success' => false,
        ], 500);
    }

    private static function envelope(
        bool $success,
        string $message,
        int $status = 200,
        mixed $data = null,
        array $meta = [],
        mixed $errors = null
    ): JsonResponse {
        $payload = [
            'success' => $success,
            'message' => $message,
        ];

        if ($data !== null) {
            $payload['data'] = $data;
        }

        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }
}
