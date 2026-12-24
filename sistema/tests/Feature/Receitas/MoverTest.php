<?php

namespace Tests\Feature\Receitas;

use App\Acoes\CriarConta;
use App\Models\Livro;
use App\Models\Receita;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** O autor leva a receita para outro livro de que participa (passo 47). */
class MoverTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private User $bia;

    private User $caio;

    private Livro $familia;

    private Receita $daBia;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['ana', 'bia', 'caio'] as $nome) {
            $this->{$nome} = app(CriarConta::class)->executar(ucfirst($nome), "{$nome}@example.com", 'senha-bem-segura-1');
        }

        // Livro da Ana com a Bia de membro; o Caio não participa.
        $this->familia = Livro::factory()->compartilhado()->for($this->ana, 'dono')->create(['nome' => 'Família']);
        $this->familia->membros()->attach($this->bia);
        $this->daBia = Receita::factory()->for($this->familia)->create(['autor_id' => $this->bia->id]);
    }

    private function mover(User $quem, Receita $receita, mixed $livro): TestResponse
    {
        return $this->actingAs($quem)->post("/receitas/{$receita->id}/mover", ['livro_id' => $livro]);
    }

    public function test_o_autor_move_para_outro_livro_dele(): void
    {
        $receita = Receita::factory()->for($this->bia->livroPessoal)->create(['autor_id' => $this->bia->id]);

        $this->mover($this->bia, $receita, $this->familia->id)
            ->assertRedirect(route('receitas.show', $receita))
            ->assertSessionHas('status', 'Receita movida para Família');

        $this->assertSame($this->familia->id, $receita->fresh()->livro_id);
        $this->actingAs($this->ana)->get(route('receitas.show', $receita))->assertOk();
    }

    public function test_depois_de_mover_os_membros_do_livro_antigo_deixam_de_ver(): void
    {
        $this->mover($this->bia, $this->daBia, $this->bia->livroPessoal->id)->assertRedirect();

        $this->actingAs($this->ana)->get(route('receitas.show', $this->daBia))->assertNotFound();
        $this->actingAs($this->bia)->get(route('receitas.show', $this->daBia))->assertOk();
    }

    public function test_quem_nao_e_o_autor_recebe_403_e_estranho_404(): void
    {
        $this->mover($this->ana, $this->daBia, $this->ana->livroPessoal->id)->assertForbidden();
        $this->mover($this->caio, $this->daBia, $this->caio->livroPessoal->id)->assertNotFound();

        $this->assertSame($this->familia->id, $this->daBia->fresh()->livro_id);
    }

    public function test_livro_alheio_inexistente_ou_o_mesmo_e_recusado(): void
    {
        // Alheio e inexistente recebem a mesma resposta: o app não diz que o livro existe.
        foreach ([$this->ana->livroPessoal->id, 999999, $this->familia->id] as $livro) {
            $this->mover($this->bia, $this->daBia, $livro)->assertForbidden();
        }
        $this->mover($this->bia, $this->daBia, 'abc')->assertSessionHasErrors('livro_id');
        $this->mover($this->bia, $this->daBia, null)->assertSessionHasErrors('livro_id');

        $this->assertSame($this->familia->id, $this->daBia->fresh()->livro_id);
    }

    public function test_receita_na_lixeira_recebe_404(): void
    {
        $this->daBia->delete();

        $this->mover($this->bia, $this->daBia, $this->bia->livroPessoal->id)->assertNotFound();
    }

    public function test_a_tela_so_oferece_ao_autor_os_outros_livros_dele(): void
    {
        $doCaio = Receita::factory()->for($this->caio->livroPessoal)->create(['autor_id' => $this->caio->id]);

        $casos = [
            [$this->bia, $this->daBia, [['id' => $this->bia->livroPessoal->id, 'nome' => 'Meu livro']]],
            [$this->ana, $this->daBia, []], // não é a autora
            [$this->caio, $doCaio, []], // só tem um livro
        ];
        foreach ($casos as [$quem, $receita, $livros]) {
            $this->actingAs($quem)->get(route('receitas.show', $receita))
                ->assertInertia(fn (Assert $tela) => $tela->where('livrosParaMover', $livros));
        }
    }
}
