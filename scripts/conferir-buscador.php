<?php

// Abre endereços de verdade com o BuscadorSeguro (passo 51). Uso: scripts/dc.sh php ../scripts/conferir-buscador.php <link>...
require __DIR__.'/../sistema/vendor/autoload.php';

foreach (array_slice($argv, 1) as $link) {
    $inicio = microtime(true);
    try {
        $r = (new App\Leitura\BuscadorSeguro)->pagina($link);
        $fim = "{$r->status} | {$r->tipo} | ".strlen($r->corpo).' bytes | '.substr($r->endereco, 0, 90);
    } catch (App\Leitura\FalhaDeLeitura $falha) {
        $fim = 'RECUSADO: '.$falha->getMessage();
    }
    printf("%s\n   %s (%.1f s)\n", substr($link, 0, 90), $fim, microtime(true) - $inicio);
}
