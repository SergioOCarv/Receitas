<?php

namespace Tests\Feature\Admin;

use App\Models\Convite;
use App\Models\Indicacao;
use App\Models\User;
use App\Notifications\ConviteNotification;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

/** Indicações pendentes na Administração: convidar ou recusar (passo 63a). */
class IndicacoesTest extends TestCase
{
    use RefreshDatabase;

    private User $chefe;

    private Indicacao $elisa;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->chefe = User::factory()->admin()->create();
        $this->elisa = Indicacao::factory()->for(User::factory()->create(['name' => 'Ana']), 'indicadoPor')
            ->create(['nome' => 'Elisa', 'email' => 'elisa@example.com']);
    }

    private function responder(string $acao)
    {
        return $this->actingAs($this->chefe)->post("/admin/indicacoes/{$this->elisa->id}/{$acao}");
    }

    public function test_quem_nao_e_administrador_recebe_403(): void
    {
        Notification::fake();
        $this->actingAs(User::factory()->create());

        $this->post("/admin/indicacoes/{$this->elisa->id}/convidar")->assertForbidden();
        $this->post("/admin/indicacoes/{$this->elisa->id}/recusar")->assertForbidden();

        Notification::assertNothingSent();
        $this->assertSame('pendente', $this->elisa->fresh()->situacao);
    }

    public function test_a_lista_e_o_painel_mostram_so_as_pendentes(): void
    {
        Indicacao::factory()->create(['situacao' => Indicacao::RECUSADA]);
        Indicacao::factory()->create(['situacao' => Indicacao::CONVIDADA]);

        $this->actingAs($this->chefe)->get('/admin/convites')->assertInertia(fn (Assert $p) => $p
            ->has('indicacoes', 1)
            ->where('indicacoes.0', ['id' => $this->elisa->id, 'nome' => 'Elisa', 'email' => 'elisa@example.com', 'por' => 'Ana']));
        $this->get('/admin')->assertInertia(fn (Assert $p) => $p->where('indicacoes', 1));
    }

    public function test_convidar_manda_um_convite_so_mesmo_com_dois_toques(): void
    {
        Notification::fake();

        $this->responder('convidar')->assertSessionHasNoErrors()->assertRedirect(route('admin.convites.index'))
            ->assertSessionHas('status', 'Convite enviado para elisa@example.com.');
        $this->responder('convidar')->assertRedirect(route('admin.convites.index'))
            ->assertSessionHas('status', 'Esta indicação já foi respondida.');

        Notification::assertSentOnDemandTimes(ConviteNotification::class, 1);
        $convite = Convite::sole();
        $this->assertSame(['Elisa', 'elisa@example.com', $this->chefe->id], [$convite->nome, $convite->email, $convite->convidado_por_id]);
        $this->assertSame('convidada', $this->elisa->fresh()->situacao);
    }

    public function test_recusar_nao_avisa_ninguem(): void
    {
        Notification::fake();

        $this->responder('recusar')->assertSessionHas('status', 'Indicação de Elisa recusada.');
        $this->assertSame('recusada', $this->elisa->fresh()->situacao);
        $this->responder('convidar')->assertSessionHas('status', 'Esta indicação já foi respondida.');

        Notification::assertNothingSent();
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertDatabaseCount('convites', 0);
    }

    public function test_falha_no_envio_mantem_a_indicacao_pendente(): void
    {
        $this->mock(Dispatcher::class)->shouldReceive('sendNow')->andThrow(new TransportException('sem rede'));

        $this->responder('convidar')->assertSessionHasErrors(['envio' => 'Não consegui enviar o e-mail. Tente de novo daqui a pouco.']);

        $this->assertSame('pendente', $this->elisa->fresh()->situacao);
        $this->assertDatabaseCount('convites', 0);
    }

    public function test_quem_ja_ganhou_conta_nao_recebe_convite(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'elisa@example.com']);

        $this->responder('convidar')->assertSessionHasErrors(['envio' => 'Já existe uma conta com este e-mail.']);

        Notification::assertNothingSent();
        $this->responder('recusar')->assertSessionHasNoErrors();
    }

    /** Convidada pelo formulário, ou por um convite antigo reenviado: a indicação sai da lista. */
    public function test_convidar_por_outro_caminho_resolve_a_indicacao(): void
    {
        Notification::fake();
        $this->actingAs($this->chefe)->post('/admin/convites', ['nome' => 'Elisa', 'email' => 'Elisa@example.com'])->assertSessionHasNoErrors();
        $this->assertSame('convidada', $this->elisa->fresh()->situacao);

        $vencido = Convite::factory()->vencido()->create(['email' => 'davi@example.com']);
        $davi = Indicacao::factory()->create(['email' => 'davi@example.com']);
        $this->post("/admin/convites/{$vencido->id}/reenviar")->assertSessionHasNoErrors();
        $this->assertSame('convidada', $davi->fresh()->situacao);
    }
}
