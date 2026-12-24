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

/** O dono do livro tira a receita de um membro, que volta ao livro pessoal do autor (passo 46). */
class TirarDoLivroTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private User $bia;

    private User $caio;

    private User $davi;

    private Livro $familia;

    private Receita $daBia;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['ana', 'bia', 'caio', 'davi'] as $nome) {
            $this->{$nome} = app(CriarConta::class)->executar(ucfirst($nome), "{$nome}@example.com", 'senha-bem-segura-1');
        }

        // Livro da Ana, com a Bia e o Davi de membros; o Caio não participa.
        $this->familia = Livro::factory()->compartilhado()->for($this->ana, 'dono')->create(['nome' => 'Família']);
        $this->familia->membros()->attach([$this->bia->id, $this->davi->id]);
        $this->daBia = $this->receita($this->bia);
    }

    private function receita(User $autor, ?Livro $livro = null): Receita
    {
        return Receita::factory()->for($livro ?? $this->familia)->create(['autor_id' => $autor->id]);
    }

    private function tirar(User $quem, Receita $receita): TestResponse
    {
        return $this->actingAs($quem)->post("/receitas/{$receita->id}/tirar-do-livro");
    }

    public function test_o_dono_tira_e_a_receita_volta_ao_livro_pessoal_do_autor(): void
    {
        $outra = $this->receita($this->bia);

        $this->tirar($this->ana, $this->daBia)
            ->assertRedirect(route('receitas.index'))
            ->assertSessionHas('status', 'Receita tirada do livro');

        $this->assertSame($this->bia->livroPessoal->id, $this->daBia->fresh()->livro_id);
        $this->assertSame($this->familia->id, $outra->fresh()->livro_id, 'as outras receitas da Bia ficam');
    }

    public function test_o_autor_continua_vendo_e_editando_e_os_outros_deixam_de_ver(): void
    {
        $this->tirar($this->ana, $this->daBia);

        $this->actingAs($this->bia)->get(route('receitas.show', $this->daBia))->assertOk();
        $this->actingAs($this->bia)->get(route('receitas.edit', $this->daBia))->assertOk();
        foreach ([$this->ana, $this->davi] as $pessoa) {
            $this->actingAs($pessoa)->get(route('receitas.show', $this->daBia))->assertNotFound();
        }
    }

    public function test_membro_recebe_403_e_estranho_404(): void
    {
        $this->tirar($this->davi, $this->daBia)->assertForbidden();
        $this->tirar($this->bia, $this->daBia)->assertForbidden();
        $this->tirar($this->caio, $this->daBia)->assertNotFound();

        $this->assertSame($this->familia->id, $this->daBia->fresh()->livro_id);
    }

    public function test_o_dono_nao_tira_a_propria_nem_a_de_autor_removido_nem_a_do_livro_pessoal(): void
    {
        $semAutor = Receita::factory()->for($this->familia)->semAutor()->create();

        $this->tirar($this->ana, $this->receita($this->ana))->assertForbidden();
        $this->tirar($this->ana, $semAutor)->assertForbidden();
        $this->tirar($this->ana, $this->receita($this->ana, $this->ana->livroPessoal))->assertForbidden();
    }

    public function test_receita_na_lixeira_recebe_404(): void
    {
        $this->daBia->delete();

        $this->tirar($this->ana, $this->daBia)->assertNotFound();
        $this->assertSame($this->familia->id, Receita::withTrashed()->find($this->daBia->id)->livro_id);
    }

    public function test_quem_nao_entrou_vai_para_o_login(): void
    {
        $this->post("/receitas/{$this->daBia->id}/tirar-do-livro")->assertRedirect(route('login'));
    }

    public function test_a_tela_diz_quem_pode_tirar_e_de_quem_e_a_receita(): void
    {
        foreach ([[$this->ana, true], [$this->bia, false], [$this->davi, false]] as [$pessoa, $pode]) {
            $this->actingAs($pessoa)->get(route('receitas.show', $this->daBia))->assertInertia(fn (Assert $tela) => $tela
                ->where('pode.tirarDoLivro', $pode)
                ->where('receita.autor', 'Bia'));
        }
    }
}
