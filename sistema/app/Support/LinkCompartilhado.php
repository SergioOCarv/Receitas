<?php

namespace App\Support;

/**
 * O link que chega pelo Compartilhar (passo 50): vem no meio de um texto e cheio de parâmetros
 * de rastreio. Aqui ele é achado e limpo, para guardar e para reconhecer o mesmo link depois.
 */
final class LinkCompartilhado
{
    private const MAXIMO = 2048;

    private const RASTREIO = '/^(?:igshid|igsh|utm_.*|gclid|gbraid|wbraid|gad_.*|gclsrc|fbclid|srsltid)$/i';

    /** O primeiro link http(s) dos textos, na ordem dada, já limpo; nulo se não houver. */
    public static function extrair(?string ...$textos): ?string
    {
        foreach ($textos as $texto) {
            if (preg_match('~https?://[^\s<>"]+~iu', (string) $texto, $achado)) {
                // O tamanho vem antes de tudo: a limpeza de um texto enorme prenderia o servidor.
                return strlen($achado[0]) > self::MAXIMO ? null : self::limpar(self::semPontuacaoNoFim($achado[0]));
            }
        }

        return null;
    }

    /** Resumo que é igual para o mesmo endereço, com ou sem www, https, barra final e rastreio. */
    public static function chave(?string $link): ?string
    {
        $limpo = self::extrair($link);

        return $limpo ? hash('sha256', rtrim(preg_replace('~^https?://(?:www\.)?~', '', $limpo), '/')) : null;
    }

    private static function limpar(string $link): ?string
    {
        $partes = parse_url($link);

        // Usuário no endereço ("banco.com@golpe.com") só serve para enganar.
        if (! $partes || empty($partes['host']) || isset($partes['user'])) {
            return null;
        }

        $host = strtolower($partes['host']);
        $caminho = $partes['path'] ?? '';
        $consulta = $partes['query'] ?? '';

        if ($video = self::videoDoYoutube($host, $caminho, $consulta)) {
            return "https://www.youtube.com/watch?v={$video}";
        }

        // Parte a parte, sem decodificar: os parâmetros que ficam saem como entraram.
        $consulta = implode('&', array_filter(
            explode('&', $consulta),
            fn (string $parte) => $parte !== '' && ! preg_match(self::RASTREIO, explode('=', $parte, 2)[0]),
        ));

        return strtolower($partes['scheme']).'://'.$host
            .(isset($partes['port']) ? ":{$partes['port']}" : '')
            .$caminho
            .($consulta === '' ? '' : "?{$consulta}");
    }

    private static function videoDoYoutube(string $host, string $caminho, string $consulta): ?string
    {
        $host = preg_replace('/^(?:www|m)\./', '', $host);
        parse_str($consulta, $parametros);

        $id = match (true) {
            $host === 'youtu.be' => ltrim($caminho, '/'),
            $host === 'youtube.com' && preg_match('~^/(?:shorts|live)/([^/]+)~', $caminho, $achado) === 1 => $achado[1],
            $host === 'youtube.com' && $caminho === '/watch' => $parametros['v'] ?? null,
            default => null,
        };

        return is_string($id) && preg_match('/^[\w-]{11}$/', $id) ? $id : null;
    }

    /** "Veja https://site.com/bolo." e "(https://site.com/bolo)": o fim é da frase, não do link. */
    private static function semPontuacaoNoFim(string $link): string
    {
        $link = preg_replace('/[.,;:!?…»”’\'\]]+$/u', '', $link);

        while (str_ends_with($link, ')') && substr_count($link, ')') > substr_count($link, '(')) {
            $link = preg_replace('/[.,;:!?]*\)$/', '', $link);
        }

        return $link;
    }
}
