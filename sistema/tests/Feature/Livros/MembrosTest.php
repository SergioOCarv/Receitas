<?php

namespace Tests\Feature\Livros;

use App\Acoes\CriarConta;
use App\Models\Livro;
use App\Models\Receita;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Quem está no livro: adicionar, remover, sair e o aviso na lista (passo 45). */
class MembrosTest extends TestCase
{
    use RefreshDatabase;

    private const SEM_CONTA = 'Não há conta com esse e-mail. Só quem já usa o Bom Bocado entra num livro.';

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

    private function receita(User $autor): Receita
    {
        return Receita::factory()->for($this->familia)->create(['autor_id' => $autor->id]);
    }

    private function adicionar(string $email, ?Livro $livro = null)
    {
        return $this->post(route('livros.membros.store', $livro ?? $this->familia), ['email' => $email]);
    }

    public function test_o_dono_adiciona_pelo_email_sem_ligar_para_maiusculas(): void
    {
        $this->actingAs($this->ana);

        $this->adicionar(' CAIO@Example.com ')
            ->assertRedirect(route('livros.show', $this->familia))
            ->assertSessionHas('status', 'Caio entrou no livro.');

        $this->assertTrue($this->familia->temMembro($this->caio));
        $this->actingAs($this->caio)->get(route('livros.show', $this->familia))->assertOk();
    }

    public function test_email_sem_conta_e_conta_bloqueada_recebem_a_mesma_mensagem(): void
    {
        $this->caio->forceFill(['bloqueado_em' => now()])->save();
        $this->actingAs($this->ana);

        foreach (['ninguem@example.com', 'caio@example.com'] as $email) {
            $this->adicionar($email)->assertSessionHasErrors(['email' => self::SEM_CONTA]);
        }
        $this->assertSame(1, $this->familia->membros()->count());
    }

    public function test_email_vazio_ou_invalido_e_recusado(): void
    {
        $this->actingAs($this->ana);

        foreach (['', 'abc'] as $email) {
            $this->adicionar($email)->assertSessionHasErrors(['email' => 'Informe um e-mail válido.']);
        }
    }

    public function test_quem_ja_participa_nao_entra_de_novo_nem_o_dono(): void
    {
        $this->actingAs($this->ana);

        foreach (['bia@example.com', 'ana@example.com'] as $email) {
            $this->adicionar($email)->assertSessionHasErrors(['email' => 'Essa pessoa já está no livro.']);
        }
        $this->assertSame(1, $this->familia->membros()->count());
    }

    public function test_o_vigesimo_primeiro_membro_e_recusado(): void
    {
        $this->familia->membros()->attach(User::factory()->count(19)->create());

        $this->actingAs($this->ana);
        $this->adicionar('caio@example.com')->assertSessionHasErrors(['email' => 'O livro já tem 20 membros.']);

        $this->assertFalse($this->familia->temMembro($this->caio));
    }

    public function test_nao_da_para_testar_emails_em_serie(): void
    {
        $this->actingAs($this->ana);
        foreach (range(1, 30) as $n) {
            $this->adicionar("ninguem{$n}@example.com")->assertSessionHasErrors(['email' => self::SEM_CONTA]);
        }

        // O limite é da pessoa: vale também em outro livro dela, e não atrapalha os outros donos.
        $outro = Livro::factory()->compartilhado()->for($this->ana, 'dono')->create();
        $this->adicionar('caio@example.com', $outro)->assertSessionHasErrors(['email' => 'Muitas tentativas. Tente de novo mais tarde.']);
        $this->assertFalse($outro->temMembro($this->caio));

        $daBia = Livro::factory()->compartilhado()->for($this->bia, 'dono')->create();
        $this->actingAs($this->bia);
        $this->adicionar('caio@example.com', $daBia)->assertSessionHasNoErrors();
    }

    public function test_so_o_dono_adiciona_e_remove(): void
    {
        // Membro: 403. Quem não participa: 404, mesmo mandando dados inválidos.
        foreach ([[$this->bia, 403], [$this->caio, 404]] as [$quem, $codigo]) {
            $this->actingAs($quem);
            $this->adicionar('')->assertStatus($codigo);
            $this->delete(route('livros.membros.destroy', [$this->familia, $this->bia]))->assertStatus($codigo);
        }

        $this->assertTrue($this->familia->temMembro($this->bia));
    }

    public function test_ninguem_entra_no_livro_pessoal(): void
    {
        $this->actingAs($this->ana);
        $this->adicionar('bia@example.com', $this->ana->livroPessoal)->assertForbidden();
    }

    public function test_remover_leva_as_receitas_do_membro_e_deixa_as_dos_outros(): void
    {
        $daAna = $this->receita($this->ana);
        $daBia = $this->receita($this->bia);
        $naLixeira = $this->receita($this->bia);
        $naLixeira->delete();
        $this->bia->forceFill(['livro_padrao_id' => $this->familia->id])->save();

        $this->actingAs($this->ana)->delete(route('livros.membros.destroy', [$this->familia, $this->bia]))
            ->assertRedirect(route('livros.show', $this->familia))
            ->assertSessionHas('status', 'Bia saiu do livro.');

        $pessoal = $this->bia->livroPessoal->id;
        $this->assertFalse($this->familia->temMembro($this->bia));
        $this->assertSame($this->familia->id, $daAna->fresh()->livro_id);
        $this->assertSame($pessoal, $daBia->fresh()->livro_id);
        $this->assertSame($pessoal, Receita::withTrashed()->find($naLixeira->id)->livro_id);
        $this->assertSame($pessoal, $this->bia->fresh()->livro_padrao_id);

        $this->actingAs($this->bia)->get(route('livros.show', $this->familia))->assertNotFound();
        $this->get(route('receitas.show', $daAna))->assertNotFound();
        $this->get(route('receitas.show', $daBia))->assertOk();
    }

    public function test_o_livro_padrao_que_e_outro_nao_muda(): void
    {
        $outro = Livro::factory()->compartilhado()->for($this->bia, 'dono')->create();
        $this->bia->forceFill(['livro_padrao_id' => $outro->id])->save();

        $this->actingAs($this->ana)->delete(route('livros.membros.destroy', [$this->familia, $this->bia]));

        $this->assertSame($outro->id, $this->bia->fresh()->livro_padrao_id);
    }

    public function test_remover_quem_nao_e_membro_da_404(): void
    {
        $this->actingAs($this->ana);

        foreach ([$this->caio->id, $this->ana->id, 999999] as $quem) {
            $this->delete(route('livros.membros.destroy', [$this->familia, $quem]))->assertNotFound();
        }
    }

    public function test_o_membro_sai_sozinho_e_leva_as_receitas(): void
    {
        $daBia = $this->receita($this->bia);
        $this->receita($this->ana);

        $this->actingAs($this->bia)->get(route('livros.confirmar-sair', $this->familia))->assertOk()
            ->assertInertia(fn (Assert $pagina) => $pagina
                ->component('livros/Sair')
                ->where('livro', ['id' => $this->familia->id, 'nome' => 'Família'])
                ->where('minhas', 1));

        $this->post(route('livros.sair', $this->familia))
            ->assertRedirect(route('livros.index'))
            ->assertSessionHas('status', 'Você saiu do livro Família.');

        $this->assertFalse($this->familia->temMembro($this->bia));
        $this->assertSame($this->bia->livroPessoal->id, $daBia->fresh()->livro_id);
    }

    public function test_o_dono_nao_sai_e_quem_nao_participa_nao_ve(): void
    {
        foreach ([[$this->ana, 403], [$this->caio, 404]] as [$quem, $codigo]) {
            $this->actingAs($quem)->get(route('livros.confirmar-sair', $this->familia))->assertStatus($codigo);
            $this->actingAs($quem)->post(route('livros.sair', $this->familia))->assertStatus($codigo);
        }
    }

    public function test_so_o_dono_recebe_os_emails(): void
    {
        $this->actingAs($this->ana)->get(route('livros.show', $this->familia))->assertInertia(fn (Assert $pagina) => $pagina
            ->where('pessoas', [
                ['id' => $this->ana->id, 'nome' => 'Ana', 'foto' => null, 'dono' => true, 'email' => 'ana@example.com'],
                ['id' => $this->bia->id, 'nome' => 'Bia', 'foto' => null, 'dono' => false, 'email' => 'bia@example.com'],
            ])
            ->where('pode.gerenciarMembros', true)
            ->where('pode.sair', false));

        $resposta = $this->actingAs($this->bia)->get(route('livros.show', $this->familia));
        $resposta->assertInertia(fn (Assert $pagina) => $pagina
            ->where('pessoas', [
                ['id' => $this->ana->id, 'nome' => 'Ana', 'foto' => null, 'dono' => true],
                ['id' => $this->bia->id, 'nome' => 'Bia', 'foto' => null, 'dono' => false],
            ])
            ->where('pode.gerenciarMembros', false)
            ->where('pode.sair', true));
        $resposta->assertDontSee('ana@example.com');
    }

    public function test_o_aviso_aparece_uma_vez_so(): void
    {
        $avisos = fn (array $esperados) => fn (Assert $pagina) => $pagina->where('avisosDeLivro', $esperados);

        $this->actingAs($this->bia)->get(route('receitas.index'))->assertInertia($avisos(['Ana pôs você no livro Família.']));
        $this->get(route('receitas.index'))->assertInertia($avisos([]));

        // Quem pôs não recebe aviso.
        $this->actingAs($this->ana)->get(route('receitas.index'))->assertInertia($avisos([]));
    }

    public function test_o_ver_mais_nao_gasta_o_aviso(): void
    {
        $versao = app(\App\Http\Middleware\HandleInertiaRequests::class)->version(request());
        $this->actingAs($this->bia)->get(route('receitas.index'), [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) $versao,
            'X-Inertia-Partial-Component' => 'receitas/Lista',
            'X-Inertia-Partial-Data' => 'receitas,proxima',
        ])->assertOk()->assertJsonMissingPath('props.avisosDeLivro');

        $this->get(route('receitas.index'))->assertInertia(fn (Assert $pagina) => $pagina->has('avisosDeLivro', 1));
    }

    public function test_quem_volta_ao_livro_e_avisado_de_novo(): void
    {
        $this->actingAs($this->bia)->get(route('receitas.index'));
        $this->post(route('livros.sair', $this->familia));

        $this->actingAs($this->ana);
        $this->adicionar('bia@example.com');

        $this->actingAs($this->bia)->get(route('receitas.index'))->assertInertia(fn (Assert $pagina) => $pagina->has('avisosDeLivro', 1));
    }
}
