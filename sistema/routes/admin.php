<?php

use App\Http\Controllers\Admin\ConviteController;
use Illuminate\Support\Facades\Route;

// Administração (design 5.12): só o administrador.
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('convites', [ConviteController::class, 'index'])->name('convites.index');
    Route::post('convites', [ConviteController::class, 'store'])->name('convites.store');
    Route::post('convites/{convite}/reenviar', [ConviteController::class, 'reenviar'])->name('convites.reenviar');
    Route::delete('convites/{convite}', [ConviteController::class, 'destroy'])->name('convites.destroy');
});
