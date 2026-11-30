<?php

namespace Tests\Feature\Contas;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

// Bolinha do usuário e tela de opções (passo 24).
class OpcoesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_tela_de_opcoes_abre_para_quem_entrou(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/conta')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $p) => $p->component('conta/Opcoes'));
    }

    public function test_visitante_vai_para_o_login(): void
    {
        $this->get('/conta')->assertRedirect(route('login'));
        $this->patch('/conta/nome', ['name' => 'X'])->assertRedirect(route('login'));
    }

    public function test_so_o_administrador_e_marcado_como_tal_na_tela(): void
    {
        // O item "Administração" aparece na tela conforme este dado.
        $this->actingAs(User::factory()->admin()->create())
            ->get('/conta')
            ->assertInertia(fn (AssertableInertia $p) => $p->where('auth.user.e_admin', true));

        $this->actingAs(User::factory()->create())
            ->get('/conta')
            ->assertInertia(fn (AssertableInertia $p) => $p->where('auth.user.e_admin', false));
    }

    public function test_o_navegador_recebe_so_o_necessario_do_usuario(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/conta')
            ->assertInertia(fn (AssertableInertia $p) => $p
                ->has('auth.user', fn (AssertableInertia $u) => $u->hasAll(['id', 'name', 'email', 'e_admin', 'foto']))
                ->missing('quote'));
    }

    public function test_o_nome_pode_ser_trocado(): void
    {
        $usuario = User::factory()->create(['email' => 'antes@exemplo.com']);

        $this->actingAs($usuario)
            ->patch('/conta/nome', ['name' => '  Nome Novo  ', 'email' => 'outro@exemplo.com', 'e_admin' => true])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('conta'))
            ->assertSessionHas('status', 'Nome salvo.');

        $usuario->refresh();
        $this->assertSame('Nome Novo', $usuario->name);
        $this->assertSame('antes@exemplo.com', $usuario->email);
        $this->assertFalse($usuario->e_admin);
    }

    public function test_o_nome_e_obrigatorio_e_vai_ate_80_caracteres(): void
    {
        $this->actingAs(User::factory()->create());

        $this->patch('/conta/nome', ['name' => ''])
            ->assertSessionHasErrors(['name' => 'Informe o nome.']);

        $this->patch('/conta/nome', ['name' => str_repeat('a', 81)])
            ->assertSessionHasErrors(['name' => 'O nome pode ter no máximo 80 caracteres.']);

        $this->patch('/conta/nome', ['name' => str_repeat('a', 80)])->assertSessionHasNoErrors();
    }

    public function test_sair_desloga(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_as_telas_de_configuracoes_do_kit_nao_existem_mais(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['/settings', '/settings/profile', '/settings/password'] as $endereco) {
            $this->get($endereco)->assertNotFound();
        }
    }
}
