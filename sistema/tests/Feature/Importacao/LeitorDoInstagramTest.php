<?php

namespace Tests\Feature\Importacao;

use App\Leitura\FalhaDeLeitura;
use App\Leitura\LeitorDoInstagram;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** A legenda do post, pelo contêiner leitor (passo 54). */
class LeitorDoInstagramTest extends TestCase
{
    private const LINK = 'https://www.instagram.com/share/abc';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.leitor.url' => 'http://leitor.teste:8080']);
        Http::preventStrayRequests();
    }

    private function responder(string $legenda, ?string $foto = 'https://scontent.cdninstagram.com/foto.jpg'): void
    {
        Http::fake(['*' => Http::response(['legenda' => $legenda, 'endereco' => 'https://www.instagram.com/reel/Abc/', 'foto' => $foto])]);
    }

    private function assertFalha(string $motivo): void
    {
        try {
            app(LeitorDoInstagram::class)->ler(self::LINK);
            $this->fail('Leu.');
        } catch (FalhaDeLeitura $falha) {
            $this->assertSame($motivo, $falha->getMessage());
        }
    }

    public function test_le_a_legenda_a_foto_e_o_endereco_do_post(): void
    {
        $this->responder('1,692 likes, 56 comments - cozinheira.da_ana no November 14, 2026: "Bolo: o "melhor" 🥥'."\n\n".'2 ovos". ');

        $lido = app(LeitorDoInstagram::class)->ler(self::LINK);

        $this->assertSame('Bolo: o "melhor" 🥥'."\n\n2 ovos", $lido->texto);
        $this->assertSame('https://www.instagram.com/reel/Abc/', $lido->endereco);
        $this->assertSame('https://scontent.cdninstagram.com/foto.jpg', $lido->foto);
        Http::assertSent(fn (Request $pedido) => $pedido->url() === 'http://leitor.teste:8080/instagram' && $pedido->data() === ['endereco' => self::LINK]);
    }

    /** @return array<string, array{string, string}> */
    public static function legendas(): array
    {
        return [
            'em português' => ['12 curtidas, 1 comentário - ana em 1 de maio de 2026: "Bolo".', 'Bolo'],
            'números curtos' => ['1M likes, 3K comments - ana on May 1, 2026: "Bolo"', 'Bolo'],
            'sem o começo conhecido' => ['Bolo de "coco": 2 ovos', 'Bolo de "coco": 2 ovos'],
        ];
    }

    #[DataProvider('legendas')]
    public function test_tira_o_que_nao_e_da_legenda(string $descricao, string $texto): void
    {
        $this->responder($descricao);

        $this->assertSame($texto, app(LeitorDoInstagram::class)->ler(self::LINK)->texto);
    }

    public function test_post_sem_foto(): void
    {
        $this->responder('1 likes, 0 comments - ana no May 1, 2026: "Bolo"', foto: null);

        $this->assertNull(app(LeitorDoInstagram::class)->ler(self::LINK)->foto);
    }

    public function test_post_sem_legenda(): void
    {
        foreach (['5 likes, 0 comments - ana no May 1, 2026', '5 likes, 0 comments - ana no May 1, 2026: "". ', ' '] as $descricao) {
            Http::swap(new Factory);
            $this->responder($descricao);
            $this->assertFalha('O post do Instagram não tem legenda.');
        }
    }

    /** @return array<string, array{string, string}> */
    public static function erros(): array
    {
        return [
            'login' => ['login', 'O Instagram pediu login para mostrar o post.'],
            'apagado ou privado' => ['indisponivel', 'O post do Instagram foi apagado ou é privado.'],
            'perfil' => ['nao_e_post', 'O link do Instagram não é de um post.'],
            'tempo' => ['tempo', 'O Instagram demorou demais para responder.'],
            'novo' => ['outra_coisa', 'O app não conseguiu ler o Instagram agora. Tente de novo mais tarde.'],
        ];
    }

    #[DataProvider('erros')]
    public function test_cada_erro_do_leitor_vira_motivo_claro(string $erro, string $motivo): void
    {
        Http::fake(['*' => Http::response(['erro' => $erro])]);

        $this->assertFalha($motivo);
    }

    public function test_leitor_quebrado_ou_fora_do_ar(): void
    {
        $motivo = 'O app não conseguiu ler o Instagram agora. Tente de novo mais tarde.';

        Http::fake(['*' => Http::sequence([Http::response(['erro' => 'falha'], 500), Http::response('nada', 200)])]);
        $this->assertFalha($motivo);
        $this->assertFalha($motivo);

        Http::swap(new Factory);
        Http::fake(fn () => throw new ConnectionException('fora do ar'));
        $this->assertFalha($motivo);
    }
}
