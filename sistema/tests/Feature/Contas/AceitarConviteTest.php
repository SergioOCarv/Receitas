<?php

namespace Tests\Feature\Contas;

use App\Models\Convite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

// Aceitar o convite e criar a senha (passo 22).
class AceitarConviteTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'token-do-link';

    private function convite(array $dados = []): Convite
    {
        return Convite::factory()->create([
            'nome' => 'Maria',
            'email' => 'maria@exemplo.com',
            'token_hash' => Convite::hashDo(self::TOKEN),
            ...$dados,
        ]);
    }

    private function aceitar(array $dados = [], string $token = self::TOKEN): TestResponse
    {
        return $this->post("/convite/{$token}", [
            'name' => 'Maria Souza',
            'password' => 'senha-bem-grande',
            'password_confirmation' => 'senha-bem-grande',
            ...$dados,
        ]);
    }

    private function assertTelaInvalida(string $token = self::TOKEN): void
    {
        $this->get("/convite/{$token}")
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $p) => $p
                ->component('auth/AceitarConvite')
                ->where('convite', null));
    }

    public function test_o_link_valido_mostra_nome_e_email(): void
    {
        $this->convite();

        $this->get('/convite/'.self::TOKEN)
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $p) => $p
                ->component('auth/AceitarConvite')
                ->where('convite.nome', 'Maria')
                ->where('convite.email', 'maria@exemplo.com')
                ->where('convite.token', self::TOKEN)
                ->missing('convite.token_hash'));
    }

    public function test_aceitar_cria_a_conta_e_ja_entra(): void
    {
        $convite = $this->convite();

        $resposta = $this->aceitar();

        $resposta->assertSessionHasNoErrors()->assertRedirect(route('receitas.index', absolute: false));

        $usuario = User::where('email', 'maria@exemplo.com')->sole();
        $this->assertSame('Maria Souza', $usuario->name);
        $this->assertFalse($usuario->e_admin);
        $this->assertTrue($usuario->livroPessoal->e_pessoal);
        $this->assertSame($usuario->livroPessoal->id, $usuario->livro_padrao_id);
        $this->assertNotNull($convite->fresh()->usado_em);
        $this->assertAuthenticatedAs($usuario);
        $resposta->assertCookie(Auth::guard('web')->getRecallerName());

        Auth::logout();
        $this->assertTrue(Auth::validate(['email' => 'maria@exemplo.com', 'password' => 'senha-bem-grande']));
    }

    public function test_o_email_vem_do_convite_e_nao_do_formulario(): void
    {
        $this->convite();

        $this->aceitar(['email' => 'outro@exemplo.com', 'e_admin' => true]);

        $this->assertDatabaseMissing('users', ['email' => 'outro@exemplo.com']);
        $this->assertFalse(User::where('email', 'maria@exemplo.com')->sole()->e_admin);
    }

    public function test_o_mesmo_link_nao_serve_duas_vezes(): void
    {
        $this->convite();
        $this->aceitar();
        Auth::logout();
        $usuarios = User::count();

        $this->assertTelaInvalida();
        $this->aceitar(['name' => 'Intruso'])->assertRedirect(route('convite.mostrar', self::TOKEN));

        $this->assertGuest();
        $this->assertSame($usuarios, User::count());
    }

    public function test_link_vencido_cancelado_ou_inventado_nao_vale(): void
    {
        $convite = $this->convite(['expira_em' => now()->subMinute()]);
        $this->assertTelaInvalida();
        $this->aceitar()->assertRedirect(route('convite.mostrar', self::TOKEN));

        $convite->update(['expira_em' => now()->addDay(), 'cancelado_em' => now()]);
        $this->assertTelaInvalida();
        $this->aceitar()->assertRedirect(route('convite.mostrar', self::TOKEN));

        $this->assertTelaInvalida('inventado');
        $this->aceitar(token: 'inventado')->assertRedirect(route('convite.mostrar', 'inventado'));

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'maria@exemplo.com']);
    }

    public function test_email_que_ganhou_conta_nesse_meio_tempo_nao_cria_outra(): void
    {
        $convite = $this->convite();
        User::factory()->create(['email' => 'maria@exemplo.com']);

        $this->assertTelaInvalida();
        $this->aceitar()->assertRedirect(route('convite.mostrar', self::TOKEN));

        $this->assertGuest();
        $this->assertSame(1, User::where('email', 'maria@exemplo.com')->count());
        $this->assertNull($convite->fresh()->usado_em);
    }

    public function test_senha_curta_ou_sem_confirmacao_e_recusada(): void
    {
        $this->convite();

        $this->aceitar(['password' => 'curta', 'password_confirmation' => 'curta'])
            ->assertSessionHasErrors(['password' => 'A senha precisa ter pelo menos 8 caracteres.']);

        $this->aceitar(['password_confirmation' => 'diferente-dela'])
            ->assertSessionHasErrors(['password' => 'A confirmação não confere com a senha.']);

        $this->aceitar(['name' => '', 'password' => '', 'password_confirmation' => ''])
            ->assertSessionHasErrors(['name' => 'Informe o nome.', 'password' => 'Informe a senha.']);

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'maria@exemplo.com']);
    }

    public function test_quem_ja_entrou_vai_para_a_lista(): void
    {
        $this->convite();

        $this->actingAs(User::factory()->create())
            ->get('/convite/'.self::TOKEN)
            ->assertRedirect(route('receitas.index'));
    }

    public function test_ha_limite_de_tentativas_no_link(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->get('/convite/inventado')->assertOk();
        }

        $this->get('/convite/inventado')->assertTooManyRequests();
    }
}
