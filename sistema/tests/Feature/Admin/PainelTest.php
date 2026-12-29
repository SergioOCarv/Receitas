<?php

namespace Tests\Feature\Admin;

use App\Acoes\CriarConta;
use App\Jobs\LerPedido;
use App\Models\Configuracao;
use App\Models\Convite;
use App\Models\Livro;
use App\Models\PedidoDeImportacao;
use App\Models\Receita;
use App\Models\UsoDeIa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Administração: consumo do mês, pessoas e limites (passo 62). */
class PainelTest extends TestCase
{
    use RefreshDatabase;

    private User $chefe;

    private User $ana;

    private User $bia;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->travelTo(Carbon::parse('2027-01-20 12:00', 'America/Sao_Paulo'));
        [$this->chefe, $this->ana, $this->bia] = array_map(
            fn (string $nome) => app(CriarConta::class)->executar($nome, Str::lower($nome).'@example.com', 'senha-bem-segura-1'), ['Chefe', 'Ana', 'Bia'],
        );
        $this->chefe->forceFill(['e_admin' => true])->save();
    }

    private function usar(?User $quem, int $custo, ?string $leitura = null): void
    {
        UsoDeIa::create(['user_id' => $quem?->id, 'leitura' => $leitura ?? (string) Str::uuid(), 'modelo' => 'x', 'tokens_entrada' => 1, 'tokens_saida' => 1, 'custo_microdolares' => $custo]);
    }

    private function pedido(User $quem): PedidoDeImportacao
    {
        return PedidoDeImportacao::forceCreate([
            'user_id' => $quem->id, 'livro_id' => $quem->livroPessoal->id, 'origem' => 'link', 'link' => 'https://segredo.example.com/bolo',
            'envio' => (string) Str::uuid(), 'situacao' => PedidoDeImportacao::RECEBIDO,
        ]);
    }

    public function test_so_o_administrador_entra(): void
    {
        $chamadas = [['get', 'admin'], ['get', 'admin/pessoas'], ['get', 'admin/limites'], ['put', 'admin/limites'],
            ['post', "admin/pessoas/{$this->bia->id}/bloquear"], ['post', "admin/pessoas/{$this->bia->id}/desbloquear"]];
        foreach ($chamadas as [$verbo, $endereco]) {
            $this->{$verbo}($endereco)->assertRedirect(route('login'));
        }
        $this->actingAs($this->ana);
        foreach ($chamadas as [$verbo, $endereco]) {
            $this->{$verbo}($endereco, ['cota_diaria' => 1, 'teto_mensal' => '1'])->assertForbidden();
        }
        $this->assertFalse($this->bia->refresh()->estaBloqueado());
        $this->assertSame(0, Configuracao::count());
    }

    public function test_o_resumo_soma_o_mes_e_conta_leituras_nao_chamadas(): void
    {
        $this->usar($this->ana, 5_000_000);
        UsoDeIa::query()->update(['criado_em' => now()->subMonth()]);
        $this->usar($this->ana, 900, 'mesma');
        $this->usar($this->ana, 1100, 'mesma'); // a fala do vídeo
        $this->usar($this->bia, 700);
        $this->usar(null, 300);                 // conta excluída
        UsoDeIa::create(['modelo' => 'x', 'tokens_entrada' => 1, 'tokens_saida' => 1, 'custo_microdolares' => 10]); // de antes do código da leitura
        Convite::factory()->create(['convidado_por_id' => $this->chefe->id]);

        $this->actingAs($this->chefe)->get('/admin')->assertInertia(fn (Assert $pagina) => $pagina->component('admin/Painel')
            ->where('mes', 'janeiro')
            ->where('gasto', 3010)
            ->where('leituras', 4)
            ->where('cota', 30)
            ->where('teto', 2_000_000)
            ->where('pessoas', 3)
            ->where('convites', 1));
    }

    public function test_pessoas_mostra_o_uso_sem_dizer_o_que_foi_lido(): void
    {
        $this->pedido($this->ana);
        Receita::factory()->for($this->ana->livroPessoal)->create(['autor_id' => $this->ana->id, 'titulo' => 'Receita secreta']);
        $this->usar($this->ana, 900, 'mesma');
        $this->usar($this->ana, 1100, 'mesma');
        $this->usar(null, 300);
        $this->bia->forceFill(['bloqueado_em' => now()])->save();

        $resposta = $this->actingAs($this->chefe)->get('/admin/pessoas')->assertInertia(fn (Assert $pagina) => $pagina->component('admin/Pessoas')
            ->where('mes', 'janeiro')
            ->where('semConta', 300)
            ->where('pessoas', [
                ['id' => $this->ana->id, 'nome' => 'Ana', 'email' => 'ana@example.com', 'foto' => null, 'leituras' => 1, 'gasto' => 2000, 'bloqueadaEm' => null, 'eu' => false],
                ['id' => $this->bia->id, 'nome' => 'Bia', 'email' => 'bia@example.com', 'foto' => null, 'leituras' => 0, 'gasto' => 0, 'bloqueadaEm' => '20/01/2027', 'eu' => false],
                ['id' => $this->chefe->id, 'nome' => 'Chefe', 'email' => 'chefe@example.com', 'foto' => null, 'leituras' => 0, 'gasto' => 0, 'bloqueadaEm' => null, 'eu' => true],
            ])->etc());
        $this->assertStringNotContainsString('segredo.example.com', $resposta->getContent());
        $this->assertStringNotContainsString('Receita secreta', $resposta->getContent());
    }

    public function test_bloquear_tira_a_pessoa_do_app_e_mantem_as_receitas(): void
    {
        $livro = Livro::factory()->compartilhado()->for($this->bia, 'dono')->create();
        $livro->membros()->attach($this->ana);
        $receita = Receita::factory()->for($livro)->create(['autor_id' => $this->ana->id]);
        DB::table('sessions')->insert(['id' => 'celular', 'user_id' => $this->ana->id, 'payload' => '', 'last_activity' => time()]);
        $lembrar = $this->ana->remember_token;

        $this->actingAs($this->chefe)->post("/admin/pessoas/{$this->ana->id}/bloquear")
            ->assertRedirect(route('admin.pessoas'))->assertSessionHas('status', 'Acesso de Ana bloqueado.');

        $this->assertTrue($this->ana->refresh()->estaBloqueado());
        $this->assertNotSame($lembrar, $this->ana->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'celular']);
        $this->actingAs($this->bia)->get(route('receitas.show', $receita))->assertOk();

        // Outro toque não muda a data.
        $this->travel(2)->days();
        $this->actingAs($this->chefe)->post("/admin/pessoas/{$this->ana->id}/bloquear")->assertRedirect();
        $this->assertSame('20/01/2027', $this->ana->refresh()->bloqueado_em->format('d/m/Y'));
    }

    public function test_ninguem_bloqueia_a_si_mesmo(): void
    {
        $this->actingAs($this->chefe)->post("/admin/pessoas/{$this->chefe->id}/bloquear")->assertForbidden();
        $this->assertFalse($this->chefe->refresh()->estaBloqueado());
    }

    public function test_desbloquear_poe_na_fila_so_o_que_esperava_da_pessoa(): void
    {
        $this->ana->forceFill(['bloqueado_em' => now()])->save();
        $guardado = $this->pedido($this->ana);
        $this->pedido($this->ana)->forceFill(['situacao' => PedidoDeImportacao::PRONTO])->save();
        $this->pedido($this->bia);

        $this->actingAs($this->chefe)->post("/admin/pessoas/{$this->ana->id}/desbloquear")
            ->assertRedirect(route('admin.pessoas'))->assertSessionHas('status', 'Acesso de Ana liberado.');

        $this->assertFalse($this->ana->refresh()->estaBloqueado());
        Queue::assertPushed(LerPedido::class, 1);
        Queue::assertPushed(LerPedido::class, fn (LerPedido $trabalho) => $trabalho->pedido === $guardado->id);
    }

    /** @return array<string, array{string, int}> */
    public static function tetos(): array
    {
        return ['vírgula' => ['2,50', 2_500_000], 'ponto' => ['0.29', 290_000], 'uma casa' => ['1,5', 1_500_000], 'inteiro' => ['100', 100_000_000], 'zero' => ['0', 0]];
    }

    #[DataProvider('tetos')]
    public function test_os_limites_sao_salvos(string $digitado, int $microdolares): void
    {
        $this->actingAs($this->chefe)->put('/admin/limites', ['cota_diaria' => 50, 'cota_manuscritas' => 7, 'teto_mensal' => $digitado])
            ->assertRedirect(route('admin.painel'))->assertSessionHas('status', 'Limites salvos.');

        $this->assertSame([50, 7, $microdolares], [Configuracao::atual()->cota_diaria, Configuracao::atual()->cota_manuscritas, Configuracao::atual()->teto_mensal_microdolares]);
    }

    public function test_a_tela_dos_limites_mostra_os_atuais(): void
    {
        $this->actingAs($this->chefe)->get('/admin/limites')
            ->assertInertia(fn (Assert $pagina) => $pagina->component('admin/Limites')->where('cota', 30)->where('manuscritas', 10)->where('teto', '2,00'));
        Configuracao::atual()->fill(['teto_mensal_microdolares' => 290_000])->save();
        $this->get('/admin/limites')->assertInertia(fn (Assert $pagina) => $pagina->where('teto', '0,29'));
    }

    /** @return array<string, array{mixed, mixed, string, 3?: mixed}> */
    public static function recusados(): array
    {
        return [
            'cota negativa' => [-1, '2', 'cota_diaria'], 'cota demais' => [501, '2', 'cota_diaria'], 'cota quebrada' => ['1,5', '2', 'cota_diaria'], 'cota vazia' => ['', '2', 'cota_diaria'],
            'teto negativo' => [30, '-1', 'teto_mensal'], 'teto demais' => [30, '100,01', 'teto_mensal'], 'três casas' => [30, '1,234', 'teto_mensal'],
            'teto em texto' => [30, 'dois', 'teto_mensal'], 'teto em lista' => [30, ['2'], 'teto_mensal'], 'teto vazio' => [30, '', 'teto_mensal'],
            'cursiva negativa' => [30, '2', 'cota_manuscritas', -1], 'cursiva demais' => [30, '2', 'cota_manuscritas', 501], 'cursiva vazia' => [30, '2', 'cota_manuscritas', ''],
        ];
    }

    #[DataProvider('recusados')]
    public function test_limites_fora_da_faixa_sao_recusados(mixed $cota, mixed $teto, string $campo, mixed $manuscritas = 10): void
    {
        $this->actingAs($this->chefe)->put('/admin/limites', ['cota_diaria' => $cota, 'cota_manuscritas' => $manuscritas, 'teto_mensal' => $teto])->assertSessionHasErrors($campo);
        $this->assertSame(0, Configuracao::count());
    }
}
