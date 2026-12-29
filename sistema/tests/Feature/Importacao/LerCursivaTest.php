<?php

namespace Tests\Feature\Importacao;

use Anthropic\Client;
use App\Acoes\CriarConta;
use App\Acoes\RegistrarPedido;
use App\Consultas\ConsumoDeIa;
use App\Ia\ExtratorClaude;
use App\Ia\ExtratorDeReceita;
use App\Ia\Preco;
use App\Jobs\LerPedido;
use App\Models\Configuracao;
use App\Models\PedidoDeImportacao;
use App\Models\Receita;
use App\Models\UsoDeIa;
use App\Models\User;
use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** A letra cursiva é lida por um modelo mais forte, com cota do mês (C-128). O SDK é o de verdade; só a internet é simulada. */
class LerCursivaTest extends TestCase
{
    use RefreshDatabase;

    private const HAIKU = 'claude-haiku-5-5';

    private const SONNET = 'claude-sonnet-5-6';

    private const DA_COTA = 'Você já usou as 10 leituras de letra cursiva deste mês. Dá para guardar só a foto agora ou ler de novo a partir do dia 1º.';

    private User $ana;

    private MockHandler $respostas;

    /** @var list<array{request: Request}> */
    private array $enviados = [];

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        Storage::fake('local');
        Storage::fake('public');
        $this->travelTo(Carbon::parse('2027-01-20 12:00', 'America/Sao_Paulo'));
        $this->ana = app(CriarConta::class)->executar('Ana', 'ana@example.com', 'senha-bem-segura-1');

        $pilha = HandlerStack::create($this->respostas = new MockHandler);
        $pilha->push(Middleware::history($this->enviados));
        $this->app->instance(ExtratorDeReceita::class, new ExtratorClaude(new Client(apiKey: 'x', requestOptions: [
            'transporter' => new Guzzle(['handler' => $pilha, 'http_errors' => false]), 'maxRetries' => 0,
        ]), self::HAIKU));
    }

    private function resposta(string $situacao, int $receitas = 0, string $explicacao = '', string $parou = 'end_turn'): Response
    {
        return new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'id' => 'msg_1', 'type' => 'message', 'role' => 'assistant', 'model' => 'x',
            'content' => [['type' => 'text', 'citations' => null, 'text' => json_encode([
                'situacao' => $situacao, 'explicacao' => $explicacao,
                'receitas' => array_fill(0, $receitas, [
                    'titulo' => 'Carne louca', 'titulo_deduzido' => false, 'descricao' => '', 'porcoes' => '', 'tempo' => '',
                    'ingredientes' => ['3 kg de carne', '2 latas de pomarola'], 'passos' => ['Refogue.'], 'tipos' => ['salgado'],
                    'idioma_original' => 'pt', 'trechos_duvidosos' => ['pomarola'],
                ]),
            ])]],
            'stop_reason' => $parou, 'stop_sequence' => null, 'stop_details' => null,
            'usage' => ['input_tokens' => 3000, 'output_tokens' => 1000],
        ]));
    }

    private function pedir(): PedidoDeImportacao
    {
        return app(RegistrarPedido::class)->executar($this->ana, $this->ana->livroPessoal, (string) Str::uuid(), null, [UploadedFile::fake()->image('caderno.jpg', 300, 400)]);
    }

    private function ler(Response|\Throwable ...$respostas): Receita
    {
        $this->respostas->append(...$respostas);
        $pedido = $this->pedir();
        $this->app->call([new LerPedido($pedido->id), 'handle']);

        return Receita::where('pedido_id', $pedido->id)->orderBy('id')->firstOrFail();
    }

    private function lerDeNovo(Receita $receita, Response ...$respostas): Receita
    {
        $this->respostas->append(...$respostas);
        $this->actingAs($this->ana)->post(route('receitas.ler-de-novo', $receita))->assertRedirect();
        $this->app->call([new LerPedido($receita->pedido_id), 'handle']);

        return $receita->refresh();
    }

    /** @return list<string> os modelos chamados, na ordem */
    private function modelos(): array
    {
        return array_map(fn (array $envio) => json_decode((string) $envio['request']->getBody(), true)['model'], $this->enviados);
    }

    private function usar(int $quantas, ?User $quem = null): void
    {
        foreach (range(1, $quantas) as $n) {
            UsoDeIa::create(['user_id' => ($quem ?? $this->ana)->id, 'leitura' => (string) Str::uuid(), 'modelo' => self::SONNET, 'tokens_entrada' => 1, 'tokens_saida' => 1, 'custo_microdolares' => 1]);
        }
    }

    private function assertSoAFoto(string $motivo, Receita $receita): void
    {
        $this->assertSame([Receita::RASCUNHO, $motivo, true], [$receita->situacao, $receita->motivo_rascunho, $receita->letra_cursiva]);
        $this->assertFalse($receita->a_conferir);
        $this->actingAs($this->ana)->put(route('receitas.update', $receita), ['titulo' => 'Da vó', 'rascunho' => false])->assertSessionHasNoErrors();
        $this->assertSame(1, $receita->fotosOriginais()->count());
    }

    public function test_a_manuscrita_passa_para_o_sonnet_e_chega_para_conferir(): void
    {
        $receita = $this->ler($this->resposta('manuscrita'), $this->resposta('ok', 1));

        $this->assertSame([self::HAIKU, self::SONNET], $this->modelos());
        $this->assertSame([Receita::PRONTA, 'Carne louca', true, true], [$receita->situacao, $receita->titulo, $receita->letra_cursiva, $receita->a_conferir]);
        $this->assertSame(['3 kg de carne', '2 latas de pomarola'], $receita->ingredientes->pluck('texto')->all());
        $this->assertSame(['pomarola'], $receita->duvidas['trechos']);

        // Haiku: 300 + 500. Sonnet: 6.000 + 10.000. As duas chamadas são uma leitura.
        $this->assertSame([800, 16_000], UsoDeIa::orderBy('id')->pluck('custo_microdolares')->all());
        $this->assertSame([1, 1], [ConsumoDeIa::leiturasDoMes(), ConsumoDeIa::manuscritasDoMes($this->ana)]);

        $formato = json_decode((string) $this->enviados[1]['request']->getBody(), true)['output_config']['format']['schema'];
        $this->assertSame(['ok', 'incompleta', 'ilegivel', 'sem_receita'], $formato['properties']['situacao']['enum']);
    }

    public function test_depois_do_conferi_a_foto_original_continua(): void
    {
        $receita = $this->ler($this->resposta('manuscrita'), $this->resposta('ok', 1));
        $this->assertCount(2, Storage::disk('local')->allFiles()); // a do envio e a da receita

        $this->actingAs($this->ana)->post(route('receitas.conferir', $receita))->assertRedirect();
        $this->assertFalse($receita->refresh()->a_conferir);
        $this->assertSame([$receita->fotosOriginais()->sole()->arquivo], Storage::disk('local')->allFiles());
    }

    public function test_duas_receitas_na_mesma_folha_ficam_as_duas_com_a_foto(): void
    {
        $this->ler($this->resposta('manuscrita'), $this->resposta('ok', 2));
        $this->assertSame([[true, 1], [true, 1]], Receita::withCount('fotosOriginais')->get()->map(fn (Receita $r) => [$r->letra_cursiva, $r->fotos_originais_count])->all());
    }

    public function test_a_pagina_impressa_nao_chama_o_sonnet(): void
    {
        $receita = $this->ler($this->resposta('ok', 1));
        $this->assertSame([self::HAIKU], $this->modelos());
        $this->assertSame([false, 0], [$receita->letra_cursiva, $receita->fotosOriginais()->count()]);
    }

    public function test_acabaram_as_dez_do_mes(): void
    {
        $bia = app(CriarConta::class)->executar('Bia', 'bia@example.com', 'senha-bem-segura-1');
        $this->usar(10, $bia); // a cota é de cada pessoa
        $this->usar(9);
        $this->assertSame(Receita::PRONTA, $this->ler($this->resposta('manuscrita'), $this->resposta('ok', 1))->situacao);

        $receita = $this->ler($this->resposta('manuscrita'));
        $this->assertSame(0, $this->respostas->count());
        $this->assertSame([self::HAIKU, self::SONNET, self::HAIKU], $this->modelos());
        $this->assertSame(self::DA_COTA, $receita->motivo_rascunho);

        // No dia 1º, de Brasília, "Ler de novo" funciona e vai direto ao Sonnet.
        $this->travelTo(Carbon::parse('2027-01-31 23:59', 'America/Sao_Paulo'));
        $this->assertSame(self::DA_COTA, $this->lerDeNovo($receita)->motivo_rascunho);
        $this->travelTo(Carbon::parse('2027-02-01 00:00', 'America/Sao_Paulo'));
        $this->assertSame(Receita::PRONTA, $this->lerDeNovo($receita, $this->resposta('ok', 1))->situacao);
        $this->assertSame(self::SONNET, last($this->modelos()));
        $this->assertSame(1, $receita->fotosOriginais()->count());
    }

    public function test_sem_cota_da_para_guardar_so_a_foto(): void
    {
        $this->usar(10);
        $this->assertSoAFoto(self::DA_COTA, $this->ler($this->resposta('manuscrita')));
    }

    public function test_a_cota_muda_na_administracao_e_zero_desliga_so_a_cursiva(): void
    {
        Configuracao::atual()->fill(['cota_manuscritas' => 1])->save();
        $this->usar(1);
        $this->assertStringStartsWith('Você já usou a sua leitura de letra cursiva deste mês.', $this->ler($this->resposta('manuscrita'))->motivo_rascunho);

        Configuracao::atual()->fill(['cota_manuscritas' => 0])->save();
        $this->assertSoAFoto('A leitura de letra cursiva está desligada. Dá para guardar só a foto.', $this->ler($this->resposta('manuscrita')));
        $this->assertSame(Receita::PRONTA, $this->ler($this->resposta('ok', 1))->situacao);
    }

    public function test_o_teto_do_mes_vale_antes_do_sonnet(): void
    {
        // A própria chamada do Haiku (800) estoura o teto.
        Configuracao::atual()->fill(['teto_mensal_microdolares' => 500])->save();
        $this->assertSoAFoto('O app chegou ao limite de leituras deste mês. Tente de novo a partir do dia 1º.', $this->ler($this->resposta('manuscrita')));
        $this->assertSame([self::HAIKU], $this->modelos());
    }

    public function test_sonnet_fora_do_ar_nao_gasta_a_cota_nem_perde_a_marca(): void
    {
        $receita = $this->ler($this->resposta('manuscrita'), new ConnectException('caiu', new Request('POST', '/')));
        $this->assertSame(0, ConsumoDeIa::manuscritasDoMes($this->ana));
        $this->assertSoAFoto('A leitura automática está ocupada. Tente de novo mais tarde.', $receita);
    }

    public function test_letra_dificil_recusa_ou_formato_errado_viram_rascunho_com_a_marca(): void
    {
        $this->assertSoAFoto('A letra está muito apagada.', $this->ler($this->resposta('manuscrita'), $this->resposta('ilegivel', 1, 'A letra está muito apagada.')));
        $this->assertSoAFoto('A inteligência artificial não aceitou ler esse conteúdo.', $this->ler($this->resposta('manuscrita'), $this->resposta('ok', 1, parou: 'refusal')));
        $this->assertSoAFoto('A leitura da receita veio com defeito. Tente de novo.', $this->ler($this->resposta('manuscrita'), $this->resposta('ok', 1, parou: 'schema_enforcement_failed')));
        $this->assertSame(3, ConsumoDeIa::manuscritasDoMes($this->ana)); // a IA respondeu: contam
    }

    public function test_marcada_a_mao_ler_de_novo_vai_direto_ao_sonnet(): void
    {
        $receita = $this->ler($this->resposta('ilegivel'));
        $this->actingAs($this->ana)->put(route('receitas.update', $receita), ['titulo' => $receita->titulo, 'rascunho' => true, 'letra_cursiva' => true]);

        $this->assertSame([Receita::PRONTA, true], [$this->lerDeNovo($receita->refresh(), $this->resposta('ok', 1))->situacao, $receita->letra_cursiva]);
        $this->assertSame([self::HAIKU, self::SONNET], $this->modelos());
    }

    public function test_os_dois_modelos_tem_preco_e_sao_diferentes(): void
    {
        $this->assertNotSame(config('ia.modelo'), config('ia.modelo_da_manuscrita'));
        $this->assertGreaterThan(Preco::microdolares(config('ia.modelo'), 1000, 1000), Preco::microdolares(config('ia.modelo_da_manuscrita'), 1000, 1000));
    }
}
