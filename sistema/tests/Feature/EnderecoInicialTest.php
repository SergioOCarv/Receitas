<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * O app instalado no celular abre no endereço "/" (start_url do manifest).
 * Quem não entrou vai para o login; quem já entrou vai direto para a lista de receitas.
 */
class EnderecoInicialTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitante_vai_para_o_login(): void
    {
        $this->followingRedirects()->get('/')
            ->assertInertia(fn (Assert $pagina) => $pagina->component('auth/Login'));
    }

    public function test_quem_ja_entrou_vai_para_a_lista(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertRedirect(route('receitas.index'));
    }
}
