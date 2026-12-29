<?php

namespace Tests\Feature\Importacao;

use Anthropic\Client;
use App\Acoes\CriarConta;
use App\Acoes\ExcluirConta;
use App\Acoes\RegistrarPedido;
use App\Consultas\ConsumoDeIa;
use App\Ia\ExtratorClaude;
use App\Ia\ExtratorDeReceita;
use App\Ia\Preco;
use App\Jobs\LerPedido;
use App\Leitura\FalhaDeLeitura;
use App\Leitura\LeitorDoYoutube;
use App\Leitura\TextoLido;
use App\Models\PedidoDeImportacao;
use App\Models\Receita;
use App\Models\UsoDeIa;
use App\Models\User;
use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/** Cada chamada à IA fica registrada, com o custo estimado (passo 60). O SDK é o de verdade; só a internet é simulada. */
class UsoDeIaTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        Queue::fake();
        Http::fake(['http://leitor:8080/*' => Http::response(['fala' => 'agora asse'])]);
        $this->ana = app(CriarConta::class)->executar('Ana', 'ana@example.com', 'senha-bem-segura-1');
    }

    private function ia(Response|\Throwable ...$respostas): ExtratorClaude
    {
        $extrator = new ExtratorClaude(new Client(apiKey: 'x', requestOptions: [
            'transporter' => new Guzzle(['handler' => HandlerStack::create(new MockHandler(array_values($respostas))), 'http_errors' => false]),
            'maxRetries' => 0,
        ]), 'claude-haiku-5-5');
        $this->app->instance(ExtratorDeReceita::class, $extrator);

        return $extrator;
    }

    private function mensagem(array $mudancas = [], string $parou = 'end_turn', array $uso = []): Response
    {
        return new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'id' => 'msg_1', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-haiku-5-5',
            'content' => [['type' => 'text', 'citations' => null, 'text' => json_encode([
                'eh_receita' => true, 'titulo' => 'Bolo', 'descricao' => '', 'porcoes' => '', 'tempo' => '', 'ingredientes' => ['3 ovos'],
                'passos' => ['Asse.'], 'tipos' => ['doce'], 'idioma_original' => 'pt', 'preparo_incompleto' => false, ...$mudancas,
            ])]],
            'stop_reason' => $parou, 'stop_sequence' => null, 'stop_details' => null,
            'usage' => ['input_tokens' => 3000, 'output_tokens' => 1200, ...$uso],
        ]));
    }

    /** Um vídeo lido pela fila, do pedido à receita. */
    private function lerVideo(): PedidoDeImportacao
    {
        $this->app->instance(LeitorDoYoutube::class, new class extends LeitorDoYoutube
        {
            public function __construct() {}

            public function ler(string $link): TextoLido
            {
                return new TextoLido('3 ovos', $link, null);
            }
        });
        $pedido = app(RegistrarPedido::class)->executar($this->ana, $this->ana->livroPessoal, (string) Str::uuid(), 'https://youtu.be/abcdefghijk', []);
        $this->app->call([new LerPedido($pedido->id), 'handle']);

        return $pedido->refresh();
    }

    private function gastar(int $microdolares, string $quando): void
    {
        $uso = new UsoDeIa;
        $uso->forceFill(['modelo' => 'x', 'tokens_entrada' => 1, 'tokens_saida' => 1, 'custo_microdolares' => $microdolares, 'criado_em' => Carbon::parse($quando, 'America/Sao_Paulo')->utc()])->save();
    }

    /** @return array<string, array{int, int, int}> */
    public static function custos(): array
    {
        return [
            'comum' => [3000, 1200, 900],             // 300 + 600
            'arredonda para cima' => [1, 0, 1],
            'sem erro de arredondamento' => [10, 10, 6],
            'no limite da faixa' => [100_000, 1000, 10_500],
            'acima do limite, tudo mais caro' => [100_001, 1000, 52_501],
        ];
    }

    #[DataProvider('custos')]
    public function test_custo_em_milionesimos_de_dolar(int $entrada, int $saida, int $custo): void
    {
        $this->assertSame($custo, Preco::microdolares('claude-haiku-5-5', $entrada, $saida));
    }

    public function test_video_com_fala_grava_as_duas_chamadas_da_pessoa(): void
    {
        $this->ia($this->mensagem(['passos' => []]), $this->mensagem(uso: ['input_tokens' => 5000]));

        $this->assertSame('pronto', $this->lerVideo()->situacao);

        $usos = UsoDeIa::orderBy('id')->get();
        $this->assertSame([[3000, 1200, 900], [5000, 1200, 1100]], $usos->map(fn (UsoDeIa $uso) => [$uso->tokens_entrada, $uso->tokens_saida, $uso->custo_microdolares])->all());
        $this->assertSame([$this->ana->id, $this->ana->id], $usos->pluck('user_id')->all());
        $this->assertSame('claude-haiku-5-5', $usos[0]->modelo);
        $this->assertSame(2000, ConsumoDeIa::doMes());
        $this->assertSame(1, ConsumoDeIa::leiturasDoMes()); // duas chamadas, uma leitura

        Receita::sole()->forceDelete();
        $this->ia($this->mensagem());
        $this->lerVideo();
        $this->assertSame(2, ConsumoDeIa::leiturasDoMes());
    }

    public function test_resposta_cortada_recusada_ou_com_defeito_tambem_custa(): void
    {
        $ia = $this->ia($this->mensagem(parou: 'max_tokens'), $this->mensagem(parou: 'refusal'), $this->mensagem(['titulo' => '']));

        foreach (range(1, 3) as $quantas) {
            try {
                $ia->doTexto('Bolo');
                $this->fail('Extraiu.');
            } catch (FalhaDeLeitura) {
                $this->assertSame($quantas, UsoDeIa::count());
            }
        }
    }

    public function test_os_tokens_guardados_pela_api_entram_na_conta(): void
    {
        $this->ia($this->mensagem(uso: ['cache_creation_input_tokens' => 200, 'cache_read_input_tokens' => 100]))->doTexto('Bolo');

        $this->assertSame(3300, UsoDeIa::sole()->tokens_entrada);
    }

    public function test_erro_da_api_nao_grava(): void
    {
        $ia = $this->ia(new Response(529, ['Content-Type' => 'application/json'], '{"type":"error","error":{"type":"overloaded_error","message":"x"}}'),
            new ConnectException('timed out', new Request('POST', 'https://api.anthropic.com')));

        foreach (range(1, 2) as $_) {
            try {
                $ia->doTexto('Bolo');
                $this->fail('Extraiu.');
            } catch (FalhaDeLeitura) {
                $this->assertSame(0, UsoDeIa::count());
            }
        }
    }

    public function test_falha_ao_gravar_o_uso_avisa_no_log_e_nao_perde_a_receita(): void
    {
        Exceptions::fake();
        UsoDeIa::creating(fn () => throw new RuntimeException('banco fora'));
        $this->ia($this->mensagem());

        $this->assertSame('pronto', $this->lerVideo()->situacao);

        $this->assertSame('Bolo', Receita::sole()->titulo);
        Exceptions::assertReported(RuntimeException::class);
    }

    public function test_excluir_a_conta_deixa_o_custo_sem_a_pessoa(): void
    {
        $this->ia($this->mensagem());
        $this->lerVideo();
        app(ExcluirConta::class)->executar($this->ana);

        $this->assertNull(UsoDeIa::sole()->user_id);
        $this->assertSame(900, ConsumoDeIa::doMes());
    }

    public function test_o_mes_vira_no_horario_de_brasilia(): void
    {
        $this->gastar(5, '2027-01-31 23:59:59');
        $this->gastar(70, '2027-02-01 00:00:00');
        $this->gastar(100, '2027-02-28 23:59:59');

        // 1h da manhã de 1º de fevereiro em UTC ainda é janeiro em Brasília.
        $this->travelTo(Carbon::parse('2027-02-01 01:00', 'UTC'));
        $this->assertSame(5, ConsumoDeIa::doMes());
        $this->travelTo(Carbon::parse('2027-03-01 02:59', 'UTC'));
        $this->assertSame(170, ConsumoDeIa::doMes());
        $this->travelTo(Carbon::parse('2027-03-01 03:00', 'UTC'));
        $this->assertSame(0, ConsumoDeIa::doMes());
    }
}
