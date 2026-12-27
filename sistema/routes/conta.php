<?php

use App\Http\Controllers\ContaController;
use App\Http\Controllers\IndicacaoController;
use App\Http\Controllers\LixeiraController;
use App\Http\Controllers\PerguntasController;
use Illuminate\Support\Facades\Route;

// Opções do usuário (passo 24). Foto e senha entram nos passos 25 e 26.
Route::middleware('auth')->group(function () {
    Route::get('conta', [ContaController::class, 'opcoes'])->name('conta');
    Route::patch('conta/nome', [ContaController::class, 'atualizarNome'])->name('conta.nome');
    Route::patch('conta/livro-padrao', [ContaController::class, 'atualizarLivroPadrao'])->name('conta.livro-padrao');
    Route::get('conta/indicar', [IndicacaoController::class, 'create'])->name('conta.indicar');
    Route::post('conta/indicar', [IndicacaoController::class, 'store'])->name('conta.indicar.enviar');
    Route::get('conta/perguntas', PerguntasController::class)->name('conta.perguntas');
    Route::get('conta/apagadas', [LixeiraController::class, 'index'])->name('conta.apagadas');
    Route::get('conta/senha', [ContaController::class, 'senha'])->name('conta.senha');
    Route::put('conta/senha', [ContaController::class, 'atualizarSenha'])->name('conta.senha.atualizar');
    Route::post('conta/foto', [ContaController::class, 'salvarFoto'])->name('conta.foto');
    Route::delete('conta/foto', [ContaController::class, 'tirarFoto'])->name('conta.foto.tirar');
    Route::get('conta/excluir', [ContaController::class, 'confirmarExcluir'])->name('conta.confirmar-excluir');
    Route::delete('conta', [ContaController::class, 'excluir'])->name('conta.excluir');
});
