<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Partes do starter kit retiradas no passo 18 (revisão de segurança de 2026-11-27).
// O perfil e as configurações do kit saíram no passo 24 (ver Contas\OpcoesTest).
class LimpezaDoKitTest extends TestCase
{
    use RefreshDatabase;

    public function test_nao_existe_excluir_conta(): void
    {
        $usuario = User::factory()->create();

        $resposta = $this->actingAs($usuario)->delete('/conta', ['password' => 'password']);

        $this->assertContains($resposta->getStatusCode(), [404, 405]);
        $this->assertNotNull($usuario->fresh());
    }

    public function test_nao_existe_verificacao_de_email(): void
    {
        $usuario = User::factory()->unverified()->create();

        $this->actingAs($usuario)->get('/verify-email')->assertNotFound();
        $this->actingAs($usuario)->post('/email/verification-notification')->assertNotFound();
    }

    public function test_conta_sem_email_verificado_abre_o_painel(): void
    {
        $usuario = User::factory()->unverified()->create();

        $this->actingAs($usuario)->get('/dashboard')->assertOk();
    }

    public function test_nao_existe_tela_de_aparencia(): void
    {
        $usuario = User::factory()->create();

        $this->actingAs($usuario)->get('/settings/appearance')->assertNotFound();
    }
}
