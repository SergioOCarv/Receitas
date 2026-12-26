<?php

namespace App\Leitura;

/** O que um site respondeu. */
final readonly class RespostaHttp
{
    public function __construct(
        public int $status,
        /** O Content-Type, como veio. */
        public ?string $tipo,
        /** Para onde o site redireciona, como veio. */
        public ?string $destino,
        public string $corpo,
        /** Endereço final, depois dos redirecionamentos. */
        public string $endereco = '',
    ) {}
}
