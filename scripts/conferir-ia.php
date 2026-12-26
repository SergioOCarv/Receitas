<?php

// Extrai receitas de verdade com o Claude (passos 55 e 55a). GASTA da chave da API: cerca de US$ 0,001 por leitura.
// Uso: scripts/dc.sh php ../scripts/conferir-ia.php <arquivo de texto ou foto>...
//      Fotos do mesmo envio vão juntas, separadas por vírgula: pagina1.jpg,pagina2.jpg
// (a chave vem do .env da raiz, sem ser mostrada)
require __DIR__.'/../sistema/vendor/autoload.php';
(require __DIR__.'/../sistema/bootstrap/app.php')->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$uso = [];
$pilha = GuzzleHttp\HandlerStack::create();
$pilha->push(GuzzleHttp\Middleware::mapResponse(function ($resposta) use (&$uso) {
    $corpo = (string) $resposta->getBody();
    $uso = json_decode($corpo, true)['usage'] ?? [];

    return $resposta->withBody(GuzzleHttp\Psr7\Utils::streamFor($corpo));
}));
$chave = Dotenv\Dotenv::createArrayBacked(__DIR__.'/..')->load()['ANTHROPIC_API_KEY'] ?? '';
$extrator = new App\Ia\ExtratorClaude($chave === '' ? null : new Anthropic\Client(apiKey: $chave, requestOptions: [
    'transporter' => new GuzzleHttp\Client(['handler' => $pilha, 'timeout' => 50, 'http_errors' => false]),
]), config('ia.modelo'));

$total = 0;
foreach (array_slice($argv, 1) as $arquivo) {
    $inicio = microtime(true);
    echo "\n== ", basename($arquivo), PHP_EOL;
    try {
        if (preg_match('/\.(jpe?g|png|webp|heic)$/i', $arquivo)) {
            $leitura = $extrator->dasPaginas(array_map(app(App\Acoes\PrepararPagina::class)->jpeg(...), explode(',', $arquivo)));
            echo "{$leitura->situacao} | {$leitura->explicacao}", PHP_EOL;
            $receitas = $leitura->receitas;
        } else {
            $receitas = [$extrator->doTexto(file_get_contents($arquivo))];
        }
        foreach ($receitas as $r) {
            echo "{$r->titulo} | porções: {$r->porcoes} | tempo: {$r->tempo} | idioma: {$r->idioma} | tipos: ", implode(', ', $r->tipos), PHP_EOL;
            echo count($r->ingredientes), ' ingredientes: ', implode(' ; ', $r->ingredientes), PHP_EOL;
            echo count($r->passos), ' passos: ', implode(' / ', array_map(fn ($p) => mb_substr($p, 0, 45), $r->passos)), PHP_EOL;
            echo $r->duvidas() ? 'dúvidas: '.json_encode($r->duvidas(), JSON_UNESCAPED_UNICODE).PHP_EOL : '';
        }
    } catch (App\Leitura\FalhaDeLeitura $falha) {
        echo 'FALHA: ', $falha->getMessage(), PHP_EOL;
    }
    // Preço do Haiku 5.5 por milhão de tokens: US$ 0,10 de entrada e US$ 0,50 de saída.
    $custo = (($uso['input_tokens'] ?? 0) * 0.10 + ($uso['output_tokens'] ?? 0) * 0.50) / 1e6;
    $total += $custo;
    printf("%d + %d tokens, US$ %.5f, %.1f s\n", $uso['input_tokens'] ?? 0, $uso['output_tokens'] ?? 0, $custo, microtime(true) - $inicio);
}
printf("\nTotal: US$ %.5f\n", $total);
