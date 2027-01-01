<?php

declare(strict_types=1);

use App\Http\Controllers\Api\EnvironmentController as ApiEnvironmentController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\ProfileController as ApiProfileController;
use App\Http\Controllers\Api\UserController as ApiUserController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\EnvironmentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['cache.headers:private;no_store'])->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
        Route::post('login', [LoginController::class, 'login'])->name('login.post');

        Route::get('password/reset', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
        Route::post('password/email', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
        Route::get('password/reset/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
        Route::post('password/reset', [ResetPasswordController::class, 'reset'])->name('password.update');
    });

    Route::middleware('auth')->group(function (): void {
        Route::view('/', 'home')->name('home');
        Route::get('profile', [ProfileController::class, 'show'])->name('profile');
        Route::get('users', [UserController::class, 'index'])->name('users');
        Route::get('environment', [EnvironmentController::class, 'index'])->name('environment');

        Route::post('logout', [LoginController::class, 'logout'])->name('logout');

        Route::prefix('api/internal')->group(function (): void {
            Route::post('profile', [ApiProfileController::class, 'update'])->name('api.profile.update');
            Route::delete('profile/avatar', [ApiProfileController::class, 'destroyAvatar'])->name('api.profile.avatar.destroy');

            Route::get('media', [MediaController::class, 'index'])->name('api.media.index');
            Route::get('uploads/{uploadId}', [MediaController::class, 'uploadStatus'])->name('api.uploads.status');

            Route::get('users', [ApiUserController::class, 'index'])->name('api.users.index');
            Route::post('users', [ApiUserController::class, 'store'])->name('api.users.store');
            Route::put('users/{user}', [ApiUserController::class, 'update'])->name('api.users.update');
            Route::delete('users/{user}', [ApiUserController::class, 'destroy'])->name('api.users.destroy');

            Route::post('environment', [ApiEnvironmentController::class, 'update'])->name('api.environment.update');
        });
    });
});
