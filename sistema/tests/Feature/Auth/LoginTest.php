<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

// Tela de login do Bom Bocado (passo 18). Substitui o AuthenticationTest do kit.
class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_tela_de_login_abre_em_portugues(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('lang="pt-BR"', false)
            ->assertInertia(fn (AssertableInertia $pagina) => $pagina->component('auth/Login'));

        $this->assertSame('pt_BR', app()->getLocale());
    }

    public function test_entra_e_sempre_lembra_sem_marcar_nada(): void
    {
        $usuario = User::factory()->create();

        $resposta = $this->post('/login', [
            'email' => $usuario->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($usuario);
        $resposta->assertRedirect(route('receitas.index', absolute: false));
        $resposta->assertCookie(Auth::guard('web')->getRecallerName());
        $this->assertNotNull($usuario->fresh()->remember_token);
    }

    public function test_senha_errada_nao_entra_e_a_mensagem_e_em_portugues(): void
    {
        $usuario = User::factory()->create();

        $this->post('/login', ['email' => $usuario->email, 'password' => 'errada'])
            ->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);

        $this->assertGuest();
    }

    public function test_a_sexta_tentativa_errada_mostra_muitas_tentativas(): void
    {
        $usuario = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $usuario->email, 'password' => 'errada']);
        }

        $resposta = $this->post('/login', ['email' => $usuario->email, 'password' => 'password']);

        $resposta->assertSessionHasErrors('email');
        $this->assertStringStartsWith('Muitas tentativas.', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_campos_vazios_dao_mensagem_em_portugues(): void
    {
        $this->post('/login', ['email' => '', 'password' => ''])
            ->assertSessionHasErrors([
                'email' => 'Informe o e-mail.',
                'password' => 'Informe a senha.',
            ]);
    }

    public function test_sai_do_app(): void
    {
        $usuario = User::factory()->create();

        $this->actingAs($usuario)->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }
}
