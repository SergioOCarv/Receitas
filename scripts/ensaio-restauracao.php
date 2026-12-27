<?php

// Parte do ensaio-restauracao.sh: monta todas as receitas do banco restaurado pelo próprio app. Mostra só números.
require __DIR__.'/../sistema/vendor/autoload.php';
(require __DIR__.'/../sistema/bootstrap/app.php')->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Receita;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

if (DB::connection()->getDatabaseName() !== 'receitas_ensaio') {
    exit(2);
}

Artisan::call('migrate:status', ['--pending' => true]);
$pendentes = substr_count(Artisan::output(), 'Pending');
$lidas = Receita::withTrashed()->get()->filter(fn (Receita $receita) => $receita->titulo !== '' && json_encode($receita->toArray()) !== false)->count();
echo "  receitas montadas pelo app: {$lidas}; migrações por fazer: {$pendentes}\n";
exit($lidas > 0 && $lidas === DB::table('receitas')->count() ? 0 : 1);
