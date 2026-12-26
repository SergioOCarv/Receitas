<?php

namespace App\Leitura;

/** Qual leitor abre cada endereço. */
class Leitores
{
    /** Nulo = não há leitor (as fotos, até o passo 55a): o pedido fica guardado até haver. */
    public function para(?string $link): ?Leitor
    {
        return match (parse_url((string) $link, PHP_URL_HOST)) {
            'instagram.com', 'www.instagram.com' => app(LeitorDoInstagram::class),
            'youtube.com', 'www.youtube.com', 'm.youtube.com', 'music.youtube.com', 'youtu.be' => app(LeitorDoYoutube::class),
            null, false => null,
            default => app(LeitorDeSite::class),
        };
    }
}
