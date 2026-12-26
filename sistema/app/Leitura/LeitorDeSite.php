<?php

namespace App\Leitura;

use App\Support\LinkCompartilhado;
use Dom\HTMLDocument;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use InvalidArgumentException;

/**
 * Páginas da internet (passo 52): os dados estruturados da receita (schema.org), quando o site os
 * publica, e o texto da página, que é onde está a receita das notícias.
 */
class LeitorDeSite implements Leitor
{
    private const MAXIMO = 30_000;

    /** Sempre sobra lugar para o texto da página. */
    private const MAXIMO_DOS_DADOS = 20_000;

    /** O resto de uma página maior que isso é ignorado: interpretar tudo esgotaria a memória da fila. */
    private const MAXIMO_DO_HTML = 2 * 1024 * 1024;

    /** Páginas comuns têm poucos milhares. Muito mais que isso prende a fila ou esgota a memória. */
    private const MAXIMO_DE_MARCAS = 50_000;

    /** Somando os blocos da página. Os de verdade têm poucas dezenas de KB. */
    private const MAXIMO_DO_JSON = 512 * 1024;

    private const PROFUNDIDADE_DO_JSON = 64;

    private const FORA_DO_TEXTO = 'head, script, style, noscript, template, svg, iframe, nav, footer, button, select, textarea, dialog';

    private const QUEBRAM_LINHA = 'address, article, aside, blockquote, br, dd, div, dl, dt, figcaption, figure, form, h1, h2, h3, h4, h5, h6, header, hr, li, main, ol, p, section, table, td, th, tr, ul';

    public function __construct(private readonly BuscadorSeguro $buscador) {}

    public function ler(string $link): TextoLido
    {
        $resposta = $this->buscador->pagina($link);

        if ($resposta->tipo && ! preg_match('~^\s*(?:text/html|application/xhtml\+xml)\b~i', $resposta->tipo)) {
            throw new FalhaDeLeitura('O link não é de uma página que o app saiba ler.');
        }

        $pagina = $this->abrir($resposta);
        $receita = $this->receitaEstruturada($pagina);
        $foto = $this->primeiroEndereco($receita['image'] ?? null)
            ?? $pagina->querySelector('meta[property="og:image"], meta[name="og:image"]')?->getAttribute('content');
        $titulo = self::linha($pagina->title);
        $texto = $this->textoDaPagina($pagina);

        if (! $receita && $texto === '') {
            throw new FalhaDeLeitura('O app não achou texto nessa página.');
        }

        $partes = array_filter([
            $titulo === '' ? '' : 'Título da página: '.mb_substr($titulo, 0, 300),
            $receita ? "Dados estruturados da receita:\n".$this->dados($receita) : '',
            $texto === '' ? '' : "Texto da página:\n{$texto}",
        ]);

        return new TextoLido(
            mb_substr(implode("\n\n", $partes), 0, self::MAXIMO),
            LinkCompartilhado::extrair($resposta->endereco) ?? $resposta->endereco,
            $this->enderecoDaFoto($foto, $resposta->endereco),
        );
    }

    private function abrir(RespostaHttp $resposta): HTMLDocument
    {
        // O aviso do servidor vale mais que o da página. Sem nenhum dos dois, o HTML mandaria ler como
        // Windows-1252, mas quase sempre é UTF-8.
        $html = substr($resposta->corpo, 0, self::MAXIMO_DO_HTML);
        if (substr_count($html, '<') > self::MAXIMO_DE_MARCAS) {
            throw new FalhaDeLeitura('A página é grande demais para o app ler.');
        }

        preg_match('/charset\s*=\s*["\']?([\w.:-]+)/i', (string) $resposta->tipo, $achado);
        $codificacao = $achado[1] ?? null;
        if (! $codificacao && mb_check_encoding(mb_strcut($resposta->corpo, 0, self::MAXIMO_DO_HTML, 'UTF-8'), 'UTF-8')) {
            $codificacao = 'UTF-8';
        }

        try {
            return HTMLDocument::createFromString($html, LIBXML_NOERROR, $codificacao);
        } catch (\ValueError) {
            return HTMLDocument::createFromString($html, LIBXML_NOERROR);
        }
    }

    /** @return ?array<string, mixed> a entrada Recipe com mais ingredientes e passos */
    private function receitaEstruturada(HTMLDocument $pagina): ?array
    {
        $melhor = null;
        $tamanho = 0;
        $resta = self::MAXIMO_DO_JSON;

        foreach ($pagina->querySelectorAll('script[type="application/ld+json" i]') as $bloco) {
            $json = $bloco->textContent;
            if (($resta -= strlen($json)) < 0) {
                break;
            }

            // Quebra de linha solta dentro de um texto é o erro mais comum desses blocos.
            $dados = json_decode(preg_replace('/[\x00-\x1F]+/', ' ', $json), true, self::PROFUNDIDADE_DO_JSON);

            foreach (is_array($dados) ? $this->receitas($dados) : [] as $receita) {
                $itens = count($this->ingredientes($receita)) + count($this->passos($receita['recipeInstructions'] ?? null));
                if ($itens > $tamanho) {
                    [$melhor, $tamanho] = [$receita, $itens];
                }
            }
        }

        return $melhor;
    }

    /** @return iterable<array<string, mixed>> as entradas Recipe, em qualquer altura do bloco */
    private function receitas(array $dados): iterable
    {
        foreach ((array) ($dados['@type'] ?? []) as $tipo) {
            if (is_string($tipo) && preg_match('~(?:^|/)Recipe$~', $tipo)) {
                yield $dados;
                break;
            }
        }

        foreach ($dados as $dentro) {
            if (is_array($dentro)) {
                yield from $this->receitas($dentro);
            }
        }
    }

    private function dados(array $receita): string
    {
        $dados = array_filter([
            'nome' => self::linhas($receita['name'] ?? null)[0] ?? null,
            'rendimento' => implode(', ', self::linhas($receita['recipeYield'] ?? null)),
            'tempo_total' => self::tempo(self::linhas($receita['totalTime'] ?? null)[0] ?? null),
            'ingredientes' => $this->ingredientes($receita),
            'passos' => $this->passos($receita['recipeInstructions'] ?? null),
        ]);

        return mb_substr(json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE), 0, self::MAXIMO_DOS_DADOS);
    }

    /** "PT480M", o formato dos dados estruturados, vira "8 h". */
    private static function tempo(?string $tempo): ?string
    {
        if (! preg_match('/^P(?:(\d{1,3})D)?(?:T(?:(\d{1,4})H)?(?:(\d{1,6})M)?(?:[\d.]+S)?)?$/', (string) $tempo, $partes)) {
            return $tempo;
        }

        $minutos = ((int) ($partes[1] ?? 0) * 24 + (int) ($partes[2] ?? 0)) * 60 + (int) ($partes[3] ?? 0);

        return implode(' ', array_filter([
            $minutos >= 60 ? intdiv($minutos, 60).' h' : null,
            $minutos % 60 ? ($minutos % 60).' min' : null,
        ])) ?: null;
    }

    /** @return list<string> */
    private function ingredientes(array $receita): array
    {
        return self::linhas($receita['recipeIngredient'] ?? $receita['ingredients'] ?? null);
    }

    /** @return list<string> os passos em ordem; o nome de cada parte ("Calda:") vem antes dos passos dela */
    private function passos(mixed $passos): array
    {
        if (! is_array($passos)) {
            return self::linhas($passos);
        }
        if (array_is_list($passos)) {
            return array_merge(...array_map($this->passos(...), $passos));
        }

        $dentro = $this->passos($passos['itemListElement'] ?? null);
        $nome = self::linhas($passos['name'] ?? null);
        if ($dentro !== []) {
            return [...($nome ? [rtrim($nome[0], ':').':'] : []), ...$dentro];
        }

        return self::linhas($passos['text'] ?? null) ?: $nome;
    }

    /** @return list<string> os textos de um campo, sem marcas de HTML, um por linha */
    private static function linhas(mixed $valor): array
    {
        $linhas = [];
        foreach (is_array($valor) ? $valor : [$valor] as $texto) {
            if (! is_string($texto) && ! is_int($texto) && ! is_float($texto)) {
                continue;
            }
            // Só o que parece marca: "< 5 g" não é. Parar no "<" seguinte evita uma busca sem fim.
            $texto = preg_replace('~</?[a-z][^<>]*>~i', "\n", (string) $texto);
            foreach (explode("\n", html_entity_decode($texto, ENT_QUOTES | ENT_HTML5)) as $linha) {
                $linhas[] = self::linha($linha);
            }
        }

        return array_values(array_filter($linhas, fn (string $linha) => $linha !== ''));
    }

    private static function linha(string $texto): string
    {
        return trim(preg_replace('/[\s\p{Z}\p{Cc}]+/u', ' ', $texto) ?? '');
    }

    /** Muda a página: é a última leitura. */
    private function textoDaPagina(HTMLDocument $pagina): string
    {
        foreach ([...$pagina->querySelectorAll(self::FORA_DO_TEXTO)] as $elemento) {
            $elemento->remove();
        }

        // As quebras do código não contam; as dos blocos, sim. "\x1E" não aparece em página nenhuma.
        foreach ([...$pagina->querySelectorAll(self::QUEBRAM_LINHA)] as $elemento) {
            $elemento->before("\x1E");
            $elemento->after("\x1E");
        }

        $linhas = array_map(self::linha(...), explode("\x1E", $pagina->body?->textContent ?? ''));

        return implode("\n", array_filter($linhas, fn (string $linha) => $linha !== ''));
    }

    /** A foto dos dados estruturados: endereço, objeto com endereço ou lista de um dos dois. */
    private function primeiroEndereco(mixed $imagem): ?string
    {
        if (! is_array($imagem)) {
            return is_string($imagem) && trim($imagem) !== '' ? $imagem : null;
        }

        return $this->primeiroEndereco($imagem['url'] ?? $imagem['contentUrl'] ?? $imagem[0] ?? null);
    }

    private function enderecoDaFoto(?string $foto, string $pagina): ?string
    {
        if ($foto === null || trim($foto) === '') {
            return null;
        }

        try {
            $endereco = UriResolver::resolve(new Uri($pagina), new Uri(trim($foto)));
        } catch (InvalidArgumentException) {
            return null;
        }

        return in_array($endereco->getScheme(), ['http', 'https'], true) ? (string) $endereco : null;
    }
}
