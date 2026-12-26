<?php

namespace App\Leitura;

/** Qual leitor abre cada endereço. Entra aqui o do YouTube (passo 53). */
class Leitores
{
    /** Nulo = ainda não há leitor: o pedido fica guardado até haver. */
    public function para(?string $link): ?Leitor
    {
        return match (parse_url((string) $link, PHP_URL_HOST)) {
            'instagram.com', 'www.instagram.com' => app(LeitorDoInstagram::class),
            // Sem o leitor do YouTube, a página do vídeo viraria rascunho à toa: espera.
            'youtube.com', 'www.youtube.com', 'm.youtube.com', 'music.youtube.com', 'youtu.be', null, false => null,
            default => app(LeitorDeSite::class),
        };
    }
}
