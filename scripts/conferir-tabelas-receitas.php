<?php

// Confere no MariaDB de testes as tabelas do passo 29: tipos gravados, chaves e restrições.
// Uso: scripts/dc.sh php ../scripts/conferir-tabelas-receitas.php

require __DIR__.'/../sistema/vendor/autoload.php';
$app = require __DIR__.'/../sistema/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

echo 'Banco: '.DB::connection()->getDriverName().' / '.DB::connection()->getDatabaseName().PHP_EOL;
echo 'Tipos: '.DB::table('tipos')->count().' ('.DB::table('tipos')->orderBy('ordem')->pluck('slug')->implode(', ').')'.PHP_EOL;

$banco = DB::connection()->getDatabaseName();
$chaves = DB::select(
    'SELECT k.TABLE_NAME tabela, k.COLUMN_NAME coluna, k.REFERENCED_TABLE_NAME ref, r.DELETE_RULE regra
       FROM information_schema.KEY_COLUMN_USAGE k
       JOIN information_schema.REFERENTIAL_CONSTRAINTS r
         ON r.CONSTRAINT_NAME = k.CONSTRAINT_NAME AND r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
      WHERE k.TABLE_SCHEMA = ? AND k.TABLE_NAME IN ("livro_membros","receitas","ingredientes","passos","receita_tipo","favoritos")
      ORDER BY k.TABLE_NAME, k.COLUMN_NAME',
    [$banco]
);
foreach ($chaves as $c) {
    echo "  {$c->tabela}.{$c->coluna} -> {$c->ref} ({$c->regra})".PHP_EOL;
}

$colacao = DB::selectOne('SELECT TABLE_COLLATION c FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = "ingredientes"', [$banco]);
echo 'Colação de ingredientes: '.$colacao->c.PHP_EOL;
