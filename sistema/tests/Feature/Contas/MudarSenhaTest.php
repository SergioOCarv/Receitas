<?php

namespace Tests\Feature\Contas;

use App\Models\User;
use App\Notifications\RedefinirSenhaNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

// Mudar a senha na tela de opções (passo 26). Substitui o PasswordUpdateTest do kit.
class MudarSenhaTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(): User
    {
        return User::factory()->create(['password' => Hash::make('senha-antiga-123')]);
    }

    private function mudar(User $usuario, array $dados = []): TestResponse
    {
        return $this->actingAs($usuario)->from('/conta/senha')->put('/conta/senha', $dados + [
            'current_password' => 'senha-antiga-123',
            'password' => 'senha-nova-456',
            'password_confirmation' => 'senha-nova-456',
        ]);
    }

    private function criarSessaoNoBanco(User $usuario, string $id): void
    {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $usuario->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'outro aparelho',
            'payload' => '',
            'last_activity' => time(),
        ]);
    }

    public function test_a_tela_abre_para_quem_entrou_e_visitante_vai_para_o_login(): void
    {
        $this->actingAs($this->usuario())
            ->get('/conta/senha')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $p) => $p->component('conta/Senha'));

        auth()->logout();
        $this->get('/conta/senha')->assertRedirect(route('login'));
        $this->put('/conta/senha', [])->assertRedirect(route('login'));
    }

    public function test_senha_atual_certa_troca_a_senha(): void
    {
        $usuario = $this->usuario();

        $this->mudar($usuario)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('conta'))
            ->assertSessionHas('status', 'Senha alterada.');

        $this->assertTrue(Hash::check('senha-nova-456', $usuario->fresh()->password));
    }

    public function test_senha_atual_errada_nao_troca(): void
    {
        $usuario = $this->usuario();

        $this->mudar($usuario, ['current_password' => 'errada-errada'])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('senha-antiga-123', $usuario->fresh()->password));
    }

    public function test_a_sexta_tentativa_errada_no_minuto_bloqueia_mesmo_com_a_senha_certa(): void
    {
        $this->freezeTime(); // sem isso, o aviso vira "59 segundos" quando o relógio anda

        RateLimiter::clear('trocar-senha|1');
        $usuario = $this->usuario();

        for ($i = 0; $i < 5; $i++) {
            $this->mudar($usuario, ['current_password' => 'errada-errada'])
                ->assertSessionHasErrors('current_password');
        }

        $this->mudar($usuario)
            ->assertSessionHasErrors(['current_password' => trans('auth.throttle', ['seconds' => 60])]);

        $this->assertTrue(Hash::check('senha-antiga-123', $usuario->fresh()->password));
    }

    public function test_senha_nova_curta_ou_sem_confirmacao_e_recusada(): void
    {
        $usuario = $this->usuario();

        $this->mudar($usuario, ['password' => 'curta', 'password_confirmation' => 'curta'])
            ->assertSessionHasErrors('password');
        $this->mudar($usuario, ['password_confirmation' => 'outra-coisa-789'])
            ->assertSessionHasErrors('password');
        $this->mudar($usuario, ['password' => '', 'password_confirmation' => ''])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('senha-antiga-123', $usuario->fresh()->password));
    }

    public function test_as_outras_sessoes_do_usuario_saem_e_as_dos_outros_ficam(): void
    {
        $usuario = $this->usuario();
        $outro = User::factory()->create();
        $this->criarSessaoNoBanco($usuario, 'sessao-do-celular');
        $this->criarSessaoNoBanco($usuario, 'sessao-do-notebook');
        $this->criarSessaoNoBanco($outro, 'sessao-de-outra-pessoa');
        $lembrar = $usuario->remember_token;

        $this->mudar($usuario)->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('sessions', ['id' => 'sessao-do-celular']);
        $this->assertDatabaseMissing('sessions', ['id' => 'sessao-do-notebook']);
        $this->assertDatabaseHas('sessions', ['id' => 'sessao-de-outra-pessoa']);
        $this->assertNotSame($lembrar, $usuario->fresh()->remember_token);
    }

    public function test_redefinir_pelo_esqueci_a_senha_tambem_desconecta_os_aparelhos(): void
    {
        Notification::fake();
        $usuario = $this->usuario();
        $this->criarSessaoNoBanco($usuario, 'sessao-do-celular');

        $this->post('/forgot-password', ['email' => $usuario->email]);
        $token = Notification::sent($usuario, RedefinirSenhaNotification::class)->sole()->token;

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $usuario->email,
            'password' => 'senha-nova-456',
            'password_confirmation' => 'senha-nova-456',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('sessions', ['id' => 'sessao-do-celular']);
        $this->assertTrue(Hash::check('senha-nova-456', $usuario->fresh()->password));
    }
}
