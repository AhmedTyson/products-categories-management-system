<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function (): void {
    Route::controller(AuthController::class)->group(function (): void {
        Route::post('/register', 'register')->middleware('throttle:auth-register');
        Route::post('/login', 'login')->middleware('throttle:auth-login');
        Route::post('/refresh', 'refresh')->middleware('throttle:auth-refresh');
    });
});

Route::middleware(['auth:api', 'token.valid', 'throttle:api'])->group(function (): void {
    Route::prefix('auth')->controller(AuthController::class)->group(function (): void {
        Route::post('/logout', 'logout')->name('auth.logout');
    });

    Route::prefix('user')->controller(AuthController::class)->group(function (): void {
        Route::patch('/password', 'changePassword')->name('user.change-password');
    });
});
