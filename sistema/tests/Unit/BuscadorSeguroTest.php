<?php

namespace Tests\Unit;

use App\Leitura\BuscadorSeguro;
use App\Leitura\FalhaDeLeitura;
use App\Leitura\RespostaHttp;
use App\Leitura\TransporteCurl;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** As regras de quais endereços o servidor pode abrir (passo 51). A conexão está em TransporteCurlTest. */
class BuscadorSeguroTest extends TestCase
{
    /** @var list<array{endereco: string, host: string, porta: int, ips: list<string>, maximo: int, segundos: float}> */
    private array $pedidos = [];

    /**
     * @param  array<string, RespostaHttp>  $paginas
     * @param  array<string, list<string>>  $nomes  IPs de cada nome; os outros são da internet
     */
    private function buscador(array $paginas = [], array $nomes = []): BuscadorSeguro
    {
        $anotar = function (array $pedido) use ($paginas): RespostaHttp {
            $this->pedidos[] = $pedido;

            return $paginas[$pedido['endereco']] ?? new RespostaHttp(200, 'text/html', null, 'página');
        };

        $transporte = new class($anotar) extends TransporteCurl
        {
            public function __construct(private \Closure $anotar) {}

            public function pedir(string $endereco, string $host, int $porta, array $ips, int $maximo, float $segundos): RespostaHttp
            {
                return ($this->anotar)(compact('endereco', 'host', 'porta', 'ips', 'maximo', 'segundos'));
            }
        };

        return new BuscadorSeguro($transporte, fn (string $host) => $nomes[$host] ?? ['93.184.215.14']);
    }

    private function redireciona(string $destino): RespostaHttp
    {
        return new RespostaHttp(302, null, $destino, '');
    }

    private function assertRecusado(BuscadorSeguro $buscador, string $link, int $pedidosFeitos = 0): void
    {
        try {
            $buscador->pagina($link);
            $this->fail("Abriu {$link}");
        } catch (FalhaDeLeitura $falha) {
            $this->assertSame('O app não pode abrir esse endereço.', $falha->getMessage());
        }

        $this->assertCount($pedidosFeitos, $this->pedidos);
    }

    public function test_abre_a_pagina_no_ip_conferido(): void
    {
        $resposta = $this->buscador()->pagina('https://site.com.br/bolo?id=1#topo');

        $this->assertSame('página', $resposta->corpo);
        $this->assertSame('text/html', $resposta->tipo);
        $this->assertSame('https://site.com.br/bolo?id=1', $resposta->endereco);
        $this->assertSame('site.com.br', $this->pedidos[0]['host']);
        $this->assertSame(443, $this->pedidos[0]['porta']);
        $this->assertSame(['93.184.215.14'], $this->pedidos[0]['ips']);
    }

    /** @return array<string, array{string}> */
    public static function enderecosProibidos(): array
    {
        return array_map(fn (string $link) => [$link], [
            'localhost' => 'http://localhost/',
            'nome sem ponto (contêiner)' => 'http://banco/',
            'ip local' => 'http://127.0.0.1/',
            'ip da rede de casa' => 'http://192.168.0.1/',
            'ip em decimal' => 'http://2130706433/',
            'ip em hexadecimal' => 'http://0x7f.0.0.1/',
            'ip encurtado' => 'http://127.1/',
            'ipv6 local' => 'http://[::1]/',
            'ipv6 privado' => 'http://[fd00::1]/',
            'ipv4 dentro do ipv6' => 'http://[::ffff:127.0.0.1]/',
            'arquivo' => 'file:///etc/passwd',
            'gopher' => 'gopher://site.com.br/',
            'outra porta' => 'http://site.com.br:3306/',
            'usuário no endereço' => 'https://banco.com@site.com.br/',
            'sem endereço' => 'https://',
            'endereço quebrado' => 'http://site.com.br:99999999/',
        ]);
    }

    #[DataProvider('enderecosProibidos')]
    public function test_recusa_o_endereco_sem_conectar(string $link): void
    {
        $this->assertRecusado($this->buscador(), $link);
    }

    /** @return array<string, array{string}> */
    public static function ipsProibidos(): array
    {
        return array_map(fn (string $ip) => [$ip], array_combine($ips = [
            '0.0.0.0', '127.0.0.1', '10.1.2.3', '172.16.0.1', '172.31.255.254', '192.168.1.1', '100.64.0.1',
            '100.127.255.254', '169.254.169.254', '192.0.0.1', '198.18.0.1', '224.0.0.1', '239.255.255.250',
            '240.0.0.1', '255.255.255.255', '::1', 'fd00::1', 'fe80::1', 'texto',
        ], $ips));
    }

    #[DataProvider('ipsProibidos')]
    public function test_recusa_nome_que_aponta_para_dentro(string $ip): void
    {
        $this->assertRecusado($this->buscador(nomes: ['golpe.com' => [$ip]]), 'https://golpe.com/');
    }

    public function test_recusa_nome_com_um_ip_bom_e_um_de_dentro(): void
    {
        $this->assertRecusado($this->buscador(nomes: ['golpe.com' => ['93.184.215.14', '192.168.0.1']]), 'https://golpe.com/');
    }

    public function test_segue_redirecionamento_relativo_e_informa_o_endereco_final(): void
    {
        $resposta = $this->buscador([
            'http://site.com.br/a' => $this->redireciona('https://www.site.com.br/b'),
            'https://www.site.com.br/b' => $this->redireciona('../receitas/bolo'),
        ])->pagina('http://site.com.br/a');

        $this->assertSame('https://www.site.com.br/receitas/bolo', $resposta->endereco);
        $this->assertSame([80, 443, 443], array_column($this->pedidos, 'porta'));
    }

    public function test_recusa_redirecionamento_para_dentro(): void
    {
        foreach (['http://192.168.0.1/', 'http://casa.com/', 'file:///etc/passwd', '//localhost/'] as $destino) {
            $this->pedidos = [];
            $buscador = $this->buscador(['https://site.com.br/' => $this->redireciona($destino)], ['casa.com' => ['192.168.0.1']]);

            $this->assertRecusado($buscador, 'https://site.com.br/', pedidosFeitos: 1);
        }
    }

    public function test_segue_no_maximo_cinco_redirecionamentos(): void
    {
        $paginas = [];
        foreach (range(1, 6) as $n) {
            $paginas["https://site.com.br/{$n}"] = $this->redireciona('/'.($n + 1));
        }

        $this->assertSame('https://site.com.br/7', $this->buscador($paginas)->pagina('https://site.com.br/2')->endereco);

        $this->expectExceptionObject(new FalhaDeLeitura('O link dá voltas demais e não chega na página.'));
        $this->buscador($paginas)->pagina('https://site.com.br/1');
    }

    public function test_pagina_e_imagem_tem_tamanhos_maximos_diferentes(): void
    {
        $buscador = $this->buscador();
        $buscador->pagina('https://site.com.br/');
        $buscador->imagem('https://site.com.br/foto.jpg');

        $this->assertSame([5 * 1024 * 1024, 15 * 1024 * 1024], array_column($this->pedidos, 'maximo'));
        $this->assertEqualsWithDelta(20, $this->pedidos[0]['segundos'], 1);
    }

    public function test_o_tempo_e_um_so_para_todos_os_redirecionamentos(): void
    {
        $buscador = $this->buscador(['https://site.com.br/a' => $this->redireciona('/b')]);
        $buscador->pagina('https://site.com.br/a');

        $this->assertLessThan($this->pedidos[0]['segundos'], $this->pedidos[1]['segundos']);
    }

    public function test_endereco_com_acento(): void
    {
        $this->buscador()->pagina('https://pão.com.br/pão de queijo');

        $this->assertSame('https://xn--po-sia.com.br/p%C3%A3o%20de%20queijo', $this->pedidos[0]['endereco']);
        $this->assertSame('xn--po-sia.com.br', $this->pedidos[0]['host']);
    }

    /** @return array<string, array{int, string}> */
    public static function erros(): array
    {
        return [
            'proibido' => [403, 'O site não deixou o app ler a página.'],
            'muitos pedidos' => [429, 'O site não deixou o app ler a página.'],
            'apagada' => [404, 'A página não existe mais.'],
            'fora do ar' => [503, 'O site está com problema. Tente de novo mais tarde.'],
        ];
    }

    #[DataProvider('erros')]
    public function test_erro_do_site_vira_motivo_claro(int $codigo, string $motivo): void
    {
        $this->expectExceptionObject(new FalhaDeLeitura($motivo));

        $this->buscador(['https://site.com.br/' => new RespostaHttp($codigo, 'text/html', null, 'erro')])->pagina('https://site.com.br/');
    }

    public function test_nome_que_nao_existe(): void
    {
        $this->expectExceptionObject(new FalhaDeLeitura('O site não respondeu.'));

        $this->buscador(nomes: ['nao-existe.com' => []])->pagina('https://nao-existe.com/');
    }
}
