<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\PasswordResetController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function (): void {
    Route::controller(AuthController::class)->group(function (): void {
        Route::post('/register', 'register')->middleware('throttle:auth-register');
        Route::post('/login', 'login')->middleware('throttle:auth-login');
        Route::post('/refresh', 'refresh')->middleware('throttle:auth-refresh');
    });

    Route::controller(PasswordResetController::class)->group(function (): void {
        Route::post('/forgot-password', 'forgotPassword')->middleware('throttle:auth-forgot-password');
        Route::post('/reset-password', 'resetPassword')->middleware('throttle:auth-reset-password');
    });
});

Route::middleware(['auth:api', 'token.valid', 'throttle:api'])->group(function (): void {
    Route::prefix('auth')->controller(AuthController::class)->group(function (): void {
        Route::post('/logout', 'logout')->name('auth.logout');
    });

    Route::prefix('user')->controller(AuthController::class)->group(function (): void {
        Route::patch('/password', 'changePassword')->name('user.change-password');
    });

    Route::prefix('categories')->controller(CategoryController::class)->group(function (): void {
        Route::get('/trashed', 'trashed')->name('categories.trashed');
        Route::post('/{category}/restore', 'restore')->withTrashed()->name('categories.restore');
        Route::delete('/{category}/force', 'forceDestroy')->withTrashed()->name('categories.force-destroy');
    });

    Route::apiResource('categories', CategoryController::class);
});
