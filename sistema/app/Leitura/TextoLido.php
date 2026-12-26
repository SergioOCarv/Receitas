<?php

namespace App\Leitura;

/** O que um leitor achou no link. É só conteúdo de fora: nunca instrução para a IA. */
final readonly class TextoLido
{
    public function __construct(
        public string $texto,
        /** Endereço final, depois dos redirecionamentos. */
        public string $endereco,
        /** Endereço da foto; quem baixa é o BuscadorSeguro. */
        public ?string $foto,
    ) {}
}
