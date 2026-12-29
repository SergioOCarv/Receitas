<?php

use App\Http\Controllers\ConferenciaController;
use App\Http\Controllers\FavoritoController;
use App\Http\Controllers\ImportacaoController;
use App\Http\Controllers\LivroController;
use App\Http\Controllers\LixeiraController;
use App\Http\Controllers\MembroController;
use App\Http\Controllers\ReceitaController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Endereço inicial do app instalado (start_url do manifest). A lista exige login:
// quem não entrou cai na tela de login; quem já entrou vai direto para as receitas.
Route::redirect('/', 'receitas')->name('home');

// Endereço antigo da tela inicial (até o passo 30): quem tiver um link guardado não se perde.
Route::redirect('dashboard', 'receitas');

// Fora do login e do CSRF (bootstrap/app.php): é o Android quem chama. Não grava nada.
Route::post('compartilhar', [ImportacaoController::class, 'semServiceWorker']);

// Página base que o celular guarda para abrir sem internet (passo 67). Não leva dado de ninguém.
Route::get('sem-conexao', fn () => Inertia::render('SemConexao'))->name('sem-conexao');

Route::middleware('auth')->group(function () {
    Route::get('compartilhar', [ImportacaoController::class, 'create'])->name('importacoes.create');
    Route::post('importacoes', [ImportacaoController::class, 'store'])->middleware('throttle:enviar-receita')->name('importacoes.store');

    Route::get('receitas/fotografar', [ImportacaoController::class, 'fotografar'])->name('importacoes.fotografar');

    Route::get('receitas', [ReceitaController::class, 'index'])->name('receitas.index');
    Route::get('receitas/nova', [ReceitaController::class, 'create'])->name('receitas.create');
    Route::post('receitas', [ReceitaController::class, 'store'])->name('receitas.store');
    Route::get('receitas/guardadas', [ReceitaController::class, 'guardadas'])->name('receitas.guardadas');
    Route::get('receitas/{receita}', [ReceitaController::class, 'show'])->whereNumber('receita')->name('receitas.show');

    // A permissão vai na rota para ser conferida antes da validação: quem não participa do
    // livro recebe 404 mesmo mandando dados inválidos.
    Route::controller(ReceitaController::class)->prefix('receitas/{receita}')->whereNumber('receita')->group(function () {
        Route::get('editar', 'edit')->can('editar', 'receita')->name('receitas.edit');
        Route::put('/', 'update')->can('editar', 'receita')->name('receitas.update');
        Route::get('apagar', 'confirmarApagar')->can('apagar', 'receita')->name('receitas.confirmar-apagar');
        Route::delete('/', 'destroy')->can('apagar', 'receita')->name('receitas.destroy');
        // Mover e copiar: o resto da regra depende do livro de destino e é conferido no controlador.
        Route::post('mover', 'mover')->can('ver', 'receita')->name('receitas.mover');
        Route::post('copiar', 'copiar')->can('ver', 'receita')->name('receitas.copiar');
        Route::post('ler-de-novo', [ImportacaoController::class, 'lerDeNovo'])->can('editar', 'receita')->name('receitas.ler-de-novo');
        Route::get('paginas/{pagina}', [ConferenciaController::class, 'pagina'])->can('conferir', 'receita')->name('receitas.pagina');
        Route::get('originais/{foto}', [ConferenciaController::class, 'original'])->can('verOriginal', 'receita')->name('receitas.original');
        Route::post('conferir', [ConferenciaController::class, 'conferir'])->can('conferir', 'receita')->name('receitas.conferir');
        Route::post('tirar-do-livro', 'tirarDoLivro')->can('tirarDoLivro', 'receita')->name('receitas.tirar-do-livro');
    });

    Route::controller(FavoritoController::class)->prefix('receitas/{receita}/favorito')->whereNumber('receita')->group(function () {
        Route::post('/', 'store')->can('favoritar', 'receita')->name('receitas.favoritar');
        Route::delete('/', 'destroy')->can('favoritar', 'receita')->name('receitas.desfavoritar');
    });

    Route::controller(LivroController::class)->prefix('livros')->group(function () {
        Route::get('/', 'index')->name('livros.index');
        Route::post('/', 'store')->name('livros.store');
        Route::get('{livro}', 'show')->whereNumber('livro')->can('ver', 'livro')->name('livros.show');
        Route::patch('{livro}', 'update')->whereNumber('livro')->can('renomear', 'livro')->name('livros.update');
        Route::get('{livro}/apagar', 'confirmarApagar')->whereNumber('livro')->can('apagar', 'livro')->name('livros.confirmar-apagar');
        Route::delete('{livro}', 'destroy')->whereNumber('livro')->can('apagar', 'livro')->name('livros.destroy');
    });

    Route::controller(MembroController::class)->prefix('livros/{livro}')->whereNumber('livro')->group(function () {
        Route::post('membros', 'store')->can('gerenciarMembros', 'livro')->middleware('throttle:adicionar-pessoa')->name('livros.membros.store');
        Route::delete('membros/{membro}', 'destroy')->whereNumber('membro')->can('gerenciarMembros', 'livro')->name('livros.membros.destroy');
        Route::get('sair', 'confirmarSair')->can('sair', 'livro')->name('livros.confirmar-sair');
        Route::post('sair', 'sair')->can('sair', 'livro')->name('livros.sair');
    });

    // Lixeira: as rotas enxergam a receita apagada (withTrashed).
    Route::controller(LixeiraController::class)->prefix('receitas/{receita}')->whereNumber('receita')->group(function () {
        Route::post('restaurar', 'restaurar')->withTrashed()->can('restaurar', 'receita')->name('receitas.restaurar');
        Route::get('de-vez', 'confirmarDeVez')->withTrashed()->can('apagarDeVez', 'receita')->name('receitas.confirmar-de-vez');
        Route::delete('de-vez', 'apagarDeVez')->withTrashed()->can('apagarDeVez', 'receita')->name('receitas.de-vez');
    });
});

// Página de conferência do tema visual (passo 10). Só existe no ambiente local.
if (app()->isLocal()) {
    Route::get('amostra', fn () => Inertia::render('Amostra'))->name('amostra');
}

require __DIR__.'/conta.php';
require __DIR__.'/auth.php';
require __DIR__.'/admin.php';
