<?php

use App\Http\Controllers\ContaController;
use Illuminate\Support\Facades\Route;

// Opções do usuário (passo 24). Foto e senha entram nos passos 25 e 26.
Route::middleware('auth')->group(function () {
    Route::get('conta', [ContaController::class, 'opcoes'])->name('conta');
    Route::patch('conta/nome', [ContaController::class, 'atualizarNome'])->name('conta.nome');
    Route::post('conta/foto', [ContaController::class, 'salvarFoto'])->name('conta.foto');
    Route::delete('conta/foto', [ContaController::class, 'tirarFoto'])->name('conta.foto.tirar');
});
