<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// O e-mail fixo e a falta do "excluir conta" estão em Tests\Feature\Auth\LimpezaDoKitTest.
class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_tela_do_perfil_abre(): void
    {
        $usuario = User::factory()->create();

        $this->actingAs($usuario)->get('/settings/profile')->assertOk();
    }

    public function test_o_nome_pode_ser_trocado(): void
    {
        $usuario = User::factory()->create();

        $this->actingAs($usuario)
            ->patch('/settings/profile', ['name' => 'Nome Novo'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/settings/profile');

        $this->assertSame('Nome Novo', $usuario->fresh()->name);
    }

    public function test_o_nome_e_obrigatorio(): void
    {
        $usuario = User::factory()->create();

        $this->actingAs($usuario)
            ->patch('/settings/profile', ['name' => ''])
            ->assertSessionHasErrors(['name' => 'Informe o nome.']);
    }
}
