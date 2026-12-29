<?php

// Extrai receitas de verdade com o Claude (passos 55 e 55a). GASTA da chave da API: cerca de US$ 0,001 por leitura.
// A letra cursiva passa para o modelo mais forte, como no app (C-128): cerca de US$ 0,02.
// Uso: scripts/dc.sh php ../scripts/conferir-ia.php <arquivo de texto ou foto>...
//      Fotos do mesmo envio vão juntas, separadas por vírgula: pagina1.jpg,pagina2.jpg
// (a chave vem do .env da raiz, sem ser mostrada)
require __DIR__.'/../sistema/vendor/autoload.php';
(require __DIR__.'/../sistema/bootstrap/app.php')->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$uso = [];
$pilha = GuzzleHttp\HandlerStack::create();
$pilha->push(GuzzleHttp\Middleware::mapResponse(function ($resposta) use (&$uso) {
    $corpo = (string) $resposta->getBody();
    $lida = json_decode($corpo, true);
    $uso[] = ['modelo' => str_contains($lida['model'] ?? '', 'sonnet') ? config('ia.modelo_da_manuscrita') : config('ia.modelo'), ...($lida['usage'] ?? [])];

    return $resposta->withBody(GuzzleHttp\Psr7\Utils::streamFor($corpo));
}));
$chave = Dotenv\Dotenv::createArrayBacked(__DIR__.'/..')->load()['ANTHROPIC_API_KEY'] ?? '';
$extrator = new App\Ia\ExtratorClaude($chave === '' ? null : new Anthropic\Client(apiKey: $chave, requestOptions: [
    'transporter' => new GuzzleHttp\Client(['handler' => $pilha, 'timeout' => 60, 'http_errors' => false]),
]), config('ia.modelo'));

$total = 0;
foreach (array_slice($argv, 1) as $arquivo) {
    $inicio = microtime(true);
    $uso = [];
    echo "\n== ", basename($arquivo), PHP_EOL;
    try {
        if (preg_match('/\.(jpe?g|png|webp|heic)$/i', $arquivo)) {
            $paginas = array_map(app(App\Acoes\PrepararPagina::class)->jpeg(...), explode(',', $arquivo));
            $leitura = $extrator->dasPaginas($paginas);
            if ($leitura->situacao === App\Ia\LeituraDePaginas::MANUSCRITA) {
                echo 'manuscrita: lendo com '.config('ia.modelo_da_manuscrita'), PHP_EOL;
                $leitura = $extrator->daManuscrita($paginas);
            }
            echo "{$leitura->situacao} | {$leitura->explicacao}", PHP_EOL;
            $receitas = $leitura->receitas;
        } else {
            $receitas = [$extrator->doTexto(file_get_contents($arquivo))];
        }
        foreach ($receitas as $r) {
            echo "{$r->titulo} | porções: {$r->porcoes} | tempo: {$r->tempo} | idioma: {$r->idioma} | tipos: ", implode(', ', $r->tipos), PHP_EOL;
            echo count($r->ingredientes), ' ingredientes: ', implode(' ; ', $r->ingredientes), PHP_EOL;
            echo count($r->passos), ' passos: ', implode(' / ', array_map(fn ($p) => mb_substr($p, 0, $argc > 2 ? 45 : 2000), $r->passos)), PHP_EOL;
            echo $r->preparoIncompleto ? 'PREPARO INCOMPLETO'.PHP_EOL : '';
            echo $r->duvidas() ? 'dúvidas: '.json_encode($r->duvidas(), JSON_UNESCAPED_UNICODE).PHP_EOL : '';
        }
    } catch (App\Leitura\FalhaDeLeitura $falha) {
        echo 'FALHA: ', $falha->getMessage(), PHP_EOL;
    }
    foreach ($uso as $u) {
        $custo = App\Ia\Preco::microdolares($u['modelo'], $u['input_tokens'] ?? 0, $u['output_tokens'] ?? 0) / 1e6;
        $total += $custo;
        printf("%s: %d + %d tokens, US$ %.5f\n", $u['modelo'], $u['input_tokens'] ?? 0, $u['output_tokens'] ?? 0, $custo);
    }
    printf("%.1f s\n", microtime(true) - $inicio);
}
printf("\nTotal: US$ %.5f\n", $total);
