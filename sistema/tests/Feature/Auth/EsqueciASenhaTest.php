<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\RedefinirSenhaNotification;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

// Esqueci a senha em português (passo 23). Substitui o PasswordResetTest do kit.
class EsqueciASenhaTest extends TestCase
{
    use RefreshDatabase;

    private const RESPOSTA = 'Se o e-mail tiver conta, o link chega em instantes.';

    private const LINK_VELHO = 'Este link para trocar a senha não vale mais. Peça outro.';

    private function pedir(string $email): TestResponse
    {
        return $this->from('/forgot-password')->post('/forgot-password', ['email' => $email]);
    }

    private function tokenDe(User $usuario): string
    {
        Notification::fake();
        $this->pedir($usuario->email);

        return Notification::sent($usuario, RedefinirSenhaNotification::class)->sole()->token;
    }

    private function trocar(User $usuario, string $token, string $senha = 'senha-nova-123'): TestResponse
    {
        return $this->post('/reset-password', [
            'token' => $token,
            'email' => $usuario->email,
            'password' => $senha,
            'password_confirmation' => $senha,
        ]);
    }

    public function test_as_telas_abrem(): void
    {
        $this->get('/forgot-password')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $p) => $p->component('auth/ForgotPassword'));

        $this->get('/reset-password/abc?email=maria@exemplo.com')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $p) => $p
                ->component('auth/ResetPassword')
                ->where('email', 'maria@exemplo.com')
                ->where('token', 'abc'));
    }

    public function test_pedir_o_link_manda_o_email_em_portugues(): void
    {
        Notification::fake();
        $usuario = User::factory()->create(['name' => 'Maria', 'email' => 'maria@exemplo.com']);

        $this->pedir(' Maria@Exemplo.com ')
            ->assertSessionHasNoErrors()
            ->assertRedirect('/forgot-password')
            ->assertSessionHas('status', self::RESPOSTA);

        Notification::assertSentTo($usuario, RedefinirSenhaNotification::class, function ($aviso) use ($usuario) {
            $mensagem = $aviso->toMail($usuario);
            $html = (string) $mensagem->render();

            $this->assertSame('Criar nova senha no Bom Bocado', $mensagem->subject);
            $this->assertSame('Criar nova senha', $mensagem->actionText);
            $this->assertSame(
                route('password.reset', ['token' => $aviso->token, 'email' => 'maria@exemplo.com']),
                $mensagem->actionUrl,
            );
            $this->assertStringContainsString('Olá, Maria!', $html);
            $this->assertStringContainsString('60 minutos', $html);

            return true;
        });
    }

    public function test_o_email_vai_pela_fila_e_cifrado(): void
    {
        $aviso = new RedefinirSenhaNotification('abc');

        $this->assertInstanceOf(ShouldQueue::class, $aviso);
        $this->assertInstanceOf(ShouldBeEncrypted::class, $aviso);
    }

    public function test_email_sem_conta_recebe_a_mesma_resposta(): void
    {
        Notification::fake();

        $this->pedir('ninguem@exemplo.com')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', self::RESPOSTA);

        Notification::assertNothingSent();
    }

    public function test_pedir_de_novo_em_seguida_nao_manda_outro_e_responde_igual(): void
    {
        Notification::fake();
        $usuario = User::factory()->create();

        $this->pedir($usuario->email);
        $this->pedir($usuario->email)->assertSessionHas('status', self::RESPOSTA);

        Notification::assertSentToTimes($usuario, RedefinirSenhaNotification::class, 1);
    }

    public function test_o_setimo_pedido_no_minuto_e_barrado(): void
    {
        Notification::fake();

        for ($i = 0; $i < 6; $i++) {
            $this->pedir("pessoa{$i}@exemplo.com")->assertSessionHasNoErrors();
        }

        $usuario = User::factory()->create();
        $this->pedir($usuario->email)->assertSessionHasErrors('email');
        $this->assertStringStartsWith('Muitas tentativas.', session('errors')->first('email'));
        Notification::assertNothingSent();

        $this->travel(61)->seconds();
        $this->pedir($usuario->email)->assertSessionHasNoErrors();
    }

    public function test_a_setima_troca_no_minuto_e_barrada(): void
    {
        $usuario = User::factory()->create();

        for ($i = 0; $i < 6; $i++) {
            $this->trocar($usuario, 'chute');
        }

        $this->trocar($usuario, 'chute')->assertSessionHasErrors('email');
        $this->assertStringStartsWith('Muitas tentativas.', session('errors')->first('email'));
    }

    public function test_o_link_troca_a_senha_e_a_antiga_deixa_de_valer(): void
    {
        $usuario = User::factory()->create();
        $lembrar = $usuario->remember_token;

        $this->trocar($usuario, $this->tokenDe($usuario))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Sua senha foi trocada. Entre com a nova.');

        $this->assertFalse(Auth::validate(['email' => $usuario->email, 'password' => 'password']));
        $this->assertTrue(Auth::validate(['email' => $usuario->email, 'password' => 'senha-nova-123']));
        $this->assertNotSame($lembrar, $usuario->fresh()->remember_token);
    }

    public function test_o_link_nao_vale_duas_vezes(): void
    {
        $usuario = User::factory()->create();
        $token = $this->tokenDe($usuario);
        $this->trocar($usuario, $token);

        $this->trocar($usuario, $token, 'outra-senha-123')
            ->assertSessionHasErrors(['email' => self::LINK_VELHO]);

        $this->assertTrue(Auth::validate(['email' => $usuario->email, 'password' => 'senha-nova-123']));
    }

    public function test_o_link_vence_em_60_minutos(): void
    {
        $usuario = User::factory()->create();
        $token = $this->tokenDe($usuario);

        $this->travel(61)->minutes();

        $this->trocar($usuario, $token)->assertSessionHasErrors(['email' => self::LINK_VELHO]);
    }

    public function test_email_sem_conta_na_troca_nao_revela_nada(): void
    {
        $this->trocar(new User(['email' => 'ninguem@exemplo.com']), 'chute')
            ->assertSessionHasErrors(['email' => self::LINK_VELHO]);
    }

    public function test_senha_curta_e_recusada(): void
    {
        $usuario = User::factory()->create();

        $this->trocar($usuario, $this->tokenDe($usuario), 'curta')
            ->assertSessionHasErrors(['password' => 'A senha precisa ter pelo menos 8 caracteres.']);
    }
}
