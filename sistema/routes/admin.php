<?php

use App\Http\Controllers\Admin\ConviteController;
use App\Http\Controllers\Admin\IndicacaoController;
use App\Http\Controllers\Admin\LimiteController;
use App\Http\Controllers\Admin\PainelController;
use App\Http\Controllers\Admin\PessoaController;
use App\Http\Controllers\Admin\SaldoController;
use Illuminate\Support\Facades\Route;

// Administração (design 5.12): só o administrador.
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', PainelController::class)->name('painel');
    Route::get('pessoas', [PessoaController::class, 'index'])->name('pessoas');
    Route::post('pessoas/{pessoa}/bloquear', [PessoaController::class, 'bloquear'])->name('pessoas.bloquear');
    Route::post('pessoas/{pessoa}/desbloquear', [PessoaController::class, 'desbloquear'])->name('pessoas.desbloquear');
    Route::get('limites', [LimiteController::class, 'edit'])->name('limites');
    Route::put('limites', [LimiteController::class, 'update'])->name('limites.salvar');
    Route::post('saldo', SaldoController::class)->name('saldo');

    Route::get('convites', [ConviteController::class, 'index'])->name('convites.index');
    Route::post('convites', [ConviteController::class, 'store'])->name('convites.store');
    Route::post('convites/{convite}/reenviar', [ConviteController::class, 'reenviar'])->name('convites.reenviar');
    Route::delete('convites/{convite}', [ConviteController::class, 'destroy'])->name('convites.destroy');

    Route::post('indicacoes/{indicacao}/convidar', [IndicacaoController::class, 'convidar'])->whereNumber('indicacao')->name('indicacoes.convidar');
    Route::post('indicacoes/{indicacao}/recusar', [IndicacaoController::class, 'recusar'])->whereNumber('indicacao')->name('indicacoes.recusar');
});
