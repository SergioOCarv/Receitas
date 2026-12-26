<?php

namespace App\Leitura;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * A legenda de um post (passo 54). O Instagram só a mostra num navegador de verdade, que roda no
 * contêiner "leitor" (producao/leitor).
 */
class LeitorDoInstagram implements Leitor
{
    /** O leitor desiste antes, em uns 35 segundos. */
    private const SEGUNDOS = 60;

    private const MOTIVOS = [
        'login' => 'O Instagram pediu login para mostrar o post.',
        'indisponivel' => 'O post do Instagram foi apagado ou é privado.',
        'nao_e_post' => 'O link do Instagram não é de um post.',
        'tempo' => 'O Instagram demorou demais para responder.',
    ];

    public function ler(string $link): TextoLido
    {
        try {
            $lido = Http::connectTimeout(5)->timeout(self::SEGUNDOS)
                ->post(config('services.leitor.url').'/instagram', ['endereco' => $link])
                ->json();
        } catch (ConnectionException) {
            $lido = null;
        }

        if (! is_string($lido['legenda'] ?? null) || ! is_string($lido['endereco'] ?? null)) {
            throw new FalhaDeLeitura(self::MOTIVOS[$lido['erro'] ?? ''] ?? 'O app não conseguiu ler o Instagram agora. Tente de novo mais tarde.');
        }

        $legenda = $this->soALegenda($lido['legenda']);
        if ($legenda === '') {
            throw new FalhaDeLeitura('O post do Instagram não tem legenda.');
        }

        return new TextoLido($legenda, $lido['endereco'], $lido['foto'] ?? null);
    }

    /** Vem assim: 10 likes, 2 comments - perfil no May 1, 2026: "legenda". */
    private function soALegenda(string $descricao): string
    {
        if (! preg_match('/^[\d.,]+\s?\w* [^\n"-]{1,60} - [\w.]+ [^\n":]{1,40}(?::\s*"(.*?)"?\.?\s*)?$/su', $descricao, $partes)) {
            return trim($descricao);
        }

        return trim($partes[1] ?? '');
    }
}
