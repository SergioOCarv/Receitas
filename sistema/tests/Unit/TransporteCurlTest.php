<?php

namespace Tests\Unit;

use App\Leitura\FalhaDeLeitura;
use App\Leitura\RespostaHttp;
use App\Leitura\TransporteCurl;
use PHPUnit\Framework\TestCase;

/** A conexão de verdade, contra um servidor local (passo 51). */
class TransporteCurlTest extends TestCase
{
    /** @var resource */
    private static $servidor;

    private static int $porta;

    public static function setUpBeforeClass(): void
    {
        $livre = stream_socket_server('tcp://127.0.0.1:0');
        self::$porta = (int) substr(strrchr(stream_socket_get_name($livre, false), ':'), 1);
        fclose($livre);

        $nada = ['file', '/dev/null', 'w'];
        self::$servidor = proc_open(
            [PHP_BINARY, '-S', '127.0.0.1:'.self::$porta, dirname(__DIR__).'/arquivos/servidor-de-teste.php'],
            [1 => $nada, 2 => $nada],
            $canos,
        );

        for ($i = 0; $i < 100; $i++) {
            if ($conexao = @fsockopen('127.0.0.1', self::$porta)) {
                fclose($conexao);

                return;
            }
            usleep(50_000);
        }
        self::fail('O servidor de teste não subiu.');
    }

    public static function tearDownAfterClass(): void
    {
        proc_terminate(self::$servidor);
        proc_close(self::$servidor);
    }

    /** O nome não existe: só chega ao servidor porque a conexão vai no IP dado. */
    private function pedir(string $caminho, int $maximo = 1_000_000, float $segundos = 10): RespostaHttp
    {
        return (new TransporteCurl)->pedir('http://site.invalid:'.self::$porta.$caminho, 'site.invalid', self::$porta, ['127.0.0.1'], $maximo, $segundos);
    }

    public function test_conecta_no_ip_dado_sem_cookies_nem_dados_do_app(): void
    {
        $this->pedir('/ecoa');
        $resposta = $this->pedir('/ecoa');
        $cabecalhos = json_decode($resposta->corpo, true);

        $this->assertSame(200, $resposta->status);
        $this->assertSame('application/json', $resposta->tipo);
        $this->assertSame('site.invalid:'.self::$porta, $cabecalhos['host']);
        $this->assertEqualsCanonicalizing(['host', 'user-agent', 'accept', 'accept-language', 'accept-encoding'], array_keys($cabecalhos));
    }

    public function test_nao_usa_proxy_do_ambiente(): void
    {
        putenv('http_proxy=http://127.0.0.1:1');

        try {
            $this->assertSame(200, $this->pedir('/ecoa')->status);
        } finally {
            putenv('http_proxy');
        }
    }

    public function test_nao_segue_o_redirecionamento_sozinho(): void
    {
        $resposta = $this->pedir('/redireciona');

        $this->assertSame(302, $resposta->status);
        $this->assertSame('/ecoa', $resposta->destino);
    }

    public function test_corta_no_tamanho(): void
    {
        $this->expectExceptionObject(new FalhaDeLeitura('A página é grande demais para o app ler.'));

        $this->pedir('/grande');
    }

    public function test_o_tamanho_vale_para_o_conteudo_descompactado(): void
    {
        $this->expectExceptionObject(new FalhaDeLeitura('A página é grande demais para o app ler.'));

        $this->pedir('/bomba');
    }

    public function test_corta_no_tempo(): void
    {
        $inicio = microtime(true);

        try {
            $this->pedir('/lento', segundos: 1);
            $this->fail('Não cortou.');
        } catch (FalhaDeLeitura $falha) {
            $this->assertSame('O site demorou demais para responder.', $falha->getMessage());
            $this->assertLessThan(3, microtime(true) - $inicio);
        }
    }

    public function test_site_fora_do_ar(): void
    {
        $this->expectExceptionObject(new FalhaDeLeitura('O site não respondeu.'));

        (new TransporteCurl)->pedir('http://site.invalid:1/', 'site.invalid', 1, ['127.0.0.1'], 1000, 5);
    }
}
