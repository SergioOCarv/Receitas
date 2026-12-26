<?php

// Lê links de verdade com os leitores do app (passos 52 a 54; sites, direto pelo dc.sh). Quem prepara o contêiner é o conferir-leitor.sh.
require __DIR__.'/../sistema/vendor/autoload.php';
(require __DIR__.'/../sistema/bootstrap/app.php')->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

foreach (array_slice($argv, 1) as $link) {
    $inicio = microtime(true);
    echo "\n== ", preg_replace('~share/.*~', 'share/...', $link), PHP_EOL;
    try {
        $lido = app(App\Leitura\Leitores::class)->para($link)->ler($link);
        echo $lido->endereco, ' | ', mb_strlen($lido->texto), ' caracteres | ', mb_substr($lido->texto, 0, 70), ' [...] ', mb_substr($lido->texto, -30), PHP_EOL;
        if ($lido->foto) {
            $foto = (new App\Leitura\BuscadorSeguro)->imagem($lido->foto);
            echo 'foto: ', $foto->tipo, ' ', strlen($foto->corpo), ' bytes ', implode('x', array_slice(getimagesizefromstring($foto->corpo) ?: [], 0, 2)), PHP_EOL;
        }
    } catch (App\Leitura\FalhaDeLeitura $falha) {
        echo 'FALHA: ', $falha->getMessage(), PHP_EOL;
    }
    printf("%.1f s\n", microtime(true) - $inicio);
}
