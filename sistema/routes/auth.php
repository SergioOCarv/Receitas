<?php

use App\Http\Controllers\AceitarConviteController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use Illuminate\Support\Facades\Route;

// Sem cadastro aberto: as contas são criadas só por convite do administrador (design 5.1).
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:pedir-link')
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:nova-senha')
        ->name('password.store');

    // Link do e-mail de convite (passo 22).
    Route::middleware('throttle:10,1')->group(function () {
        Route::get('convite/{token}', [AceitarConviteController::class, 'mostrar'])
            ->name('convite.mostrar');

        Route::post('convite/{token}', [AceitarConviteController::class, 'aceitar'])
            ->name('convite.aceitar');
    });
});

// Sem verificação de e-mail (passo 18): a conta nasce por convite, e o e-mail já é conhecido.
Route::middleware('auth')->group(function () {
    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
