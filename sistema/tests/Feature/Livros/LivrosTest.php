<?php

namespace Tests\Feature\Livros;

use App\Acoes\CriarConta;
use App\Models\Livro;
use App\Models\Receita;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Criar, renomear e apagar livro compartilhado (passo 44). */
class LivrosTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private User $bia;

    private User $caio;

    private Livro $familia;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ana = app(CriarConta::class)->executar('Ana', 'ana@example.com', 'senha-bem-segura-1');
        $this->bia = app(CriarConta::class)->executar('Bia', 'bia@example.com', 'senha-bem-segura-1');
        $this->caio = app(CriarConta::class)->executar('Caio', 'caio@example.com', 'senha-bem-segura-1');

        // Livro da Ana com a Bia de membro; o Caio não participa.
        $this->familia = Livro::factory()->compartilhado()->for($this->ana, 'dono')->create(['nome' => 'Família']);
        $this->familia->membros()->attach($this->bia);
    }

    private function receita(?User $autor, array $campos = []): Receita
    {
        $receita = Receita::factory()->for($this->familia)->create($campos);
        $receita->forceFill(['autor_id' => $autor?->id])->save();

        return $receita;
    }

    public function test_criar_deixa_a_pessoa_como_dona_e_o_livro_aparece_na_lista(): void
    {
        $resposta = $this->actingAs($this->bia)->post(route('livros.store'), ['nome' => '  Trabalho  ']);

        $livro = Livro::where('nome', 'Trabalho')->sole();
        $this->assertFalse($livro->e_pessoal);
        $this->assertTrue($livro->dono->is($this->bia));
        $resposta->assertRedirect(route('livros.show', $livro))->assertSessionHas('status', 'Livro criado.');

        $this->get(route('receitas.index'))->assertInertia(fn (Assert $pagina) => $pagina
            ->where('livros', fn ($livros) => collect($livros)->pluck('nome')->all() === ['Meu livro', 'Família', 'Trabalho']));
    }

    public function test_nome_vazio_longo_ou_repetido_e_recusado(): void
    {
        $this->actingAs($this->ana);

        foreach (['', '   ', str_repeat('a', 61), 'Família', 'FAMÍLIA'] as $nome) {
            $this->post(route('livros.store'), ['nome' => $nome])->assertSessionHasErrors('nome');
        }
        $this->assertSame(1, $this->ana->livros()->where('e_pessoal', false)->count());

        $this->post(route('livros.store'), ['nome' => str_repeat('é', 60)])->assertSessionHasNoErrors();
    }

    public function test_o_mesmo_nome_de_outro_dono_e_aceito(): void
    {
        $this->actingAs($this->caio)->post(route('livros.store'), ['nome' => 'Família'])->assertSessionHasNoErrors();

        $this->assertSame(2, Livro::where('nome', 'Família')->count());
    }

    public function test_o_vigesimo_primeiro_livro_e_recusado(): void
    {
        foreach (range(2, 20) as $n) {
            Livro::factory()->compartilhado()->for($this->ana, 'dono')->create(['nome' => "Livro {$n}"]);
        }

        $this->actingAs($this->ana)->post(route('livros.store'), ['nome' => 'Mais um'])
            ->assertSessionHasErrors(['nome' => 'Você já tem 20 livros compartilhados.']);
        $this->assertDatabaseMissing('livros', ['nome' => 'Mais um']);

        // No limite, ainda dá para renomear.
        $this->patch(route('livros.update', $this->familia), ['nome' => 'Casa'])->assertSessionHasNoErrors();
    }

    public function test_o_dono_renomeia(): void
    {
        $this->actingAs($this->ana)->patch(route('livros.update', $this->familia), ['nome' => 'Casa'])
            ->assertRedirect(route('livros.show', $this->familia))
            ->assertSessionHas('status', 'Livro renomeado.');

        $this->assertSame('Casa', $this->familia->fresh()->nome);

        // Só a caixa das letras muda: o nome do próprio livro não conta como repetido.
        $this->patch(route('livros.update', $this->familia), ['nome' => 'CASA'])->assertSessionHasNoErrors();
    }

    public function test_membro_nao_renomeia_nem_apaga_e_estranho_nao_ve_o_livro(): void
    {
        // Membro: 403. Quem não participa: 404, mesmo mandando dados inválidos.
        foreach ([[$this->bia, 403], [$this->caio, 404]] as [$quem, $codigo]) {
            $this->actingAs($quem)->patch(route('livros.update', $this->familia), ['nome' => ''])->assertStatus($codigo);
            $this->actingAs($quem)->get(route('livros.confirmar-apagar', $this->familia))->assertStatus($codigo);
            $this->actingAs($quem)->delete(route('livros.destroy', $this->familia))->assertStatus($codigo);
        }
        $this->actingAs($this->caio)->get(route('livros.show', $this->familia))->assertNotFound();

        $this->assertSame('Família', $this->familia->fresh()->nome);
    }

    public function test_o_livro_pessoal_nao_muda_de_nome_nem_e_apagado(): void
    {
        $pessoal = $this->ana->livroPessoal;
        $this->actingAs($this->ana);

        $this->patch(route('livros.update', $pessoal), ['nome' => 'Outro'])->assertForbidden();
        $this->get(route('livros.confirmar-apagar', $pessoal))->assertForbidden();
        $this->delete(route('livros.destroy', $pessoal))->assertForbidden();

        $this->assertNotNull($pessoal->fresh());
    }

    public function test_apagar_devolve_cada_receita_ao_livro_pessoal_do_autor(): void
    {
        $daAna = $this->receita($this->ana);
        $daBia = $this->receita($this->bia);
        $naLixeira = $this->receita($this->bia);
        $naLixeira->delete();

        $this->actingAs($this->ana)->delete(route('livros.destroy', $this->familia))
            ->assertRedirect(route('livros.index'))
            ->assertSessionHas('status', 'Livro apagado.');

        $this->assertNull($this->familia->fresh());
        $this->assertDatabaseMissing('livro_membros', ['livro_id' => $this->familia->id]);
        $this->assertSame($this->ana->livroPessoal->id, $daAna->fresh()->livro_id);
        $this->assertSame($this->bia->livroPessoal->id, $daBia->fresh()->livro_id);
        $naLixeira = Receita::withTrashed()->find($naLixeira->id);
        $this->assertSame($this->bia->livroPessoal->id, $naLixeira->livro_id);
        $this->assertTrue($naLixeira->trashed());
    }

    public function test_receita_sem_autor_vai_para_o_dono_que_continua_podendo_editar(): void
    {
        $orfa = $this->receita(null);

        $this->actingAs($this->ana)->delete(route('livros.destroy', $this->familia));

        $this->assertSame($this->ana->livroPessoal->id, $orfa->fresh()->livro_id);
        $this->assertNull($orfa->fresh()->autor_id);
        $this->get(route('receitas.edit', $orfa))->assertOk();
    }

    public function test_quem_tinha_o_livro_como_padrao_volta_ao_pessoal(): void
    {
        $this->bia->forceFill(['livro_padrao_id' => $this->familia->id])->save();

        $this->actingAs($this->ana)->delete(route('livros.destroy', $this->familia));

        $this->assertSame($this->bia->livroPessoal->id, $this->bia->fresh()->livro_padrao_id);
    }

    public function test_os_membros_deixam_de_ver_o_livro_apagado(): void
    {
        $this->actingAs($this->ana)->delete(route('livros.destroy', $this->familia));

        $this->actingAs($this->bia)->get(route('livros.show', $this->familia->id))->assertNotFound();
        $this->get(route('livros.index'))->assertInertia(fn (Assert $pagina) => $pagina->has('livros', 1));
    }

    public function test_meus_livros_traz_contagens_participantes_e_de_quem_e(): void
    {
        $this->receita($this->ana);
        $this->receita($this->bia)->delete(); // na lixeira não conta

        $this->actingAs($this->bia)->get(route('livros.index'))->assertOk()->assertInertia(fn (Assert $pagina) => $pagina
            ->component('livros/Lista')
            ->has('livros', 2)
            ->where('livros.0.nome', 'Meu livro')
            ->where('livros.0.pessoal', true)
            ->where('livros.0.quantasPessoas', 1)
            ->where('livros.1.nome', 'Família')
            ->where('livros.1.receitas', 1)
            ->where('livros.1.quantasPessoas', 2)
            ->where('livros.1.donoNome', 'Ana')
            // O dono primeiro; sem e-mail para quem não precisa.
            ->where('livros.1.pessoas', [
                ['id' => $this->ana->id, 'nome' => 'Ana', 'foto' => null],
                ['id' => $this->bia->id, 'nome' => 'Bia', 'foto' => null],
            ]));

        // Para o dono, não há "de Fulano".
        $this->actingAs($this->ana)->get(route('livros.index'))->assertInertia(fn (Assert $pagina) => $pagina
            ->where('livros.1.donoNome', null));
    }

    public function test_a_tela_do_livro_diz_o_que_a_pessoa_pode_fazer(): void
    {
        $this->receita($this->ana);

        foreach ([[$this->ana, $this->familia, true, false], [$this->bia, $this->familia, false, false], [$this->ana, $this->ana->livroPessoal, false, true]] as [$quem, $livro, $pode, $pessoal]) {
            $this->actingAs($quem)->get(route('livros.show', $livro))->assertOk()->assertInertia(fn (Assert $pagina) => $pagina
                ->component('livros/Livro')
                ->where('livro.nome', $pessoal ? 'Meu livro' : 'Família')
                ->where('livro.pessoal', $pessoal)
                ->where('livro.receitas', $pessoal ? 0 : 1)
                ->where('pode.renomear', $pode)
                ->where('pode.apagar', $pode));
        }
    }

    public function test_a_confirmacao_conta_o_que_volta_para_quem(): void
    {
        $this->receita($this->ana);
        $this->receita($this->bia);
        $this->receita(null);
        $this->receita($this->bia)->delete();

        $this->actingAs($this->ana)->get(route('livros.confirmar-apagar', $this->familia))->assertOk()
            ->assertInertia(fn (Assert $pagina) => $pagina
                ->component('livros/Apagar')
                ->where('livro', ['id' => $this->familia->id, 'nome' => 'Família'])
                ->where('comAutor', 2)
                ->where('semAutor', 1));
    }

    public function test_pede_login(): void
    {
        $this->get(route('livros.index'))->assertRedirect(route('login'));
        $this->post(route('livros.store'), ['nome' => 'X'])->assertRedirect(route('login'));
        $this->delete(route('livros.destroy', $this->familia))->assertRedirect(route('login'));
    }
}
