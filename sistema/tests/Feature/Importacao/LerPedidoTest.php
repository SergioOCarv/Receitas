<?php

namespace Tests\Feature\Importacao;

use App\Acoes\CriarConta;
use App\Acoes\ExcluirConta;
use App\Acoes\RegistrarPedido;
use App\Ia\ExtratorDeReceita;
use App\Ia\LeituraDePaginas;
use App\Ia\ReceitaExtraida;
use App\Jobs\LerPedido;
use App\Leitura\BuscadorSeguro;
use App\Leitura\FalhaDeLeitura;
use App\Leitura\LeitorDoYoutube;
use App\Leitura\RespostaHttp;
use App\Leitura\TextoLido;
use App\Models\Livro;
use App\Models\PedidoDeImportacao;
use App\Models\Receita;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** O pedido do Compartilhar vira receita ou rascunho pela fila (passo 56). */
class LerPedidoTest extends TestCase
{
    use RefreshDatabase;

    private const CURTO = 'https://www.instagram.com/share/xyz';

    private const POST = 'https://www.instagram.com/reel/Abc/';

    private User $ana;

    private int $chamadasDaIa = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        Queue::fake();
        Http::preventStrayRequests();
        $this->ana = app(CriarConta::class)->executar('Ana', 'ana@example.com', 'senha-bem-segura-1');
        $this->instagram(['legenda' => 'ana no May 1: "Bolo de coco"', 'endereco' => self::POST, 'foto' => 'https://scontent.cdninstagram.com/foto.jpg']);
        $this->ia();
        $this->foto($this->jpeg());
    }

    private function instagram(array $resposta): void
    {
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake(['http://leitor:8080/*' => Http::response($resposta)]);
    }

    /** @param  ?\Closure  $antes  roda durante a chamada da IA */
    private function ia(?FalhaDeLeitura $falha = null, ?\Closure $antes = null, bool $incompleto = false): void
    {
        $responder = function () use ($falha, $antes, $incompleto): ReceitaExtraida {
            $this->chamadasDaIa++;
            $antes && $antes();

            return $falha ? throw $falha : ReceitaExtraida::daResposta([
                'eh_receita' => true, 'titulo' => 'Bolo de coco', 'descricao' => 'Fofo.', 'porcoes' => '8 fatias', 'tempo' => '',
                'ingredientes' => ['3 ovos', '1 coco'], 'passos' => ['Bata.', 'Asse.'], 'tipos' => ['doce', 'assado'], 'idioma_original' => 'en', 'preparo_incompleto' => $incompleto,
            ]);
        };

        $this->app->instance(ExtratorDeReceita::class, new class($responder) implements ExtratorDeReceita
        {
            public function __construct(private \Closure $responder) {}

            public function doTexto(string $texto): ReceitaExtraida
            {
                return ($this->responder)();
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

    private function foto(string|FalhaDeLeitura $foto): void
    {
        $this->app->instance(BuscadorSeguro::class, new class($foto) extends BuscadorSeguro
        {
            public function __construct(private string|FalhaDeLeitura $foto) {}

            public function imagem(string $link): RespostaHttp
            {
                return $this->foto instanceof FalhaDeLeitura ? throw $this->foto : new RespostaHttp(200, 'image/jpeg', null, $this->foto, $link);
            }
        });
    }

    private function jpeg(): string
    {
        return UploadedFile::fake()->image('foto.jpg', 360, 640)->getContent();
    }

    private function pedir(string $link = self::CURTO, ?Livro $livro = null): PedidoDeImportacao
    {
        return app(RegistrarPedido::class)->executar($this->ana, $livro ?? $this->ana->livroPessoal, (string) Str::uuid(), $link, []);
    }

    /**
     * Um vídeo com a descrição e a fala dadas (nula = sem legenda). A IA de mentira acha os ingredientes
     * onde houver "ovos", o preparo onde houver "asse" e o acha incompleto sem "bata".
     */
    private function lerVideo(string $descricao, ?string $fala): PedidoDeImportacao
    {
        $this->instagram($fala === null ? ['erro' => 'sem_legenda'] : ['fala' => $fala]);
        $this->app->instance(LeitorDoYoutube::class, new class($descricao) extends LeitorDoYoutube
        {
            public function __construct(private string $descricao) {}

            public function ler(string $link): TextoLido
            {
                return new TextoLido($this->descricao, $link, null);
            }
        });
        $this->app->instance(ExtratorDeReceita::class, new class(fn () => $this->chamadasDaIa++) implements ExtratorDeReceita
        {
            public function __construct(private \Closure $contar) {}

            public function doTexto(string $texto): ReceitaExtraida
            {
                ($this->contar)();

                return ReceitaExtraida::daResposta([
                    'eh_receita' => str_contains($texto, 'ovos'), 'titulo' => 'Bolo', 'descricao' => '', 'porcoes' => '', 'tempo' => '',
                    'ingredientes' => str_contains($texto, 'ovos') ? ['3 ovos'] : [], 'passos' => str_contains($texto, 'asse') ? ['Asse.'] : [],
                    'tipos' => ['doce'], 'idioma_original' => 'pt', 'preparo_incompleto' => ! str_contains($texto, 'bata'),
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

        return $this->ler($this->pedir('https://youtu.be/abcdefghijk'));
    }

    public function test_video_com_a_receita_na_descricao_nao_pede_a_fala(): void
    {
        $this->assertSame('pronto', $this->lerVideo('3 ovos, bata, asse', 'nada')->situacao);
        Http::assertNothingSent();
        $this->assertSame(1, $this->chamadasDaIa);
    }

    public function test_video_sem_preparo_ou_sem_receita_na_descricao_usa_a_fala(): void
    {
        $pedido = $this->lerVideo('3 ovos', 'agora asse');

        $this->assertSame('pronto', $pedido->situacao);
        $this->assertSame("3 ovos\nTranscrição da fala:\nagora asse", $pedido->texto_lido);
        $this->assertSame(['Asse.'], Receita::sole()->passos->pluck('texto')->all());
        $this->assertSame(2, $this->chamadasDaIa);

        Receita::sole()->forceDelete();
        $this->assertSame('pronto', $this->lerVideo('Olá, pessoal!', '3 ovos, asse')->situacao);
    }

    public function test_video_com_so_parte_do_preparo_na_descricao_usa_a_fala(): void
    {
        $this->assertSame("3 ovos, asse\nTranscrição da fala:\nbata antes", $this->lerVideo('3 ovos, asse', 'bata antes')->texto_lido);
        $this->assertSame(2, $this->chamadasDaIa);
        $this->assertFalse(Receita::sole()->preparo_incompleto);

        Receita::sole()->forceDelete();
        $this->assertSame('pronto', $this->lerVideo('3 ovos, asse', null)->situacao); // sem legenda, fica o que havia
        $this->assertSame(['Asse.'], Receita::sole()->passos->pluck('texto')->all());
        $this->assertTrue(Receita::sole()->preparo_incompleto);
    }

    public function test_post_com_so_parte_do_preparo_vira_receita_marcada(): void
    {
        $this->ia(incompleto: true);

        $this->assertSame('pronto', $this->ler($this->pedir())->situacao);
        $this->assertTrue(Receita::sole()->preparo_incompleto);
    }

    public function test_video_sem_fala_fica_com_os_ingredientes_da_descricao(): void
    {
        $this->assertSame('pronto', $this->lerVideo('3 ovos', null)->situacao);
        $this->assertSame(['3 ovos'], Receita::sole()->ingredientes->pluck('texto')->all());
    }

    public function test_video_sem_receita_nenhuma_vira_rascunho(): void
    {
        $this->assertSame('A descrição do vídeo não tem a receita, e ele não tem legenda para o app ler.', $this->lerVideo('Olá!', null)->motivo);

        Receita::sole()->forceDelete();
        $this->assertSame('O app não achou uma receita nesse link.', $this->lerVideo('Olá!', 'conversa')->motivo);
    }

    /** Direto, porque o Queue::fake segura também o dispatch_sync. */
    private function rodar(PedidoDeImportacao $pedido): void
    {
        $this->app->call([new LerPedido($pedido->id), 'handle']);
    }

    private function ler(PedidoDeImportacao $pedido): PedidoDeImportacao
    {
        $this->rodar($pedido);

        return $pedido->refresh();
    }

    public function test_o_link_vira_receita(): void
    {
        $pedido = $this->ler($this->pedir());

        $receita = Receita::sole();
        $this->assertSame('pronto', $pedido->situacao);
        $this->assertSame('ana no May 1: "Bolo de coco"', $pedido->texto_lido);
        $this->assertSame(Receita::PRONTA, $receita->situacao);
        $this->assertSame('Bolo de coco', $receita->titulo);
        $this->assertSame(self::POST, $receita->link_origem);
        $this->assertSame('en', $receita->idioma_original);
        $this->assertSame(['3 ovos', '1 coco'], $receita->ingredientes->pluck('texto')->all());
        $this->assertSame(['Bata.', 'Asse.'], $receita->passos->pluck('texto')->all());
        $this->assertSame(['doce', 'assado'], $receita->tipos->pluck('slug')->all());
        $this->assertTrue($receita->livro->is($this->ana->livroPessoal));
        $this->assertTrue($receita->autor->is($this->ana));
        $this->assertSame($pedido->id, $receita->pedido_id);
        $this->assertFalse($receita->a_conferir);
        Storage::disk('public')->assertExists([$receita->foto, $receita->foto_miniatura]);
    }

    public function test_o_link_de_um_site_vira_receita_com_o_endereco_final(): void
    {
        $foto = $this->jpeg();
        $this->app->instance(BuscadorSeguro::class, new class($foto) extends BuscadorSeguro
        {
            public function __construct(private string $foto) {}

            public function pagina(string $link): RespostaHttp
            {
                return new RespostaHttp(200, 'text/html', null, '<meta property="og:image" content="/bolo.jpg"><p>Bolo de coco</p>', 'https://site.com.br/bolo');
            }

            public function imagem(string $link): RespostaHttp
            {
                return new RespostaHttp(200, 'image/jpeg', null, $link === 'https://site.com.br/bolo.jpg' ? $this->foto : '', $link);
            }
        });

        $this->assertSame('pronto', $this->ler($this->pedir('https://curto.com/x'))->situacao);
        $this->assertSame('https://site.com.br/bolo', Receita::sole()->link_origem);
        $this->assertNotNull(Receita::sole()->foto);
    }

    public function test_o_trabalho_rodado_duas_vezes_nao_duplica(): void
    {
        $pedido = $this->pedir();
        $this->ler($pedido);
        $this->ler($pedido);

        $this->assertSame(1, Receita::count());
        $this->assertSame(1, $this->chamadasDaIa);
    }

    public function test_link_curto_de_um_post_que_ja_esta_no_livro_da_repetido(): void
    {
        Receita::factory()->for($this->ana->livroPessoal)->create(['link_origem' => self::POST]);

        $this->assertSame('repetido', $this->ler($this->pedir())->situacao);
        $this->assertSame(1, Receita::count());
        $this->assertSame(0, $this->chamadasDaIa);
    }

    public function test_dois_links_curtos_do_mesmo_post_dao_uma_receita(): void
    {
        [$um, $outro] = [$this->pedir(), $this->pedir('https://www.instagram.com/share/outro')];

        $this->assertSame('pronto', $this->ler($um)->situacao);
        $this->assertSame('repetido', $this->ler($outro)->situacao);
        $this->assertSame(1, Receita::count());
    }

    public function test_falha_do_leitor_vira_rascunho_com_o_motivo_e_o_link(): void
    {
        $this->instagram(['erro' => 'login']);

        $pedido = $this->ler($this->pedir());

        $receita = Receita::sole();
        $motivo = 'O Instagram pediu login para mostrar o post.';
        $this->assertSame(['rascunho', $motivo], [$pedido->situacao, $pedido->motivo]);
        $this->assertSame([Receita::RASCUNHO, $motivo], [$receita->situacao, $receita->motivo_rascunho]);
        $this->assertSame('Receita do Instagram', $receita->titulo);
        $this->assertSame(self::CURTO, $receita->link_origem);
        $this->assertSame(0, $this->chamadasDaIa);
    }

    public function test_falha_da_ia_vira_rascunho_com_a_foto_e_o_endereco_final(): void
    {
        $this->ia(new FalhaDeLeitura('O app não achou uma receita nesse link.'));

        $this->ler($this->pedir());

        $receita = Receita::sole();
        $this->assertSame('O app não achou uma receita nesse link.', $receita->motivo_rascunho);
        $this->assertSame(self::POST, $receita->link_origem);
        $this->assertNotNull($receita->foto);
    }

    public function test_capa_que_falha_nao_derruba_a_receita(): void
    {
        foreach ([new FalhaDeLeitura('O site não respondeu.'), 'isto não é uma imagem'] as $n => $foto) {
            $this->foto($foto);
            $this->instagram(['legenda' => 'Bolo', 'endereco' => "https://www.instagram.com/reel/R{$n}/", 'foto' => 'https://scontent.cdninstagram.com/foto.jpg']);

            $this->assertSame('pronto', $this->ler($this->pedir("https://www.instagram.com/share/s{$n}"))->situacao);
        }

        $this->assertSame([null, null], Receita::pluck('foto')->all());
    }

    public function test_quem_saiu_do_livro_ou_teve_o_livro_apagado_recebe_no_pessoal(): void
    {
        $dono = app(CriarConta::class)->executar('Rui', 'rui@example.com', 'senha-bem-segura-1');
        $livro = Livro::factory()->compartilhado()->for($dono, 'dono')->create();
        $livro->membros()->attach($this->ana);
        $pedido = $this->pedir(livro: $livro);
        $livro->membros()->detach($this->ana);

        $this->ler($pedido);
        $this->assertTrue(Receita::sole()->livro->is($this->ana->livroPessoal));

        Receita::sole()->forceDelete();
        $pedido = $this->pedir(livro: $livro);
        $livro->delete();
        $this->ler($pedido);
        $this->assertTrue(Receita::sole()->livro->is($this->ana->livroPessoal));
    }

    public function test_quem_sai_do_livro_durante_a_leitura_recebe_no_pessoal(): void
    {
        $livro = Livro::factory()->compartilhado()->create();
        $livro->membros()->attach($this->ana);
        $this->ia(antes: fn () => $livro->membros()->detach($this->ana));

        $this->ler($this->pedir(livro: $livro));

        $this->assertTrue(Receita::sole()->livro->is($this->ana->livroPessoal));
    }

    public function test_a_31a_leitura_do_dia_nao_chama_a_ia(): void
    {
        foreach (range(1, 31) as $n) {
            $this->instagram(['legenda' => 'Bolo', 'endereco' => "https://www.instagram.com/reel/R{$n}/", 'foto' => null]);
            $this->ler($this->pedir("https://www.instagram.com/share/s{$n}"));
        }

        $this->assertSame(30, $this->chamadasDaIa);
        $this->assertSame('Você já usou as 30 leituras de hoje. Tente de novo amanhã.', Receita::latest('id')->first()->motivo_rascunho);

        $this->travel(1)->days();
        $this->ler($this->pedir('https://www.instagram.com/share/amanha'));
        $this->assertSame(31, $this->chamadasDaIa);
    }

    public function test_conta_bloqueada_espera_e_a_excluida_nao_quebra_a_fila(): void
    {
        $pedido = $this->pedir();
        $this->ana->forceFill(['bloqueado_em' => now()])->save();
        $this->assertSame('recebido', $this->ler($pedido)->situacao);

        $this->ana->forceFill(['bloqueado_em' => null])->save();
        $this->ia(antes: fn () => app(ExcluirConta::class)->executar($this->ana));
        $this->rodar($pedido);
        $this->rodar($pedido);

        $this->assertSame(1, $this->chamadasDaIa);
        $this->assertSame(0, Receita::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_todo_link_vai_para_a_fila(): void
    {
        $pedido = $this->pedir();
        $site = $this->pedir('https://site.com.br/bolo');
        $video = $this->pedir('https://youtu.be/abcdefghijk');

        Queue::assertPushedOn('importacao', LerPedido::class, fn (LerPedido $trabalho) => $trabalho->pedido === $pedido->id);
        Queue::assertPushedOn('importacao', LerPedido::class, fn (LerPedido $trabalho) => $trabalho->pedido === $site->id);
        Queue::assertPushedOn('importacao', LerPedido::class, fn (LerPedido $trabalho) => $trabalho->pedido === $video->id);
        Queue::assertPushed(LerPedido::class, 3);
    }

    public function test_retomar_reenvia_os_guardados_e_desiste_do_que_trava_tres_vezes(): void
    {
        $guardado = $this->pedir();
        $lendo = $this->pedir('https://www.instagram.com/share/lendo');
        $preso = $this->pedir('https://www.instagram.com/share/preso');
        $perdido = $this->pedir('https://www.instagram.com/share/perdido');
        $agora = PedidoDeImportacao::whereKey($lendo->id);
        $agora->update(['situacao' => 'lendo', 'tentativas' => 1]);
        PedidoDeImportacao::whereKey($preso->id)->toBase()->update(['situacao' => 'lendo', 'tentativas' => 1, 'updated_at' => now()->subMinutes(11)]);
        PedidoDeImportacao::whereKey($perdido->id)->toBase()->update(['situacao' => 'lendo', 'tentativas' => 3, 'updated_at' => now()->subMinutes(11)]);
        cache()->flush(); // solta as travas dos envios de cima
        Queue::fake();

        $this->artisan('bombocado:retomar-importacoes')->assertSuccessful();

        Queue::assertPushed(LerPedido::class, 2);
        Queue::assertPushed(LerPedido::class, fn (LerPedido $trabalho) => $trabalho->pedido === $guardado->id);
        Queue::assertPushed(LerPedido::class, fn (LerPedido $trabalho) => $trabalho->pedido === $preso->id);
        $this->assertSame('lendo', $lendo->refresh()->situacao);
        $this->assertSame('rascunho', $perdido->refresh()->situacao);
        $this->assertSame('O app tentou ler 3 vezes e não conseguiu.', Receita::sole()->motivo_rascunho);
    }

    public function test_retomar_nao_repete_quem_ja_esta_na_fila(): void
    {
        $this->pedir();
        $this->artisan('bombocado:retomar-importacoes');
        $this->artisan('bombocado:retomar-importacoes');

        Queue::assertPushed(LerPedido::class, 1);
    }

    public function test_cada_leitura_conta_uma_tentativa(): void
    {
        $this->assertSame(1, $this->ler($this->pedir())->tentativas);
    }
}
