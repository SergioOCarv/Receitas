<?php

namespace Tests\Feature\Contas;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class BloqueioTest extends TestCase
{
    use RefreshDatabase;

    public function test_bloqueado_nao_entra_e_ve_o_motivo(): void
    {
        $usuario = User::factory()->bloqueado()->create();

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => User::MENSAGEM_BLOQUEADA]);

        $this->assertGuest();
    }

    public function test_senha_errada_nao_revela_o_bloqueio(): void
    {
        $usuario = User::factory()->bloqueado()->create();

        $this->post('/login', ['email' => $usuario->email, 'password' => 'errada'])
            ->assertSessionHasErrors(['email' => trans('auth.failed')]);
    }

    public function test_tentativa_de_bloqueado_conta_para_o_limite(): void
    {
        $usuario = User::factory()->bloqueado()->create();

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password']);

        $this->assertSame(1, RateLimiter::attempts(strtolower($usuario->email).'|127.0.0.1'));
    }

    public function test_bloqueado_ja_logado_sai_na_proxima_pagina(): void
    {
        $usuario = User::factory()->create();
        $this->actingAs($usuario)->get('/dashboard')->assertOk();

        $usuario->forceFill(['bloqueado_em' => now()])->save();

        $this->get('/dashboard')
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', User::MENSAGEM_BLOQUEADA);
        $this->assertGuest();
    }

    public function test_bloqueado_ja_logado_nao_grava_nada(): void
    {
        $usuario = User::factory()->bloqueado()->create(['name' => 'Antes']);

        // X-Inertia: é como o app envia os formulários (o redirecionamento precisa sair como 303).
        $this->actingAs($usuario)
            ->patch('/settings/profile', ['name' => 'Depois', 'email' => $usuario->email], ['X-Inertia' => 'true'])
            ->assertStatus(303)
            ->assertRedirect(route('login'));

        $this->assertSame('Antes', $usuario->fresh()->name);
    }
}
