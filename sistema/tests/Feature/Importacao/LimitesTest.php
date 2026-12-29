<?php

namespace Tests\Feature\Importacao;

use App\Acoes\CriarConta;
use App\Acoes\RegistrarPedido;
use App\Ia\ExtratorDeReceita;
use App\Ia\LeituraDePaginas;
use App\Ia\ReceitaExtraida;
use App\Jobs\LerPedido;
use App\Leitura\FalhaDeLeitura;
use App\Leitura\LeitorDoInstagram;
use App\Leitura\TextoLido;
use App\Models\Configuracao;
use App\Models\Receita;
use App\Models\UsoDeIa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Cota diária por pessoa e teto mensal de todos (passo 61). Passou do limite, nem o link é aberto. */
class LimitesTest extends TestCase
{
    use RefreshDatabase;

    private const DO_MES = 'O app chegou ao limite de leituras deste mês. Tente de novo a partir do dia 1º.';

    private const DESLIGADA = 'A leitura automática está desligada. Fale com o administrador.';

    private User $ana;

    private User $bia;

    private int $links = 0;

    private int $lidos = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->travelTo(Carbon::parse('2027-01-20 12:00', 'America/Sao_Paulo'));
        [$this->ana, $this->bia] = array_map(
            fn (string $nome) => app(CriarConta::class)->executar($nome, "{$nome}@example.com", 'senha-bem-segura-1'), ['ana', 'bia'],
        );
        $this->app->instance(LeitorDoInstagram::class, new class(fn () => $this->lidos++) extends LeitorDoInstagram
        {
            public function __construct(private \Closure $contar) {}

            public function ler(string $link): TextoLido
            {
                ($this->contar)();

                return new TextoLido('Bolo', $link, null);
            }
        });
        $this->app->instance(ExtratorDeReceita::class, new class implements ExtratorDeReceita
        {
            public function doTexto(string $texto): ReceitaExtraida
            {
                return ReceitaExtraida::daResposta([
                    'eh_receita' => true, 'titulo' => 'Bolo', 'descricao' => '', 'porcoes' => '', 'tempo' => '',
                    'ingredientes' => ['3 ovos'], 'passos' => ['Asse.'], 'tipos' => ['doce'], 'idioma_original' => 'pt', 'preparo_incompleto' => false,
                ]);
            }

            public function dasPaginas(array $paginas): LeituraDePaginas
            {
                throw new \LogicException('Link não é foto.');
            }

            public function daManuscrita(array $paginas): LeituraDePaginas
            {
                throw new FalhaDeLeitura('Não deu para ler a letra.');
            }
        });
    }

    private function limites(int $cota = 30, int $teto = 2_000_000): void
    {
        Configuracao::atual()->fill(['cota_diaria' => $cota, 'teto_mensal_microdolares' => $teto])->save();
    }

    private function gastar(int $microdolares): void
    {
        UsoDeIa::create(['modelo' => 'x', 'tokens_entrada' => 1, 'tokens_saida' => 1, 'custo_microdolares' => $microdolares]);
    }

    private function ler(?User $quem = null): Receita
    {
        $quem ??= $this->ana;
        $n = ++$this->links;
        $pedido = app(RegistrarPedido::class)->executar($quem, $quem->livroPessoal, (string) Str::uuid(), "https://www.instagram.com/reel/R{$n}/", []);
        $this->rodar($pedido->id);

        return Receita::where('pedido_id', $pedido->id)->sole();
    }

    private function rodar(int $pedido): void
    {
        $this->app->call([new LerPedido($pedido), 'handle']);
    }

    private function assertLeu(?User $quem = null): void
    {
        $this->assertSame([Receita::PRONTA, null], [($receita = $this->ler($quem))->situacao, $receita->motivo_rascunho]);
    }

    private function assertParou(string $motivo, ?User $quem = null): Receita
    {
        $antes = $this->lidos;
        $receita = $this->ler($quem);
        $this->assertSame([Receita::RASCUNHO, $motivo], [$receita->situacao, $receita->motivo_rascunho]);
        $this->assertSame($antes, $this->lidos, 'O link foi aberto.');

        return $receita;
    }

    public function test_sem_nada_configurado_valem_30_por_dia_e_2_dolares_por_mes(): void
    {
        $this->assertSame([30, 2_000_000], [Configuracao::atual()->cota_diaria, Configuracao::atual()->teto_mensal_microdolares]);
        $this->limites(cota: 5);
        $this->limites(cota: 6);
        $this->assertSame([1, 6], [Configuracao::count(), Configuracao::atual()->cota_diaria]);
    }

    public function test_a_cota_e_de_cada_pessoa_e_muda_na_hora(): void
    {
        $this->limites(cota: 2);
        $this->assertLeu();
        $this->assertLeu();
        $this->assertParou('Você já usou as 2 leituras de hoje. Tente de novo amanhã.');
        $this->assertLeu($this->bia);

        $this->limites(cota: 3);
        $this->assertLeu();
        $this->limites(cota: 1);
        $this->assertParou('Você já usou a sua leitura de hoje. Tente de novo amanhã.');
    }

    public function test_o_dia_vira_a_meia_noite_de_brasilia_e_ler_de_novo_funciona(): void
    {
        $this->limites(cota: 1);
        $this->assertLeu();
        $this->travelTo(Carbon::parse('2027-01-20 23:59', 'America/Sao_Paulo'));
        $receita = $this->assertParou('Você já usou a sua leitura de hoje. Tente de novo amanhã.');

        $this->travelTo(Carbon::parse('2027-01-21 00:00', 'America/Sao_Paulo'));
        $this->actingAs($this->ana)->post(route('receitas.ler-de-novo', $receita))->assertRedirect();
        $this->rodar($receita->pedido_id);
        $this->assertSame(Receita::PRONTA, $receita->refresh()->situacao);
    }

    public function test_o_teto_para_todos_ate_o_mes_virar(): void
    {
        $this->gastar(1_999_999);
        $this->assertLeu();
        $this->gastar(1);
        $receita = $this->assertParou(self::DO_MES);
        $this->assertParou(self::DO_MES, $this->bia);

        $this->limites(teto: 3_000_000);
        $this->assertLeu();
        $this->limites();

        $this->travelTo(Carbon::parse('2027-02-01 00:00', 'America/Sao_Paulo'));
        $this->actingAs($this->ana)->post(route('receitas.ler-de-novo', $receita))->assertRedirect();
        $this->rodar($receita->pedido_id);
        $this->assertSame(Receita::PRONTA, $receita->refresh()->situacao);
    }

    public function test_o_teto_estourado_nao_gasta_a_leitura_do_dia(): void
    {
        $this->limites(cota: 1);
        $this->gastar(2_000_000);
        $this->assertParou(self::DO_MES);

        $this->limites(cota: 1, teto: 3_000_000);
        $this->assertLeu();
    }

    public function test_zero_desliga_a_leitura(): void
    {
        $this->limites(cota: 0);
        $this->assertParou(self::DESLIGADA);
        $this->limites(teto: 0);
        $this->assertParou(self::DESLIGADA);
    }
}
