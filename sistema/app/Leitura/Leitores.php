<?php

namespace App\Leitura;

/** Qual leitor abre cada endereço. */
class Leitores
{
    public function para(?string $link): Leitor
    {
        return match (parse_url((string) $link, PHP_URL_HOST)) {
            'instagram.com', 'www.instagram.com' => app(LeitorDoInstagram::class),
            'youtube.com', 'www.youtube.com', 'm.youtube.com', 'music.youtube.com', 'youtu.be' => app(LeitorDoYoutube::class),
            default => app(LeitorDeSite::class),
        };
    }
}
