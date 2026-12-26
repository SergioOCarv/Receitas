<?php

namespace Tests\Feature\Importacao;

use App\Leitura\BuscadorSeguro;
use App\Leitura\FalhaDeLeitura;
use App\Leitura\LeitorDoYoutube;
use App\Leitura\RespostaHttp;
use App\Leitura\TextoLido;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** O título e a descrição da página do vídeo, e a fala pelo contêiner leitor (passo 53). */
class LeitorDoYoutubeTest extends TestCase
{
    private const VIDEO = 'https://www.youtube.com/watch?v=T1wIU_EYhS4';

    private ?string $aberto = null;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.leitor.url' => 'http://leitor.teste:8080']);
    }

    private function leitor(string $pagina): LeitorDoYoutube
    {
        return new LeitorDoYoutube(new class($pagina, function (string $link) {
            $this->aberto = $link;
        }) extends BuscadorSeguro
        {

            public function __construct(private string $pagina, private \Closure $anotar) {}

            public function pagina(string $link): RespostaHttp
            {
                ($this->anotar)($link);

                return new RespostaHttp(200, 'text/html', null, $this->pagina, $link);
            }
        });
    }

    private function pagina(array $dados): string
    {
        return '<script>var ytInitialPlayerResponse = '.json_encode($dados, JSON_UNESCAPED_UNICODE).';var meta = {};</script>';
    }

    public function test_le_o_titulo_a_descricao_e_a_maior_foto(): void
    {
        $descricao = "3 ovos\n1 xícara de açúcar\n\"fim\"};var x";
        $lido = $this->leitor($this->pagina(['videoDetails' => [
            'title' => 'Bolo', 'shortDescription' => $descricao, 'thumbnail' => ['thumbnails' => [['url' => 'https://i.ytimg.com/p.jpg'], ['url' => 'https://i.ytimg.com/g.jpg']]],
        ]]))->ler('https://youtube.com/shorts/T1wIU_EYhS4?si=abc');

        $this->assertSame("Origem: vídeo do YouTube\nTítulo: Bolo\nDescrição:\n{$descricao}", $lido->texto);
        $this->assertSame(self::VIDEO, $lido->endereco);
        $this->assertSame(self::VIDEO, $this->aberto);
        $this->assertSame('https://i.ytimg.com/g.jpg', $lido->foto);
    }

    public function test_link_que_nao_e_de_video_nem_e_aberto(): void
    {
        try {
            $this->leitor('')->ler('https://www.youtube.com/@canal');
            $this->fail('Aceitou um canal.');
        } catch (FalhaDeLeitura $falha) {
            $this->assertSame('O link do YouTube não é de um vídeo.', $falha->getMessage());
        }
        $this->assertNull($this->aberto);
    }

    #[DataProvider('semVideo')]
    public function test_pagina_sem_o_video_vira_motivo_claro(?string $situacao, string $motivo): void
    {
        $this->expectExceptionObject(new FalhaDeLeitura($motivo));

        $this->leitor($situacao ? $this->pagina(['playabilityStatus' => ['status' => $situacao]]) : '<html></html>')->ler(self::VIDEO);
    }

    public static function semVideo(): array
    {
        return [
            ['ERROR', 'O vídeo do YouTube foi apagado ou é privado.'],
            ['LOGIN_REQUIRED', 'O YouTube pediu login para mostrar o vídeo.'],
            [null, 'O app não conseguiu ler o YouTube agora. Tente de novo mais tarde.'],
        ];
    }

    public function test_a_fala_entra_no_fim_do_texto(): void
    {
        Http::fake(['*' => Http::response(['fala' => 'bata os ovos'])]);

        $lido = $this->leitor('')->comFala(new TextoLido('Título: Bolo', self::VIDEO, 'foto'));

        $this->assertEquals(new TextoLido("Título: Bolo\nTranscrição da fala:\nbata os ovos", self::VIDEO, 'foto'), $lido);
        Http::assertSent(fn (Request $pedido) => $pedido->url() === 'http://leitor.teste:8080/youtube' && $pedido->data() === ['endereco' => self::VIDEO]);
    }

    #[DataProvider('erros')]
    public function test_cada_erro_da_fala_vira_motivo_claro(?string $erro, string $motivo): void
    {
        Http::fake(['*' => $erro ? Http::response(['erro' => $erro]) : Http::failedConnection()]);
        $this->expectExceptionObject(new FalhaDeLeitura($motivo));

        $this->leitor('')->comFala(new TextoLido('x', self::VIDEO, null));
    }

    public static function erros(): array
    {
        return [
            ['sem_legenda', 'A descrição do vídeo não tem a receita, e ele não tem legenda para o app ler.'],
            ['limite', 'O YouTube limitou a leitura. Tente de novo mais tarde.'],
            ['falha', 'O app não conseguiu ler a fala do vídeo agora. Tente de novo mais tarde.'],
            [null, 'O app não conseguiu ler a fala do vídeo agora. Tente de novo mais tarde.'],
        ];
    }
}
