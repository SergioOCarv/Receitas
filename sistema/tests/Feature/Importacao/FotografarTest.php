<?php

namespace Tests\Feature\Importacao;

use App\Acoes\CriarConta;
use App\Models\Livro;
use App\Models\PedidoDeImportacao;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** "Fotografar receita" no "+" (passo 56a): as mesmas fotos do Compartilhar, com o livro escolhido na tela. */
class FotografarTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private Livro $familia;

    private Livro $alheio;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        Storage::fake('local');
        $this->ana = app(CriarConta::class)->executar('Ana', 'ana@example.com', 'senha-bem-segura-1');
        $this->familia = Livro::factory()->compartilhado()->for($this->ana, 'dono')->create(['nome' => 'Família']);
        $this->alheio = Livro::factory()->compartilhado()->create();
    }

    private function enviar(Livro $livro, int $fotos = 2, ?string $envio = null): TestResponse
    {
        return $this->actingAs($this->ana)->from('/receitas/fotografar')->post('/importacoes', [
            'envio' => $envio ?? (string) Str::uuid(),
            'livro_id' => $livro->id,
            'fotos' => array_map(fn (int $n) => UploadedFile::fake()->image("{$n}.jpg"), $fotos ? range(1, $fotos) : []),
        ]);
    }

    public function test_a_tela_vem_com_o_livro_da_lista_ou_o_de_destino(): void
    {
        $abre = fn (string $endereco, Livro $livro) => $this->actingAs($this->ana)->get($endereco)->assertInertia(fn (Assert $pagina) => $pagina
            ->component('importacao/Fotografar')->has('livros', 2)->where('livroInicial', $livro->id));

        $abre('/receitas/fotografar', $this->ana->livroPessoal);
        $abre("/receitas/fotografar?livro={$this->familia->id}", $this->familia);
        $abre("/receitas/fotografar?livro={$this->alheio->id}", $this->ana->livroPessoal);
    }

    public function test_sem_login_vai_para_o_login(): void
    {
        $this->get('/receitas/fotografar')->assertRedirect('/login');
    }

    public function test_as_fotos_vao_para_o_livro_escolhido_e_volta_para_a_lista(): void
    {
        $this->enviar($this->familia)->assertRedirect('/receitas')->assertSessionHas('status');

        $pedido = PedidoDeImportacao::sole();
        $this->assertSame(['foto', $this->familia->id], [$pedido->origem, (int) $pedido->livro_id]);
        $this->assertCount(2, $pedido->paginas);
        Storage::disk('local')->assertExists($pedido->paginas->pluck('arquivo')->all());
        $this->get('/receitas')->assertInertia(fn (Assert $pagina) => $pagina->where('lendo', 1));
    }

    public function test_livro_alheio_e_recusado_sem_guardar_nada(): void
    {
        $this->enviar($this->alheio)->assertRedirect('/receitas/fotografar')->assertSessionHasErrors(['livro_id' => 'Escolha um dos seus livros.']);

        $this->assertSame(0, PedidoDeImportacao::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_cinco_fotos_ou_nenhuma_sao_recusadas(): void
    {
        $this->enviar($this->familia, 5)->assertSessionHasErrors(['fotos' => 'Mande até 4 fotos da mesma receita por vez.']);
        $this->enviar($this->familia, 0)->assertSessionHasErrors('link');

        $this->assertSame(0, PedidoDeImportacao::count());
    }

    public function test_toque_duplo_cria_um_pedido(): void
    {
        $envio = (string) Str::uuid();
        $this->enviar($this->familia, envio: $envio);
        $this->enviar($this->familia, envio: $envio)->assertRedirect('/receitas');

        $this->assertSame(1, PedidoDeImportacao::count());
        $this->assertCount(2, Storage::disk('local')->allFiles());
    }
}
