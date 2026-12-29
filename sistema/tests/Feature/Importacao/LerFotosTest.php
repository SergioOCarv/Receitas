<?php

namespace Tests\Feature\Importacao;

use App\Acoes\CriarConta;
use App\Acoes\ExcluirConta;
use App\Acoes\RegistrarPedido;
use App\Ia\ExtratorDeReceita;
use App\Ia\LeituraDePaginas;
use App\Ia\ReceitaExtraida;
use App\Jobs\LerPedido;
use App\Leitura\FalhaDeLeitura;
use App\Models\PaginaDoPedido;
use App\Models\PedidoDeImportacao;
use App\Models\Receita;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Imagick;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** As fotos de páginas impressas viram receita pela fila (passo 55a). */
class LerFotosTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    /** @var list<string> as páginas que a IA recebeu na última leitura */
    private array $recebidas = [];

    private int $chamadasDaIa = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        Queue::fake();
        $this->ana = app(CriarConta::class)->executar('Ana', 'ana@example.com', 'senha-bem-segura-1');
        $this->ia('ok', [$this->lida()]);
    }

    private function lida(array $mudancas = []): array
    {
        return [
            'titulo' => 'Pavê', 'titulo_deduzido' => false, 'descricao' => 'Gelado.', 'porcoes' => '', 'tempo' => '',
            'ingredientes' => ['3 gemas'], 'passos' => ['Leve à geladeira.'], 'tipos' => ['doce'], 'idioma_original' => 'pt',
            'trechos_duvidosos' => [], ...$mudancas,
        ];
    }

    /** @param  ?\Closure  $antes  roda durante a chamada da IA */
    private function ia(string $situacao, array $receitas = [], string $explicacao = '', ?\Closure $antes = null): void
    {
        $responder = function (array $paginas) use ($situacao, $receitas, $explicacao, $antes): LeituraDePaginas {
            $this->chamadasDaIa++;
            $this->recebidas = $paginas;
            $antes && $antes();

            return LeituraDePaginas::daResposta(['situacao' => $situacao, 'explicacao' => $explicacao, 'receitas' => $receitas]);
        };

        $this->app->instance(ExtratorDeReceita::class, new class($responder) implements ExtratorDeReceita
        {
            public function __construct(private \Closure $responder) {}

            public function doTexto(string $texto): ReceitaExtraida
            {
                throw new \LogicException('Foto não é texto.');
            }

            public function dasPaginas(array $paginas): LeituraDePaginas
            {
                return ($this->responder)($paginas);
            }

            public function daManuscrita(array $paginas): LeituraDePaginas
            {
                throw new FalhaDeLeitura('Não deu para ler a letra.');
            }
        });
    }

    private function pedir(UploadedFile ...$fotos): PedidoDeImportacao
    {
        return app(RegistrarPedido::class)->executar(
            $this->ana, $this->ana->livroPessoal, (string) Str::uuid(), null, $fotos ?: [UploadedFile::fake()->image('pagina.jpg', 300, 400)],
        );
    }

    private function rodar(PedidoDeImportacao $pedido): PedidoDeImportacao
    {
        $this->app->call([new LerPedido($pedido->id), 'handle']);

        return PedidoDeImportacao::find($pedido->id) ?? $pedido;
    }

    /** @return array{int, int, string} largura, altura e formato */
    private function medidas(string $imagem): array
    {
        $lida = new Imagick;
        $lida->readImageBlob($imagem);

        return [$lida->getImageWidth(), $lida->getImageHeight(), $lida->getImageFormat()];
    }

    public function test_a_foto_vai_para_a_fila_e_vira_receita_a_conferir(): void
    {
        $pedido = $this->pedir();
        Queue::assertPushedOn('importacao', LerPedido::class, fn (LerPedido $trabalho) => $trabalho->pedido === $pedido->id);

        $this->assertSame('pronto', $this->rodar($pedido)->situacao);

        $receita = Receita::sole();
        $this->assertSame([Receita::PRONTA, 'Pavê', null], [$receita->situacao, $receita->titulo, $receita->link_origem]);
        $this->assertSame(['3 gemas'], $receita->ingredientes->pluck('texto')->all());
        $this->assertTrue($receita->a_conferir);
        $this->assertNull($receita->duvidas);
        $this->assertNull($receita->foto); // a foto da página nunca vira capa
        $this->assertSame($pedido->id, $receita->pedido_id);
    }

    public function test_as_paginas_vao_na_ordem_num_envio_so(): void
    {
        $this->rodar($this->pedir(UploadedFile::fake()->image('a.jpg', 300, 400), UploadedFile::fake()->image('b.png', 500, 200)));

        $this->assertSame([[300, 400, 'JPEG'], [500, 200, 'JPEG']], array_map($this->medidas(...), $this->recebidas));
        $this->assertSame(1, $this->chamadasDaIa);
    }

    public function test_foto_com_duas_receitas_vira_duas(): void
    {
        $this->ia('ok', [$this->lida(), $this->lida(['titulo' => 'Farofa'])]);

        $pedido = $this->pedir();
        $this->rodar($pedido);
        $this->rodar($pedido);

        $this->assertSame(['Pavê', 'Farofa'], Receita::orderBy('id')->pluck('titulo')->all());
        $this->assertSame([$pedido->id], Receita::pluck('pedido_id')->unique()->all());
        $this->assertSame(2, Receita::where('a_conferir', true)->count());
    }

    public function test_o_titulo_deduzido_e_os_trechos_duvidosos_ficam_guardados(): void
    {
        $this->ia('ok', [$this->lida(['titulo_deduzido' => true, 'trechos_duvidosos' => ['? xícaras de leite']])]);
        $this->rodar($this->pedir());

        $this->assertSame(['titulo' => true, 'trechos' => ['? xícaras de leite']], Receita::sole()->duvidas);
    }

    public function test_foto_deitada_fica_em_pe_reduzida_e_sem_dados_escondidos(): void
    {
        $foto = new Imagick;
        $foto->newImage(3000, 1500, 'white');
        $foto->setImageFormat('jpeg');
        // Bloco EXIF pequeno, só com a orientação 6 (girar 90 graus).
        $exif = "Exif\0\0MM\0*\0\0\0\x08\0\x01\x01\x12\0\x03\0\0\0\x01\0\x06\0\0\0\0\0\0";
        $jpeg = $foto->getImageBlob();
        $jpeg = substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);

        $this->rodar($this->pedir(UploadedFile::fake()->createWithContent('deitada.jpg', $jpeg)));

        $this->assertSame([1000, 2000, 'JPEG'], $this->medidas($this->recebidas[0]));
        $this->assertStringNotContainsString('Exif', $this->recebidas[0]);
    }

    public function test_heic_vira_jpeg_e_a_original_sai_do_disco(): void
    {
        $pedido = $this->pedir(UploadedFile::fake()->createWithContent('foto.heic', file_get_contents(base_path('tests/arquivos/amostra.heic'))));
        $original = $pedido->paginas()->sole()->arquivo;

        $this->rodar($pedido);

        $arquivo = $pedido->paginas()->sole()->arquivo;
        $this->assertSame('JPEG', $this->medidas($this->recebidas[0])[2]);
        $this->assertSame([$arquivo], Storage::disk('local')->allFiles());
        $this->assertNotSame($original, $arquivo);
        $this->assertSame($this->recebidas[0], Storage::disk('local')->get($arquivo));
    }

    public function test_arquivo_que_nao_e_imagem_ou_que_sumiu_vira_rascunho_sem_chamar_a_ia(): void
    {
        $falsa = $this->rodar($this->pedir(UploadedFile::fake()->createWithContent('falsa.jpg', 'isto não é uma imagem')));
        $this->assertSame(['rascunho', 'Não consegui ler esta imagem. Tente outra.'], [$falsa->situacao, $falsa->motivo]);

        $sumiu = $this->pedir();
        Storage::disk('local')->delete($sumiu->paginas()->sole()->arquivo);
        $this->assertSame('A foto deste envio não está mais guardada. Mande de novo.', $this->rodar($sumiu)->motivo);
        $this->assertSame(0, $this->chamadasDaIa);
    }

    public function test_foto_que_nao_da_para_ler_vira_rascunho_com_o_motivo(): void
    {
        foreach (['ilegivel', 'manuscrita', 'sem_receita'] as $situacao) {
            $this->ia($situacao, explicacao: "Motivo: {$situacao}.");
            $pedido = $this->rodar($this->pedir());

            $receita = Receita::where('pedido_id', $pedido->id)->sole();
            // A manuscrita passa para a outra leitura, que aqui também falha (o resto está no LerCursivaTest).
            $motivo = $situacao === 'manuscrita' ? 'Não deu para ler a letra.' : "Motivo: {$situacao}.";
            $this->assertSame(['rascunho', $motivo], [$pedido->situacao, $pedido->motivo]);
            $this->assertSame([Receita::RASCUNHO, $motivo, 'Receita da foto'], [$receita->situacao, $receita->motivo_rascunho, $receita->titulo]);
            $this->assertFalse($receita->a_conferir); // não há o que conferir
        }
    }

    public function test_pagina_incompleta_vira_rascunho_com_o_que_foi_lido(): void
    {
        $this->ia('incompleta', [$this->lida(['passos' => []])], 'Falta o modo de preparo.');
        $this->assertSame('rascunho', $this->rodar($this->pedir())->situacao);

        $receita = Receita::sole();
        $this->assertSame([Receita::RASCUNHO, 'Falta o modo de preparo.', 'Pavê'], [$receita->situacao, $receita->motivo_rascunho, $receita->titulo]);
        $this->assertSame(['3 gemas'], $receita->ingredientes->pluck('texto')->all());
        $this->assertTrue($receita->a_conferir);
        $this->assertFalse($receita->podeSerLidaDeNovo());
    }

    public function test_ler_de_novo_usa_as_fotos_guardadas_e_o_mesmo_rascunho(): void
    {
        $this->ia('ilegivel', explicacao: 'Tremida.');
        $pedido = $this->pedir();
        $this->rodar($pedido);
        $rascunho = Receita::sole();
        $this->assertTrue($rascunho->podeSerLidaDeNovo());
        $primeira = $this->recebidas;

        $this->ia('ok', [$this->lida(), $this->lida(['titulo' => 'Farofa'])]);
        $this->actingAs($this->ana)->post(route('receitas.ler-de-novo', $rascunho))->assertRedirect();
        $this->rodar($pedido);

        $this->assertSame($primeira, $this->recebidas); // a página já preparada não é reduzida outra vez
        $this->assertSame([Receita::PRONTA, 'Pavê'], [$rascunho->refresh()->situacao, $rascunho->titulo]);
        $this->assertSame(['Pavê', 'Farofa'], Receita::orderBy('id')->pluck('titulo')->all());
    }

    public function test_falha_da_ia_vira_rascunho(): void
    {
        $this->ia('ok', antes: fn () => throw new FalhaDeLeitura('A leitura automática está ocupada. Tente de novo mais tarde.'));

        $this->assertSame('A leitura automática está ocupada. Tente de novo mais tarde.', $this->rodar($this->pedir())->motivo);
    }

    public function test_conta_excluida_no_meio_nao_deixa_foto_no_disco(): void
    {
        $this->ia('ok', [$this->lida()], antes: fn () => app(ExcluirConta::class)->executar($this->ana));
        $this->rodar($this->pedir());

        $this->assertSame([0, 0], [Receita::count(), PaginaDoPedido::count()]);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_a_lista_conta_a_foto_que_esta_sendo_lida_e_o_retomar_a_reenvia(): void
    {
        $pedido = $this->pedir();
        $this->actingAs($this->ana)->get(route('receitas.index'))->assertInertia(fn (Assert $pagina) => $pagina->where('lendo', 1));

        cache()->flush(); // solta a trava do primeiro envio
        Queue::fake();
        $this->artisan('bombocado:retomar-importacoes')->assertSuccessful();
        Queue::assertPushed(LerPedido::class, fn (LerPedido $trabalho) => $trabalho->pedido === $pedido->id);
    }
}
