<?php

namespace Tests\Feature\Admin;

use App\Avisos\AvisosDeIa;
use App\Avisos\CaixaDeAvisos;
use App\Models\Configuracao;
use App\Models\SaldoDeIa;
use App\Models\UsoDeIa;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Avisos ao administrador: o app grava um arquivo, e uma tarefa do notebook envia pela agentes@ (passo 63). */
class AvisosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config(['ia.chave_vence_em' => null]);
        $this->travelTo(Carbon::parse('2027-01-15 12:00', 'America/Sao_Paulo'));
    }

    private function gastar(int $custo): void
    {
        UsoDeIa::create(['modelo' => 'x', 'tokens_entrada' => 1, 'tokens_saida' => 1, 'custo_microdolares' => $custo]);
    }

    /** Confere o que há de novo na caixa e a esvazia, como a tarefa do notebook. @return list<string> */
    private function conferir(): array
    {
        $this->artisan('bombocado:conferir-avisos')->assertSuccessful();

        return $this->esvaziar();
    }

    /** @return list<string> */
    private function esvaziar(): array
    {
        $disco = Storage::disk('local');

        return array_map(function (string $arquivo) use ($disco) {
            $this->assertStringEndsWith('.txt', $arquivo); // nada pela metade
            $texto = $disco->get($arquivo);
            $disco->delete($arquivo);

            return $texto;
        }, $disco->files('avisos'));
    }

    public function test_80_por_cento_do_limite_avisa_uma_vez_por_mes(): void
    {
        $this->gastar(1_599_999);
        $this->assertSame([], $this->conferir());

        $this->gastar(10_001);
        $avisos = $this->conferir();
        $this->assertCount(1, $avisos);
        $this->assertStringStartsWith("Bom Bocado: 80% do limite da IA usado em janeiro - teste do docker\n\nO Bom Bocado já usou 80%", $avisos[0]);
        $this->assertStringContainsString("- Gasto em janeiro: US$ 1,61\n- Limite do mês: US$ 2,00\n", $avisos[0]);
        $this->assertStringContainsString(route('admin.painel'), $avisos[0]);

        $this->gastar(10_000);
        $this->assertSame([], $this->conferir());

        $this->travelTo(Carbon::parse('2027-02-01 00:10', 'America/Sao_Paulo'));
        $this->assertSame([], $this->conferir());
        $this->gastar(1_700_000);
        $this->assertStringContainsString('usado em fevereiro', $this->conferir()[0]);
    }

    public function test_passar_direto_dos_100_por_cento_manda_so_o_de_100(): void
    {
        $this->gastar(1_400_000);
        $this->conferir();
        $this->gastar(600_000);

        $avisos = $this->conferir();
        $this->assertCount(1, $avisos);
        $this->assertStringStartsWith('Bom Bocado: limite da IA atingido, leitura parada', $avisos[0]);

        // Mudar o limite não repete os avisos do mês.
        Configuracao::atual()->fill(['teto_mensal_microdolares' => 2_300_000])->save();
        $this->assertSame([], $this->conferir());
        $this->gastar(400_000);
        $this->assertSame([], $this->conferir());
    }

    public function test_leitura_desligada_nao_avisa(): void
    {
        Configuracao::atual()->fill(['teto_mensal_microdolares' => 0])->save();
        $this->gastar(5);
        $this->assertSame([], $this->conferir());
    }

    public function test_saldo_baixo_avisa_uma_vez_por_saldo_informado(): void
    {
        $this->assertSame([], $this->conferir());

        SaldoDeIa::create(['valor_microdolares' => 1_500_000]);
        $this->gastar(500_000);
        $this->assertSame([], $this->conferir()); // US$ 1 exato ainda não é "abaixo"

        $this->gastar(1);
        $avisos = $this->conferir();
        $this->assertCount(1, $avisos);
        $this->assertStringStartsWith('Bom Bocado: saldo da API abaixo de US$ 1', $avisos[0]);
        $this->assertStringContainsString("- Saldo estimado: US$ 0,99\n- Último saldo informado: US$ 1,50, em 15/01/2027\n", $avisos[0]);
        $this->assertSame([], $this->conferir());

        $this->travel(1)->minutes();
        SaldoDeIa::create(['valor_microdolares' => 1_200_000]);
        $this->assertSame([], $this->conferir());
        $this->gastar(300_000);
        $this->assertCount(1, $this->conferir());
    }

    public function test_falta_de_credito_avisa_uma_vez_por_dia_de_brasilia(): void
    {
        $avisos = app(AvisosDeIa::class);
        $this->travelTo(Carbon::parse('2027-01-15 21:30', 'America/Sao_Paulo')); // dia 16 em UTC
        $avisos->semCredito();
        $this->travelTo(Carbon::parse('2027-01-15 23:30', 'America/Sao_Paulo'));
        $avisos->semCredito();
        $textos = $this->esvaziar();
        $this->assertCount(1, $textos);
        $this->assertStringStartsWith('Bom Bocado: API sem crédito, leitura parada', $textos[0]);

        $this->travelTo(Carbon::parse('2027-01-16 00:30', 'America/Sao_Paulo'));
        $avisos->semCredito();
        $this->assertCount(1, $this->esvaziar());
    }

    public function test_chave_avisa_30_dias_antes_e_uma_vez_so(): void
    {
        config(['ia.chave_vence_em' => '2027-07-01']);
        $this->travelTo(Carbon::parse('2027-05-31 23:50', 'America/Sao_Paulo'));
        $this->assertSame([], $this->conferir());

        $this->travelTo(Carbon::parse('2027-06-01 00:10', 'America/Sao_Paulo'));
        $avisos = $this->conferir();
        $this->assertStringStartsWith('Bom Bocado: a chave da API vence em 01/07/2027', $avisos[0]);
        $this->assertStringContainsString('vence em 01/07/2027, daqui a 30 dias.', $avisos[0]);

        $this->travel(5)->days();
        $this->assertSame([], $this->conferir());

        config(['ia.chave_vence_em' => '2028-07-01']); // chave trocada
        $this->assertSame([], $this->conferir());
    }

    /** @return array<string, array{string, string}> */
    public static function emCimaDaHora(): array
    {
        return ['amanhã' => ['2027-01-16', 'daqui a 1 dia.'], 'hoje' => ['2027-01-15', 'vence em 15/01/2027, hoje.']];
    }

    #[DataProvider('emCimaDaHora')]
    public function test_chave_em_cima_da_hora_tambem_avisa(string $data, string $trecho): void
    {
        config(['ia.chave_vence_em' => $data]);
        $this->assertStringContainsString($trecho, $this->conferir()[0]);
    }

    public function test_chave_vencida_nao_diz_que_ainda_vai_vencer(): void
    {
        config(['ia.chave_vence_em' => '2027-01-14']);
        $this->assertSame([], $this->conferir());
    }

    public function test_data_da_chave_errada_nao_impede_os_outros_avisos(): void
    {
        Exceptions::fake();
        config(['ia.chave_vence_em' => '31/02/2027']);
        $this->gastar(2_000_000);

        $this->assertCount(1, $this->conferir());
        Exceptions::assertReportedCount(1);
    }

    public function test_pasta_sem_permissao_nao_derruba_e_o_aviso_sai_depois(): void
    {
        Exceptions::fake();
        $disco = Storage::disk('local');
        $disco->put('avisos', 'um arquivo no lugar da pasta');

        app(CaixaDeAvisos::class)->gravar('teste-1', 'Assunto', 'Texto');
        Exceptions::assertReportedCount(1);

        $disco->delete('avisos');
        app(CaixaDeAvisos::class)->gravar('teste-1', 'Assunto', 'Texto');
        $this->assertSame(["Assunto - teste do docker\n\nTexto\n"], $this->esvaziar());
    }

    public function test_so_a_producao_manda_o_assunto_sem_a_marca_de_teste(): void
    {
        $this->app['env'] = 'production';
        app(CaixaDeAvisos::class)->gravar('teste-1', "Assunto\nem duas linhas", 'Texto');
        $this->assertSame(["Assunto em duas linhas\n\nTexto\n"], $this->esvaziar());
    }

    public function test_a_conferencia_esta_agendada(): void
    {
        $tarefa = collect(app(Schedule::class)->events())->first(fn ($evento) => str_contains((string) $evento->command, 'bombocado:conferir-avisos'));
        $this->assertSame('*/10 * * * *', $tarefa?->expression);
    }
}
