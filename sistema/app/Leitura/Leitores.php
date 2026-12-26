<?php

namespace App\Leitura;

/** Qual leitor abre cada endereço. Entram aqui o de sites (passo 52) e o do YouTube (passo 53). */
class Leitores
{
    /** Nulo = ainda não há leitor: o pedido fica guardado até haver. */
    public function para(?string $link): ?Leitor
    {
        return match (parse_url((string) $link, PHP_URL_HOST)) {
            'instagram.com', 'www.instagram.com' => app(LeitorDoInstagram::class),
            default => null,
        };
    }
}
