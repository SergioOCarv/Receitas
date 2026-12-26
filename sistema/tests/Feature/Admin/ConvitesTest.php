<?php

namespace Tests\Feature\Admin;

use App\Models\Convite;
use App\Models\User;
use App\Notifications\ConviteNotification;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

// Convites do administrador (passo 21).
class ConvitesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['name' => 'Chefe']);
    }

    private function convidar(string $nome = 'Maria', string $email = 'maria@exemplo.com')
    {
        return $this->actingAs($this->admin)->post('/admin/convites', ['nome' => $nome, 'email' => $email]);
    }

    /** Token que foi no último e-mail enviado para o endereço. */
    private function tokenEnviado(string $email = 'maria@exemplo.com'): string
    {
        $token = null;

        Notification::assertSentOnDemand(
            ConviteNotification::class,
            function (ConviteNotification $aviso, array $canais, AnonymousNotifiable $para) use ($email, &$token) {
                if ($para->routes['mail'] !== $email) {
                    return false;
                }
                $token = $aviso->token;

                return true;
            },
        );

        return $token;
    }

    public function test_quem_nao_e_administrador_recebe_403_em_todas_as_rotas(): void
    {
        Notification::fake();
        $convite = Convite::factory()->create();
        $comum = User::factory()->create();

        $this->actingAs($comum);
        $this->get('/admin/convites')->assertForbidden();
        $this->post('/admin/convites', ['nome' => 'X', 'email' => 'x@exemplo.com'])->assertForbidden();
        $this->post("/admin/convites/{$convite->id}/reenviar")->assertForbidden();
        $this->delete("/admin/convites/{$convite->id}")->assertForbidden();

        Notification::assertNothingSent();
        $this->assertDatabaseCount('convites', 1);
        $this->assertNull($convite->fresh()->cancelado_em);
    }

    public function test_visitante_vai_para_o_login(): void
    {
        $this->get('/admin/convites')->assertRedirect(route('login'));
    }

    public function test_convidar_manda_o_email_e_grava_so_o_hash_do_token(): void
    {
        Notification::fake();
        $this->freezeSecond();

        $this->convidar('  Maria  ', ' Maria@Exemplo.com ')
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.convites.index'))
            ->assertSessionHas('status', 'Convite enviado para maria@exemplo.com.');

        $convite = Convite::sole();
        $this->assertSame('Maria', $convite->nome);
        $this->assertSame('maria@exemplo.com', $convite->email);
        $this->assertSame($this->admin->id, $convite->convidado_por_id);
        $this->assertTrue($convite->expira_em->equalTo(now()->addDays(7)));

        $token = $this->tokenEnviado();
        $this->assertSame(64, strlen($token));
        $this->assertSame(hash('sha256', $token), $convite->token_hash);
        $this->assertNotContains($token, $convite->getAttributes());
        $this->assertTrue(Convite::porToken($token)->is($convite));
    }

    public function test_o_email_do_convite_tem_o_link_e_o_prazo(): void
    {
        $mensagem = (new ConviteNotification('abc123', 'Maria', 'Chefe'))->toMail(new AnonymousNotifiable);
        $html = (string) $mensagem->render();

        $this->assertSame('Você foi convidado para o Bom Bocado', $mensagem->subject);
        $this->assertSame('Criar minha senha', $mensagem->actionText);
        $this->assertSame(route('convite.mostrar', 'abc123'), $mensagem->actionUrl);
        $this->assertStringContainsString('Olá, Maria!', $html);
        $this->assertStringContainsString('7 dias', $html);
        $this->assertStringContainsString('uma vez', $html);
    }

    /** Desde o passo 63a, o nome pode vir de qualquer usuário: não vira link nem imagem no e-mail. */
    public function test_o_nome_nao_injeta_link_nem_imagem_no_email(): void
    {
        $links = fn (string $nome) => preg_match_all('/<(a|img)\b/', (string) (new ConviteNotification('abc123', $nome, $nome))->toMail(new AnonymousNotifiable)->render());

        foreach (['[Clique aqui](https://golpe.example)', '![x](https://golpe.example/x.png)', '<https://golpe.example>', '<a href="https://golpe.example">x</a>'] as $nome) {
            $this->assertSame($links('Maria'), $links($nome), $nome);
        }
    }

    public function test_email_que_ja_tem_conta_e_recusado(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'maria@exemplo.com']);

        $this->convidar(email: 'MARIA@exemplo.com')
            ->assertSessionHasErrors(['email' => 'Já existe uma conta com este e-mail.']);

        $this->assertDatabaseCount('convites', 0);
        Notification::assertNothingSent();
    }

    public function test_email_com_convite_pendente_e_recusado(): void
    {
        Notification::fake();
        Convite::factory()->create(['email' => 'maria@exemplo.com']);

        $this->convidar()->assertSessionHasErrors([
            'email' => 'Já existe um convite pendente para este e-mail. Use "Reenviar" na lista.',
        ]);

        $this->assertDatabaseCount('convites', 1);
        Notification::assertNothingSent();
    }

    public function test_convite_vencido_ou_cancelado_nao_impede_um_novo_e_o_vencido_sai_da_lista(): void
    {
        Notification::fake();
        $vencido = Convite::factory()->vencido()->create(['email' => 'maria@exemplo.com']);
        Convite::factory()->cancelado()->create(['email' => 'maria@exemplo.com']);

        $this->convidar()->assertSessionHasNoErrors();

        $this->assertSame('cancelado', $vencido->fresh()->situacao());
        $this->assertSame(1, Convite::abertos()->count());
    }

    public function test_nome_e_email_sao_obrigatorios_e_em_portugues(): void
    {
        $this->convidar('', 'nao-e-email')->assertSessionHasErrors([
            'nome' => 'Informe o nome.',
            'email' => 'Informe um e-mail válido.',
        ]);
    }

    public function test_reenviar_troca_o_token_e_renova_o_prazo(): void
    {
        Notification::fake();
        $this->freezeSecond();
        $convite = Convite::factory()->vencido()->create(['email' => 'maria@exemplo.com']);
        $antigo = 'token-antigo';
        $convite->update(['token_hash' => Convite::hashDo($antigo)]);

        $this->actingAs($this->admin)
            ->post("/admin/convites/{$convite->id}/reenviar")
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.convites.index'));

        $convite->refresh();
        $this->assertNull(Convite::porToken($antigo));
        $this->assertTrue(Convite::porToken($this->tokenEnviado())->is($convite));
        $this->assertTrue($convite->expira_em->equalTo(now()->addDays(7)));
        $this->assertSame('pendente', $convite->situacao());
        $this->assertDatabaseCount('convites', 1);
    }

    public function test_nao_reenvia_convite_aceito_nem_cancelado(): void
    {
        Notification::fake();
        $aceito = Convite::factory()->aceito()->create();
        $cancelado = Convite::factory()->cancelado()->create();

        $this->actingAs($this->admin);
        $this->post("/admin/convites/{$aceito->id}/reenviar")->assertNotFound();
        $this->post("/admin/convites/{$cancelado->id}/reenviar")->assertNotFound();
        $this->delete("/admin/convites/{$aceito->id}")->assertNotFound();

        Notification::assertNothingSent();
        $this->assertSame('aceito', $aceito->fresh()->situacao());
    }

    public function test_nao_reenvia_se_o_email_ja_ganhou_conta(): void
    {
        Notification::fake();
        $convite = Convite::factory()->create(['email' => 'maria@exemplo.com']);
        User::factory()->create(['email' => 'maria@exemplo.com']);

        $this->actingAs($this->admin)
            ->post("/admin/convites/{$convite->id}/reenviar")
            ->assertSessionHasErrors(['envio' => 'Já existe uma conta com este e-mail.']);

        Notification::assertNothingSent();
    }

    public function test_cancelar_tira_o_convite_da_lista(): void
    {
        $convite = Convite::factory()->create();

        $this->actingAs($this->admin)
            ->delete("/admin/convites/{$convite->id}")
            ->assertRedirect(route('admin.convites.index'));

        $this->assertSame('cancelado', $convite->fresh()->situacao());
        $this->get('/admin/convites')->assertInertia(fn (AssertableInertia $p) => $p->has('convites', 0));
    }

    public function test_a_lista_mostra_so_pendentes_e_vencidos(): void
    {
        Convite::factory()->create(['nome' => 'Pendente', 'created_at' => now()]);
        Convite::factory()->vencido()->create(['nome' => 'Vencido', 'created_at' => now()->subDays(10)]);
        Convite::factory()->aceito()->create();
        Convite::factory()->cancelado()->create();

        $this->actingAs($this->admin)->get('/admin/convites')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $p) => $p
                ->component('admin/Convites')
                ->has('convites', 2)
                ->where('convites.0.nome', 'Pendente')
                ->where('convites.0.situacao', 'pendente')
                ->where('convites.1.nome', 'Vencido')
                ->where('convites.1.situacao', 'vencido')
                ->missing('convites.0.token_hash'));
    }

    public function test_falha_no_envio_nao_grava_o_convite_e_avisa(): void
    {
        $this->mock(Dispatcher::class)->shouldReceive('sendNow')->andThrow(new TransportException('sem rede'));

        $this->convidar()->assertSessionHasErrors([
            'envio' => 'Não consegui enviar o e-mail. Tente de novo daqui a pouco.',
        ]);

        $this->assertDatabaseCount('convites', 0);
    }

    public function test_falha_no_reenvio_mantem_o_link_antigo(): void
    {
        $convite = Convite::factory()->create(['token_hash' => Convite::hashDo('antigo')]);
        $this->mock(Dispatcher::class)->shouldReceive('sendNow')->andThrow(new TransportException('sem rede'));

        $this->actingAs($this->admin)
            ->post("/admin/convites/{$convite->id}/reenviar")
            ->assertSessionHasErrors('envio');

        $this->assertNotNull(Convite::porToken('antigo'));
    }
}
