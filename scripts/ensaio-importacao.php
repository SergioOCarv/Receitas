<?php

// Um link do Instagram do começo ao fim: pedido, fila, leitor, IA, capa e receita (passo 56).
// Quem prepara o banco descartável e o contêiner leitor é o ensaio-importacao.sh.
foreach (['cache/data', 'views', 'sessions'] as $pasta) {
    @mkdir(__DIR__."/../sistema/storage/framework/{$pasta}", recursive: true);
}
touch('/tmp/ensaio.sqlite');
require __DIR__.'/../sistema/vendor/autoload.php';
$app = require __DIR__.'/../sistema/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('database.connections.sqlite.database') !== '/tmp/ensaio.sqlite' || config('database.default') !== 'sqlite') {
    exit("Só roda no banco descartável do ensaio.\n");
}
config(['ia.chave' => Dotenv\Dotenv::createArrayBacked(__DIR__.'/..')->load()['ANTHROPIC_API_KEY'] ?? '']);

Artisan::call('migrate', ['--force' => true]);
$ana = app(App\Acoes\CriarConta::class)->executar('Ana', 'ana@example.com', 'senha-bem-segura-1');
foreach (array_slice($argv, 1) as $link) {
    app(App\Acoes\RegistrarPedido::class)->executar($ana, $ana->livroPessoal, (string) Str::uuid(), App\Support\LinkCompartilhado::extrair($link), []);
}
echo 'Na fila: ', DB::table('jobs')->count(), PHP_EOL;
$inicio = microtime(true);
Artisan::call('queue:work', ['--queue' => 'default,importacao', '--stop-when-empty' => true, '--tries' => 1, '--timeout' => 180]);
echo Artisan::output();
printf("%.1f s, falhas na fila: %d\n", microtime(true) - $inicio, DB::table('failed_jobs')->count());

foreach (App\Models\PedidoDeImportacao::all() as $p) {
    echo "\npedido {$p->id}: {$p->situacao} | tentativas {$p->tentativas} | {$p->link} | {$p->motivo}\n";
}
foreach (App\Models\Receita::with('ingredientes', 'passos', 'tipos')->get() as $r) {
    echo "receita: {$r->titulo} | {$r->situacao} | {$r->link_origem} | foto: ".($r->foto ? 'sim' : 'não')
        ." | {$r->ingredientes->count()} ingredientes, {$r->passos->count()} passos | ".$r->tipos->pluck('nome')->implode(', ').PHP_EOL;
    echo '   ', $r->ingredientes->pluck('texto')->implode(' ; '), PHP_EOL;
    echo '   ', $r->passos->pluck('texto')->implode(' / '), PHP_EOL;
}
