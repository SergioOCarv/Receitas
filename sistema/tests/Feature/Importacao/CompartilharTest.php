<?php

namespace Tests\Feature\Importacao;

use App\Acoes\CriarConta;
use App\Models\Livro;
use App\Models\PedidoDeImportacao;
use App\Models\Receita;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** App no menu Compartilhar do Android (passo 50): o link ou a foto vira um pedido de importação. */
class CompartilharTest extends TestCase
{
    use RefreshDatabase;

    private const LINK = 'https://www.instagram.com/reel/abc/';

    private User $ana;

    private Livro $familia;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake(); // a leitura do pedido está no LerPedidoTest
        Storage::fake('local');
        Storage::fake('public');
        $this->ana = app(CriarConta::class)->executar('Ana', 'ana@example.com', 'senha-bem-segura-1');
        $this->familia = Livro::factory()->compartilhado()->for($this->ana, 'dono')->create(['nome' => 'Família']);
    }

    private function enviar(array $dados, ?User $quem = null): TestResponse
    {
        return $this->actingAs($quem ?? $this->ana->fresh())
            ->from('/compartilhar')
            ->post('/importacoes', ['envio' => (string) Str::uuid(), ...$dados]);
    }

    private function assertResultado(string $situacao, string $livro): void
    {
        $this->get('/compartilhar')->assertInertia(fn (Assert $pagina) => $pagina
            ->component('importacao/Compartilhar')
            ->where('resultado.situacao', $situacao)
            ->where('resultado.livro', $livro));
    }

    public function test_o_link_do_texto_vira_um_pedido_limpo(): void
    {
        $this->enviar(['texto' => 'Olha 😋 '.self::LINK.'?igsh=xyz'])->assertRedirect('/compartilhar');

        $pedido = PedidoDeImportacao::sole();
        $this->assertSame('link', $pedido->origem);
        $this->assertSame(self::LINK, $pedido->link);
        $this->assertSame('recebido', $pedido->situacao);
        $this->assertSame($this->ana->id, $pedido->user_id);
        $this->assertSame($this->ana->livroPessoal->id, $pedido->livro_id);
        $this->assertResultado('recebida', 'Meu livro');
    }

    public function test_vai_para_o_livro_padrao(): void
    {
        $this->ana->forceFill(['livro_padrao_id' => $this->familia->id])->save();

        $this->enviar(['link' => self::LINK]);

        $this->assertSame($this->familia->id, PedidoDeImportacao::sole()->livro_id);
        $this->assertResultado('recebida', 'Família');
    }

    public function test_o_mesmo_envio_duas_vezes_cria_um_pedido(): void
    {
        $envio = (string) Str::uuid();
        $this->enviar(['envio' => $envio, 'link' => self::LINK]);
        $this->enviar(['envio' => $envio, 'link' => self::LINK]);

        $this->assertSame(1, PedidoDeImportacao::count());
        $this->assertResultado('recebida', 'Meu livro');
    }

    public function test_o_mesmo_link_no_mesmo_livro_so_avisa(): void
    {
        $this->enviar(['link' => self::LINK]);
        $this->enviar(['link' => self::LINK.'?igsh=outro']);

        $this->assertSame(1, PedidoDeImportacao::count());
        $this->assertResultado('repetida', 'Meu livro');
    }

    public function test_link_de_receita_que_ja_esta_no_livro_so_avisa(): void
    {
        // O link foi digitado à mão no formulário, com rastreio.
        Receita::factory()->for($this->ana->livroPessoal)->create(['link_origem' => self::LINK.'?igsh=abc']);

        $this->enviar(['link' => self::LINK]);

        $this->assertSame(0, PedidoDeImportacao::count());
        $this->assertResultado('repetida', 'Meu livro');
    }

    public function test_link_em_outro_livro_ou_na_lixeira_nao_conta_como_repetido(): void
    {
        Receita::factory()->for($this->familia)->create(['link_origem' => self::LINK]);
        Receita::factory()->for($this->ana->livroPessoal)->create(['link_origem' => self::LINK])->delete();

        $this->enviar(['link' => self::LINK]);

        $this->assertSame(1, PedidoDeImportacao::count());
        $this->assertResultado('recebida', 'Meu livro');
    }

    public function test_pedido_ja_lido_nao_impede_mandar_de_novo(): void
    {
        $this->enviar(['link' => self::LINK]);
        // A receita que ele gerou foi apagada: só o pedido antigo ficou.
        PedidoDeImportacao::sole()->forceFill(['situacao' => 'pronto'])->save();

        $this->enviar(['link' => self::LINK]);

        $this->assertSame(2, PedidoDeImportacao::count());
    }

    public function test_as_fotos_ficam_na_pasta_privada_e_na_ordem(): void
    {
        $this->enviar(['fotos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')]])
            ->assertSessionHasNoErrors();

        $pedido = PedidoDeImportacao::sole();
        $this->assertSame('foto', $pedido->origem);
        $this->assertNull($pedido->link);
        $this->assertSame([0, 1], $pedido->paginas->pluck('ordem')->all());
        $this->assertStringEndsWith('.jpg', $pedido->paginas[0]->arquivo);
        $this->assertStringEndsWith('.png', $pedido->paginas[1]->arquivo);
        Storage::disk('local')->assertExists($pedido->paginas->pluck('arquivo')->all());
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertResultado('recebida', 'Meu livro');
    }

    public function test_com_link_e_foto_vale_o_link(): void
    {
        $this->enviar(['link' => self::LINK, 'fotos' => [UploadedFile::fake()->image('a.jpg')]]);

        $this->assertSame('link', PedidoDeImportacao::sole()->origem);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_cinco_fotos_sao_recusadas(): void
    {
        $this->enviar(['fotos' => array_fill(0, 5, UploadedFile::fake()->image('a.jpg'))])
            ->assertSessionHasErrors(['fotos' => 'Mande até 4 fotos da mesma receita por vez.']);

        $this->assertSame(0, PedidoDeImportacao::count());
    }

    public function test_arquivo_que_nao_e_foto_e_recusado(): void
    {
        // Arquivo de verdade: o de mentira do Laravel deduz o tipo pelo nome.
        $arquivo = tempnam(sys_get_temp_dir(), 'bb');
        file_put_contents($arquivo, 'isto não é uma foto');

        $this->enviar(['fotos' => [new UploadedFile($arquivo, 'a.jpg', 'image/jpeg', null, true)]])
            ->assertSessionHasErrors(['fotos.0' => 'Envie uma foto (JPEG, PNG, WebP ou HEIC).']);

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_sem_link_nem_foto_avisa(): void
    {
        $this->enviar(['texto' => 'Bolo da vovó', 'link' => 'javascript:alert(1)'])
            ->assertSessionHasErrors(['link' => 'Não achei um link nem uma foto no que você compartilhou.']);

        $this->assertSame(0, PedidoDeImportacao::count());
    }

    public function test_envio_sem_identificacao_e_recusado(): void
    {
        $this->enviar(['envio' => 'x', 'link' => self::LINK])->assertSessionHasErrors('envio');
    }

    public function test_sem_login_cai_no_login_e_depois_volta(): void
    {
        $this->get('/compartilhar')->assertRedirect('/login');
        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'senha-bem-segura-1'])->assertRedirect('/compartilhar');
        $this->post('/logout');
        $this->post('/importacoes', ['link' => self::LINK])->assertRedirect('/login');
        $this->assertSame(0, PedidoDeImportacao::count());
    }

    public function test_compartilhar_que_chega_direto_ao_servidor_abre_a_tela_sem_gravar(): void
    {
        // Sem o service worker, o Android manda o POST para cá.
        $this->post('/compartilhar', ['texto' => self::LINK])->assertStatus(303)->assertRedirect('/compartilhar');

        $this->assertSame(0, PedidoDeImportacao::count());
    }

    public function test_so_o_que_vem_do_android_e_enviado_sem_perguntar(): void
    {
        // Outro site pode mandar um formulário para cá: nesse caso, a pessoa confirma antes.
        foreach (['none' => false, 'same-origin' => false, 'cross-site' => true, 'same-site' => true, 'outra-coisa' => true, '' => true] as $origem => $confirmar) {
            $this->actingAs($this->ana)->get('/compartilhar', ['Sec-Fetch-Site' => $origem])
                ->assertInertia(fn (Assert $pagina) => $pagina->where('confirmar', $confirmar));
        }
    }

    public function test_depois_do_login_confirma_porque_a_origem_se_perdeu(): void
    {
        $versao = app(\App\Http\Middleware\HandleInertiaRequests::class)->version(request());

        $this->actingAs($this->ana)
            ->get('/compartilhar', ['Sec-Fetch-Site' => 'same-origin', 'X-Inertia' => 'true', 'X-Inertia-Version' => $versao])
            ->assertJsonPath('props.confirmar', true);
    }

    public function test_apagar_o_livro_nao_perde_o_pedido(): void
    {
        $this->ana->forceFill(['livro_padrao_id' => $this->familia->id])->save();
        $this->enviar(['link' => self::LINK]);

        $this->delete("/livros/{$this->familia->id}")->assertRedirect();

        $this->assertNull(PedidoDeImportacao::sole()->livro_id);
    }
}
