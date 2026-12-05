<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Exceptions\JWTException;

class EnsureTokenVersionIsValid
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('api');
        $user = $guard->user();

        if ($user === null) {
            throw new AuthenticationException('Unauthenticated.');
        }

        try {
            $version = (int) $guard->payload()->get('ver', 0);
        } catch (JWTException) {
            throw new AuthenticationException('Invalid or expired authentication token.');
        }

        $user->assertTokenVersion($version);

        return $next($request);
    }
}
