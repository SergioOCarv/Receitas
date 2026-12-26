<?php

namespace Tests\Feature\Receitas;

use App\Acoes\CriarConta;
use App\Models\Receita;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Receitas guardadas no celular (passo 67): o app pergunta quais a pessoa ainda pode ver. */
class GuardadasTest extends TestCase
{
    use RefreshDatabase;

    private function pessoa(string $nome): User
    {
        return app(CriarConta::class)->executar($nome, "{$nome}@example.com", 'senha-bem-segura-1');
    }

    public function test_devolve_so_as_que_a_pessoa_ainda_ve(): void
    {
        [$ana, $bia] = [$this->pessoa('ana'), $this->pessoa('bia')];
        $criar = fn (User $dono) => Receita::factory()->create(['livro_id' => $dono->livroPessoal->id, 'autor_id' => $dono->id]);
        [$dela, $apagada, $daBia] = [$criar($ana), $criar($ana), $criar($bia)];
        $apagada->delete();

        $this->actingAs($ana)->getJson("/receitas/guardadas?ids={$dela->id},{$apagada->id},{$daBia->id},999999")
            ->assertOk()->assertExactJson(['ids' => [$dela->id]]);
    }

    public function test_lista_estranha_e_recusada_e_visitante_tambem(): void
    {
        $this->getJson('/receitas/guardadas?ids=1')->assertUnauthorized();

        $this->actingAs($this->pessoa('ana'));
        foreach (['', '1,x', '1;2', implode(',', range(1, 301))] as $ids) {
            $this->getJson('/receitas/guardadas?ids='.urlencode($ids))->assertUnprocessable();
        }
    }

    /** É a página base guardada no celular: não pode levar dado de ninguém. */
    public function test_a_tela_sem_conexao_abre_sem_login(): void
    {
        $this->get('/sem-conexao')->assertOk()->assertInertia(fn (Assert $p) => $p->component('SemConexao')->where('auth.user', null));
    }
}
