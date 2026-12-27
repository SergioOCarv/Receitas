<?php

namespace Tests\Feature;

use App\Acoes\CriarConta;
use App\Models\PedidoDeImportacao;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

/** O que a revisão de segurança do passo 73 acrescentou. */
class SegurancaTest extends TestCase
{
    use RefreshDatabase;

    /** Testar muitas contas do mesmo lugar escapava do limite, que era só por e-mail. */
    public function test_muitos_erros_do_mesmo_lugar_barram_qualquer_conta(): void
    {
        $usuario = User::factory()->create();

        for ($i = 0; $i < 30; $i++) {
            $this->post('/login', ['email' => "alguem{$i}@example.com", 'password' => 'errada']);
        }
        $this->post('/login', ['email' => $usuario->email, 'password' => 'password'])->assertSessionHasErrors('email');

        $this->assertStringStartsWith('Muitas tentativas.', session('errors')->first('email'));
        $this->assertGuest();

        // De outro lugar, a conta continua entrando.
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])
            ->post('/login', ['email' => $usuario->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($usuario);
    }

    /** Em IPv6, cada casa recebe uma faixa /64: trocar de endereço dentro dela não escapa do limite. */
    public function test_a_faixa_ipv6_conta_como_um_lugar_so(): void
    {
        $usuario = User::factory()->create();
        $entrar = fn (string $ip, string $email, string $senha) => $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post('/login', ['email' => $email, 'password' => $senha]);

        for ($i = 1; $i <= 30; $i++) {
            $entrar("2001:db8:1:2::{$i}", "alguem{$i}@example.com", 'errada');
        }
        $entrar('2001:db8:1:2:ffff::1', $usuario->email, 'password')->assertSessionHasErrors('email');
        $this->assertGuest();

        $entrar('2001:db8:1:3::1', $usuario->email, 'password');
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_entrar_certo_nao_zera_os_erros_do_lugar(): void
    {
        $usuario = User::factory()->create();

        for ($i = 0; $i < 30; $i++) {
            $this->post('/login', ['email' => "alguem{$i}@example.com", 'password' => 'errada']);
            if ($i === 15) {
                $this->post('/login', ['email' => $usuario->email, 'password' => 'password']);
                $this->post('/logout');
            }
        }

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password'])->assertSessionHasErrors('email');
    }

    /** As fotos ficam no disco até a leitura: sem limite, uma conta encheria o disco. */
    public function test_ha_limite_de_envios_por_hora_e_ele_e_de_cada_pessoa(): void
    {
        Queue::fake();
        [$ana, $bia] = [
            app(CriarConta::class)->executar('Ana', 'ana@example.com', 'senha-bem-segura-1'),
            app(CriarConta::class)->executar('Bia', 'bia@example.com', 'senha-bem-segura-1'),
        ];
        $enviar = fn (User $quem, int $i) => $this->actingAs($quem->fresh())->from('/compartilhar')
            ->post('/importacoes', ['envio' => (string) Str::uuid(), 'link' => "https://example.com/receita-{$i}"]);

        for ($i = 0; $i < 60; $i++) {
            $enviar($ana, $i)->assertSessionHasNoErrors();
        }
        $enviar($ana, 60)->assertRedirect('/compartilhar')
            ->assertSessionHasErrors(['link' => 'Você mandou muitas receitas em pouco tempo. Tente de novo mais tarde.']);
        $enviar($bia, 61)->assertSessionHasNoErrors();

        $this->assertSame(61, PedidoDeImportacao::count());
    }

    /** As páginas fotografadas só saem pela tela de conferência, que confere a permissão. */
    public function test_o_disco_privado_nao_tem_endereco_proprio(): void
    {
        $this->assertFalse(Route::has('storage.local'));
    }
}
