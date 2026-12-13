<?php

use App\Http\Controllers\ReceitaController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Endereço inicial do app instalado (start_url do manifest). A lista exige login:
// quem não entrou cai na tela de login; quem já entrou vai direto para as receitas.
Route::redirect('/', 'receitas')->name('home');

// Endereço antigo da tela inicial (até o passo 30): quem tiver um link guardado não se perde.
Route::redirect('dashboard', 'receitas');

Route::middleware('auth')->group(function () {
    Route::get('receitas', [ReceitaController::class, 'index'])->name('receitas.index');
    Route::get('receitas/nova', [ReceitaController::class, 'create'])->name('receitas.create');
    Route::post('receitas', [ReceitaController::class, 'store'])->name('receitas.store');
    Route::get('receitas/{receita}', [ReceitaController::class, 'show'])->whereNumber('receita')->name('receitas.show');

    // A permissão vai na rota para ser conferida antes da validação: quem não participa do
    // livro recebe 404 mesmo mandando dados inválidos.
    Route::controller(ReceitaController::class)->prefix('receitas/{receita}')->whereNumber('receita')->group(function () {
        Route::get('editar', 'edit')->can('editar', 'receita')->name('receitas.edit');
        Route::put('/', 'update')->can('editar', 'receita')->name('receitas.update');
        Route::get('apagar', 'confirmarApagar')->can('apagar', 'receita')->name('receitas.confirmar-apagar');
        Route::delete('/', 'destroy')->can('apagar', 'receita')->name('receitas.destroy');
    });
});

// Página de conferência do tema visual (passo 10). Só existe no ambiente local.
if (app()->isLocal()) {
    Route::get('amostra', fn () => Inertia::render('Amostra'))->name('amostra');
}

require __DIR__.'/conta.php';
require __DIR__.'/auth.php';
require __DIR__.'/admin.php';
