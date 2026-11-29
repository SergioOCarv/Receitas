<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_tela_de_confirmar_senha_abre(): void
    {
        $usuario = User::factory()->create();

        $this->actingAs($usuario)->get('/confirm-password')->assertOk();
    }

    public function test_a_senha_certa_confirma(): void
    {
        $usuario = User::factory()->create();

        $this->actingAs($usuario)
            ->post('/confirm-password', ['password' => 'password'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
    }

    public function test_a_senha_errada_nao_confirma(): void
    {
        $usuario = User::factory()->create();

        $this->actingAs($usuario)
            ->post('/confirm-password', ['password' => 'errada'])
            ->assertSessionHasErrors(['password' => 'Senha incorreta.']);
    }

    public function test_a_sexta_errada_no_minuto_mostra_muitas_tentativas_e_depois_passa(): void
    {
        $usuario = User::factory()->create();
        $this->actingAs($usuario);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/confirm-password', ['password' => 'errada']);
        }

        // Até a senha certa é recusada enquanto dura o bloqueio.
        $this->post('/confirm-password', ['password' => 'password'])->assertSessionHasErrors('password');
        $this->assertStringStartsWith('Muitas tentativas.', session('errors')->first('password'));

        $this->travel(61)->seconds();

        $this->post('/confirm-password', ['password' => 'password'])->assertSessionHasNoErrors();
    }

    public function test_o_limite_e_por_usuario(): void
    {
        $um = User::factory()->create();
        $outro = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($um)->post('/confirm-password', ['password' => 'errada']);
        }

        $this->actingAs($outro)
            ->post('/confirm-password', ['password' => 'password'])
            ->assertSessionHasNoErrors();
    }
}
