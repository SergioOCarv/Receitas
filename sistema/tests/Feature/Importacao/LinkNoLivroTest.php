<?php

namespace Tests\Feature\Importacao;

use App\Acoes\CriarConta;
use App\Acoes\RegistrarPedido;
use App\Consultas\LinkNoLivro;
use App\Models\Livro;
use App\Models\Receita;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

/** O link curto do Instagram só mostra de que post é depois da leitura (passo 54). */
class LinkNoLivroTest extends TestCase
{
    use RefreshDatabase;

    private const POST = 'https://www.instagram.com/reel/Abc/';

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake(); // a leitura do pedido está no LerPedidoTest
    }

    public function test_o_link_curto_e_reconhecido_pelo_endereco_final(): void
    {
        $ana = app(CriarConta::class)->executar('Ana', 'ana@example.com', 'senha-bem-segura-1');
        $livro = Livro::factory()->for($ana, 'dono')->create();
        $pedido = app(RegistrarPedido::class)->executar($ana, $livro, (string) Str::uuid(), 'https://www.instagram.com/share/xyz', []);

        $this->assertFalse(LinkNoLivro::existe($livro, self::POST, $pedido));

        Receita::factory()->for($livro)->create(['link_origem' => self::POST]);
        $this->assertTrue(LinkNoLivro::existe($livro, self::POST, $pedido));
    }

    public function test_o_proprio_pedido_nao_conta_mas_outro_igual_conta(): void
    {
        $ana = app(CriarConta::class)->executar('Ana', 'ana@example.com', 'senha-bem-segura-1');
        $livro = Livro::factory()->for($ana, 'dono')->create();
        $pedido = app(RegistrarPedido::class)->executar($ana, $livro, (string) Str::uuid(), self::POST, []);

        $this->assertFalse(LinkNoLivro::existe($livro, self::POST, $pedido));
        $this->assertTrue(LinkNoLivro::existe($livro, self::POST));
    }

    public function test_texto_que_nao_e_link_nao_se_confunde_com_pedido_de_foto(): void
    {
        $ana = app(CriarConta::class)->executar('Ana', 'ana@example.com', 'senha-bem-segura-1');
        $livro = Livro::factory()->for($ana, 'dono')->create();
        app(RegistrarPedido::class)->executar($ana, $livro, (string) Str::uuid(), null, []);

        $this->assertFalse(LinkNoLivro::existe($livro, 'sem link'));
    }
}
