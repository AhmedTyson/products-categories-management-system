<?php

use App\Http\Controllers\Controller;
use App\Http\Middleware\AddSecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Exceptions\JWTException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(prepend: [
            AddSecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $isApi = static fn (Request $request): bool => $request->is('api/*') || $request->expectsJson();

        $exceptions->shouldRenderJsonWhen($isApi);

        $exceptions->render(function (JWTException $exception, Request $request) use ($isApi): ?JsonResponse {
            if (! $isApi($request)) {
                return null;
            }

            return Controller::error('Invalid or expired authentication token.', 401);
        });

        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) use ($isApi): Response {
            if (! $response instanceof JsonResponse || ! $isApi($request)) {
                return $response;
            }

            $payload = $response->getData(true);

            if (! is_array($payload) || array_key_exists('success', $payload)) {
                return $response;
            }

            $status = $response->getStatusCode();

            $message = match ($status) {
                403 => 'You are not authorized to perform this action.',
                404 => 'Resource not found.',
                429 => 'Too many requests. Please try again later.',
                default => filled($payload['message'] ?? null) ? $payload['message'] : 'Request error.',
            };

            $final = $status >= 500 && config('app.debug')
                ? Controller::debug($response, $payload, $message)
                : Controller::error($message, $status, $payload['errors'] ?? null);

            foreach (['Retry-After', 'X-RateLimit-Limit', 'X-RateLimit-Remaining', 'X-RateLimit-Reset'] as $header) {
                if ($response->headers->has($header)) {
                    $final->headers->set($header, $response->headers->get($header));
                }
            }

            return $final;
        });
    })->create();
