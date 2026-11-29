<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Endereço inicial do app instalado (start_url do manifest). O painel exige login:
// quem não entrou cai na tela de login; quem já entrou vai direto para o painel.
Route::redirect('/', 'dashboard')->name('home');

Route::get('dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware('auth')->name('dashboard');

// Página de conferência do tema visual (passo 10). Só existe no ambiente local.
if (app()->isLocal()) {
    Route::get('amostra', fn () => Inertia::render('Amostra'))->name('amostra');
}

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
require __DIR__.'/admin.php';
