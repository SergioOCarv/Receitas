<?php

namespace Tests\Feature\Contas;

use App\Acoes\CriarConta;
use App\Models\Livro;
use App\Models\Receita;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Escolha do livro padrão em "Minha conta" (passo 47). */
class LivroPadraoTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private Livro $familia;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ana = app(CriarConta::class)->executar('Ana', 'ana@example.com', 'senha-bem-segura-1');
        $this->familia = Livro::factory()->compartilhado()->create(['nome' => 'Família']);
        $this->familia->membros()->attach($this->ana);
    }

    public function test_o_livro_padrao_muda_e_a_receita_nova_vai_para_ele(): void
    {
        $this->actingAs($this->ana)->patch('/conta/livro-padrao', ['livro_id' => $this->familia->id])
            ->assertRedirect(route('conta'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Livro padrão alterado.');

        $this->actingAs($this->ana->fresh())->post(route('receitas.store'), ['titulo' => 'Pudim']);
        $this->assertSame($this->familia->id, Receita::sole()->livro_id);
    }

    public function test_livro_alheio_inexistente_ou_vazio_e_recusado(): void
    {
        $alheio = Livro::factory()->compartilhado()->create();
        $this->actingAs($this->ana);

        foreach ([$alheio->id, 999999, 'abc', null] as $livro) {
            $this->patch('/conta/livro-padrao', ['livro_id' => $livro])
                ->assertSessionHasErrors(['livro_id' => 'Escolha um dos seus livros.']);
        }
        $this->assertSame($this->ana->livroPessoal->id, $this->ana->fresh()->livro_padrao_id);
    }

    public function test_a_tela_recebe_os_livros_e_o_padrao_que_vale(): void
    {
        $this->actingAs($this->ana)->get('/conta')->assertInertia(fn (Assert $tela) => $tela
            ->where('livros', [
                ['id' => $this->ana->livroPessoal->id, 'nome' => 'Meu livro'],
                ['id' => $this->familia->id, 'nome' => 'Família'],
            ])
            ->where('livroPadrao', $this->ana->livroPessoal->id));

        // Padrão num livro de que ela não participa: vale o pessoal, como ao criar receita.
        $this->ana->forceFill(['livro_padrao_id' => Livro::factory()->compartilhado()->create()->id])->save();
        $this->actingAs($this->ana->fresh())->get('/conta')
            ->assertInertia(fn (Assert $tela) => $tela->where('livroPadrao', $this->ana->livroPessoal->id));
    }

    public function test_visitante_vai_para_o_login(): void
    {
        $this->patch('/conta/livro-padrao', ['livro_id' => $this->familia->id])->assertRedirect(route('login'));
    }
}
