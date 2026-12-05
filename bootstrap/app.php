<?php

use App\Http\ApiResponse;
use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\EnsureTokenVersionIsValid;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'token.valid' => EnsureTokenVersionIsValid::class,
        ]);

        
        $middleware->redirectGuestsTo(null);

        $middleware->api(prepend: [
            AddSecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $isApi = static fn (Request $request): bool => $request->is('api/*') || $request->expectsJson();

        $exceptions->shouldRenderJsonWhen($isApi);

        $exceptions->render(fn (Throwable $exception, Request $request): ?JsonResponse => $isApi($request)
            ? ApiResponse::fromException($exception)
            : null);
    })->create();
