<?php

namespace Tests\Unit;

use App\Leitura\BuscadorSeguro;
use App\Leitura\FalhaDeLeitura;
use App\Leitura\LeitorDeSite;
use App\Leitura\RespostaHttp;
use App\Leitura\TextoLido;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** O texto e a foto de uma página de receita (passo 52). As páginas são inventadas para o teste. */
class LeitorDeSiteTest extends TestCase
{
    private const LINK = 'https://site.com.br/receitas/bolo';

    private function ler(string $html, ?string $tipo = 'text/html; charset=UTF-8', string $endereco = self::LINK): TextoLido
    {
        $buscador = new class(new RespostaHttp(200, $tipo, null, $html, $endereco)) extends BuscadorSeguro
        {
            public function __construct(private RespostaHttp $resposta) {}

            public function pagina(string $link): RespostaHttp
            {
                return $this->resposta;
            }
        };

        return (new LeitorDeSite($buscador))->ler(self::LINK);
    }

    private function comDados(mixed ...$blocos): string
    {
        $scripts = array_map(
            fn (mixed $bloco) => '<script type="application/ld+json">'.(is_string($bloco) ? $bloco : json_encode($bloco)).'</script>',
            $blocos,
        );

        return '<html><head><title>Bolo | Site</title>'.implode('', $scripts).'</head><body><p>Texto da página.</p></body></html>';
    }

    private function bolo(array $mais = []): array
    {
        return [
            '@type' => 'Recipe', 'name' => 'Bolo de coco', 'recipeYield' => '8 fatias', 'totalTime' => 'PT50M',
            'recipeIngredient' => ['3 ovos', '1 coco'],
            'recipeInstructions' => [['@type' => 'HowToStep', 'text' => 'Bata tudo.'], ['@type' => 'HowToStep', 'text' => 'Asse.']],
            ...$mais,
        ];
    }

    /** @return array<string, mixed> os dados estruturados que foram para o texto */
    private function dados(TextoLido $lido): array
    {
        $this->assertSame(1, preg_match('/^Dados estruturados da receita:\n(.+)$/m', $lido->texto, $achado), $lido->texto);

        return json_decode($achado[1], true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_dados_estruturados_simples(): void
    {
        $lido = $this->ler($this->comDados($this->bolo(['image' => 'https://img.site.com.br/bolo.jpg'])));

        $this->assertSame([
            'nome' => 'Bolo de coco', 'rendimento' => '8 fatias', 'tempo_total' => '50 min',
            'ingredientes' => ['3 ovos', '1 coco'], 'passos' => ['Bata tudo.', 'Asse.'],
        ], $this->dados($lido));
        $this->assertStringStartsWith("Título da página: Bolo | Site\n", $lido->texto);
        $this->assertStringContainsString('Texto da página.', $lido->texto);
        $this->assertSame('https://img.site.com.br/bolo.jpg', $lido->foto);
        $this->assertSame(self::LINK, $lido->endereco);
    }

    public function test_dados_dentro_de_graph_e_com_mais_de_um_tipo(): void
    {
        $lido = $this->ler($this->comDados(['@graph' => [['@type' => 'WebPage'], $this->bolo(['@type' => ['Recipe', 'NewsArticle']])]]));

        $this->assertSame('Bolo de coco', $this->dados($lido)['nome']);
    }

    public function test_passos_em_secoes_levam_o_nome_da_parte(): void
    {
        $lido = $this->ler($this->comDados($this->bolo(['recipeInstructions' => [
            ['@type' => 'HowToSection', 'name' => 'Calda', 'itemListElement' => [['@type' => 'HowToStep', 'text' => 'Derreta o açúcar.']]],
            ['@type' => 'HowToSection', 'name' => 'Pudim', 'itemListElement' => [['@type' => 'HowToStep', 'name' => 'Bata os ovos.']]],
        ]])));

        $this->assertSame(['Calda:', 'Derreta o açúcar.', 'Pudim:', 'Bata os ovos.'], $this->dados($lido)['passos']);
    }

    public function test_passos_num_texto_so_com_marcas_de_html(): void
    {
        $lido = $this->ler($this->comDados($this->bolo(['recipeInstructions' => '<p>Bata o a&ccedil;&uacute;car.</p><p>Asse a 180 &deg;C.</p>'])));

        $this->assertSame(['Bata o açúcar.', 'Asse a 180 °C.'], $this->dados($lido)['passos']);
    }

    #[DataProvider('tempos')]
    public function test_tempo_por_extenso(string $noSite, ?string $esperado): void
    {
        $this->assertSame($esperado, $this->dados($this->ler($this->comDados($this->bolo(['totalTime' => $noSite]))))['tempo_total'] ?? null);
    }

    public static function tempos(): array
    {
        return [
            'só minutos' => ['PT480M', '8 h'], 'horas e minutos' => ['PT1H20M', '1 h 20 min'], 'com dias' => ['P1DT2H', '26 h'],
            'com segundos' => ['PT45M0S', '45 min'], 'zero' => ['PT0M', null], 'já por extenso' => ['1 hora', '1 hora'],
        ];
    }

    public function test_entre_duas_receitas_fica_a_mais_completa(): void
    {
        $resumo = ['@type' => 'Recipe', 'name' => 'Resumo', 'recipeIngredient' => ['3 ovos']];

        $this->assertSame('Bolo de coco', $this->dados($this->ler($this->comDados($resumo, $this->bolo())))['nome']);
    }

    public function test_bloco_invalido_nao_atrapalha_e_quebra_de_linha_no_texto_e_aceita(): void
    {
        $quebrado = '{"@type": "Recipe", "name": ';
        $comQuebra = '{"@type": "Recipe", "name": "Pudim", "recipeIngredient": ["1 lata de'."\n".'leite"]}';

        $lido = $this->ler($this->comDados($quebrado, $comQuebra));
        $this->assertSame(['nome' => 'Pudim', 'ingredientes' => ['1 lata de leite']], $this->dados($lido));

        $this->assertStringNotContainsString('Dados estruturados', $this->ler($this->comDados($quebrado))->texto);
    }

    /** O "<" escrito como \u003c não aparece na conta de marcações da página. */
    public function test_dados_feitos_para_travar_nao_prendem_a_fila(): void
    {
        $inicio = microtime(true);
        $marcas = '{"@type":"Recipe","recipeIngredient":["1 ovo '.str_repeat('\\u003ca', 60_000).'"]}';
        $this->assertStringContainsString('1 ovo', $this->ler($this->comDados($marcas))->texto);
        $this->assertLessThan(2, microtime(true) - $inicio);
    }

    public function test_dados_grandes_ou_fundos_demais_sao_ignorados(): void
    {
        $grandes = json_encode($this->bolo(['description' => str_repeat('a', 600_000)]));
        $fundos = str_repeat('[', 70).json_encode($this->bolo()).str_repeat(']', 70);

        foreach ([$grandes, $fundos] as $bloco) {
            $texto = $this->ler($this->comDados($bloco))->texto;
            $this->assertStringNotContainsString('Dados estruturados', $texto);
            $this->assertStringContainsString('Texto da página.', $texto);
        }
    }

    public function test_noticia_sem_dados_da_o_texto_sem_menus_nem_scripts(): void
    {
        $lido = $this->ler(<<<'HTML'
            <html><head><title>Misto-quente de forno</title><meta property="og:image" content="/img/misto.png?a=1&amp;b=2"><style>.x{}</style></head>
            <body><nav>Menu do site</nav><h1>Misto-quente</h1><p>Leve   ao
            <b>forno</b>.</p><ul><li>4 fatias de p&atilde;o</li><li>Queijo</li></ul>linha um<br>linha dois
            <script>var x = 'script';</script><noscript>sem script</noscript><footer>Rodapé</footer></body></html>
            HTML);

        $this->assertSame(
            "Título da página: Misto-quente de forno\n\nTexto da página:\nMisto-quente\nLeve ao forno.\n4 fatias de pão\nQueijo\nlinha um\nlinha dois",
            $lido->texto,
        );
        $this->assertSame('https://site.com.br/img/misto.png?a=1&b=2', $lido->foto);
    }

    #[DataProvider('codificacoes')]
    public function test_pagina_que_nao_e_utf8(?string $tipo, string $meta): void
    {
        $html = mb_convert_encoding("<html><head>{$meta}</head><body><p>Pão de açúcar</p></body></html>", 'Windows-1252', 'UTF-8');

        $this->assertStringContainsString('Pão de açúcar', $this->ler($html, $tipo)->texto);
    }

    public static function codificacoes(): array
    {
        return [
            'no cabeçalho' => ['text/html; charset=ISO-8859-1', ''],
            'na página' => ['text/html', '<meta charset="iso-8859-1">'],
            'cabeçalho com nome desconhecido' => ['text/html; charset=inventado', '<meta charset="windows-1252">'],
        ];
    }

    /** O UTF-8 sem aviso é comum, e o padrão do HTML seria ler como Windows-1252. */
    public function test_utf8_sem_aviso(): void
    {
        $this->assertStringContainsString('Pão de açúcar', $this->ler('<p>Pão de açúcar</p>', 'text/html')->texto);
    }

    #[DataProvider('fotos')]
    public function test_jeitos_de_escrever_a_foto(mixed $imagem, ?string $esperada): void
    {
        $this->assertSame($esperada, $this->ler($this->comDados($this->bolo(['image' => $imagem])))->foto);
    }

    public static function fotos(): array
    {
        $foto = 'https://site.com.br/bolo.jpg';

        return [
            'lista' => [[$foto, 'https://site.com.br/outra.jpg'], $foto],
            'objeto' => [['@type' => 'ImageObject', 'url' => $foto], $foto],
            'lista de objetos' => [[['contentUrl' => $foto]], $foto],
            'relativa' => ['/bolo.jpg', $foto],
            'só a referência' => [['@id' => '#foto'], null],
            'endereço embutido' => ['data:image/png;base64,AAAA', null],
        ];
    }

    public function test_texto_enorme_e_cortado_e_guarda_os_dados(): void
    {
        $lido = $this->ler(str_replace('Texto da página.', str_repeat('ação ', 20_000), $this->comDados($this->bolo())));

        $this->assertSame(30_000, mb_strlen($lido->texto));
        $this->assertSame('Bolo de coco', $this->dados($lido)['nome']);
    }

    public function test_o_endereco_final_sai_sem_rastreio(): void
    {
        $this->assertSame(self::LINK, $this->ler('<p>Bolo</p>', endereco: self::LINK.'?utm_source=x')->endereco);
    }

    #[DataProvider('semTexto')]
    public function test_o_que_nao_e_pagina_ou_nao_tem_texto_vira_motivo_claro(string $corpo, ?string $tipo, string $motivo): void
    {
        $this->expectExceptionObject(new FalhaDeLeitura($motivo));

        $this->ler($corpo, $tipo);
    }

    public static function semTexto(): array
    {
        return [
            'pdf' => ['%PDF-1.7', 'application/pdf', 'O link não é de uma página que o app saiba ler.'],
            'marcas demais' => [str_repeat('<br>', 50_001).'oi', 'text/html', 'A página é grande demais para o app ler.'],
            'vazia' => ['', 'text/html', 'O app não achou texto nessa página.'],
            'montada por script' => ['<title>Bolo</title><div id="app"></div><script>montar()</script>', 'text/html', 'O app não achou texto nessa página.'],
        ];
    }
}
