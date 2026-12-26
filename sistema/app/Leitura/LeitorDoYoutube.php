<?php

namespace App\Leitura;

use App\Support\LinkCompartilhado;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Vídeos do YouTube (passo 53). O título e a descrição vêm da página; a fala, do contêiner "leitor",
 * porque o YouTube só a entrega a ferramentas próprias (o yt-dlp).
 */
class LeitorDoYoutube implements LeitorComFala
{
    /** O leitor desiste antes, em uns 53 segundos, contando a pausa entre dois vídeos. */
    private const SEGUNDOS = 60;

    private const LIMITE = 'O YouTube limitou a leitura. Tente de novo mais tarde.';

    private const INDISPONIVEL = 'O vídeo do YouTube foi apagado ou é privado.';

    private const MOTIVOS = [
        'sem_legenda' => 'A descrição do vídeo não tem a receita, e ele não tem legenda para o app ler.',
        'limite' => self::LIMITE,
        'indisponivel' => self::INDISPONIVEL,
        'tempo' => 'O YouTube demorou demais para responder.',
    ];

    public function __construct(private readonly BuscadorSeguro $buscador) {}

    public function ler(string $link): TextoLido
    {
        $endereco = LinkCompartilhado::extrair($link);
        if (! preg_match('~^https://www\.youtube\.com/watch\?v=[\w-]{11}$~D', (string) $endereco)) {
            throw new FalhaDeLeitura('O link do YouTube não é de um vídeo.');
        }

        $dados = $this->dados($this->buscador->pagina($endereco)->corpo);
        $video = $dados['videoDetails'] ?? null;

        if (! is_string($video['title'] ?? null)) {
            throw new FalhaDeLeitura(match ($dados['playabilityStatus']['status'] ?? null) {
                'ERROR', 'UNPLAYABLE' => self::INDISPONIVEL,
                // Também é o que ele responde quando desconfia de leitura automática.
                'LOGIN_REQUIRED' => 'O YouTube pediu login para mostrar o vídeo.',
                default => 'O app não conseguiu ler o YouTube agora. Tente de novo mais tarde.',
            });
        }

        $descricao = is_string($video['shortDescription'] ?? null) ? trim($video['shortDescription']) : '';
        $fotos = $video['thumbnail']['thumbnails'] ?? [];
        $foto = is_array($fotos) ? (end($fotos)['url'] ?? null) : null;

        return new TextoLido(
            "Origem: vídeo do YouTube\nTítulo: {$video['title']}\nDescrição:\n{$descricao}",
            $endereco,
            is_string($foto) ? $foto : null,
        );
    }

    public function comFala(TextoLido $lido): TextoLido
    {
        try {
            $resposta = Http::connectTimeout(5)->timeout(self::SEGUNDOS)
                ->post(config('services.leitor.url').'/youtube', ['endereco' => $lido->endereco])
                ->json();
        } catch (ConnectionException) {
            $resposta = null;
        }

        if (! is_string($resposta['fala'] ?? null)) {
            throw new FalhaDeLeitura(self::MOTIVOS[$resposta['erro'] ?? ''] ?? 'O app não conseguiu ler a fala do vídeo agora. Tente de novo mais tarde.');
        }

        return new TextoLido("{$lido->texto}\nTranscrição da fala:\n{$resposta['fala']}", $lido->endereco, $lido->foto);
    }

    /** @return array<string, mixed> o que a página entrega ao tocador de vídeo */
    private function dados(string $pagina): array
    {
        if (! preg_match('/ytInitialPlayerResponse\s*=\s*(?=\{)/', $pagina, $achado, PREG_OFFSET_CAPTURE)) {
            return [];
        }
        $inicio = $achado[0][1] + strlen($achado[0][0]);

        // O fim é o primeiro "};" que fecha um JSON certo: a descrição também pode ter "};".
        for ($fim = $inicio, $n = 0; $n < 20 && ($fim = strpos($pagina, '};', $fim)) !== false; $n++) {
            $dados = json_decode(substr($pagina, $inicio, ++$fim - $inicio), true);
            if (is_array($dados)) {
                return $dados;
            }
        }

        return [];
    }
}
