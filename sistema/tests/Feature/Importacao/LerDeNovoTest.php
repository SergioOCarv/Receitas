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
use App\Models\Livro;
use App\Models\PedidoDeImportacao;
use App\Models\Receita;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** O rascunho mostra o motivo e pode ser lido de novo; a lista conta o que está sendo lido (passo 57). */
class LerDeNovoTest extends TestCase
{
    use RefreshDatabase;

    private const POST = 'https://www.instagram.com/reel/Abc/';

    private const MOTIVO = 'O Instagram pediu login para mostrar o post.';

    private User $ana;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->ana = $this->conta('Ana');
        $this->leitor();
        $this->app->instance(ExtratorDeReceita::class, new class implements ExtratorDeReceita
        {
            public function doTexto(string $texto): ReceitaExtraida
            {
                return ReceitaExtraida::daResposta([
                    'eh_receita' => true, 'titulo' => 'Bolo de coco', 'descricao' => 'Fofo.', 'porcoes' => '8 fatias', 'tempo' => '1 h',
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

    private function conta(string $nome): User
    {
        return app(CriarConta::class)->executar($nome, Str::lower($nome).'@example.com', 'senha-bem-segura-1');
    }

    /** @param  ?\Closure  $antes  roda durante a leitura */
    private function leitor(?string $falha = null, ?\Closure $antes = null): void
    {
        $this->app->instance(LeitorDoInstagram::class, new class($falha, $antes) extends LeitorDoInstagram
        {
            public function __construct(private ?string $falha, private ?\Closure $antes) {}

            public function ler(string $link): TextoLido
            {
                $this->antes && ($this->antes)();

                return $this->falha ? throw new FalhaDeLeitura($this->falha) : new TextoLido('Bolo', $link, null);
            }
        });
    }

    private function pedir(?Livro $livro = null, string $link = self::POST): PedidoDeImportacao
    {
        return app(RegistrarPedido::class)->executar($this->ana, $livro ?? $this->ana->livroPessoal, (string) Str::uuid(), $link, []);
    }

    private function rodar(PedidoDeImportacao $pedido): void
    {
        $this->app->call([new LerPedido($pedido->id), 'handle']);
    }

    /** Um rascunho deixado por uma leitura que falhou. */
    private function rascunho(?Livro $livro = null): Receita
    {
        $this->leitor(self::MOTIVO);
        $pedido = $this->pedir($livro);
        $this->rodar($pedido);
        $this->leitor();
        Queue::fake();

        return Receita::where('pedido_id', $pedido->id)->sole();
    }

    private function lerDeNovo(Receita $receita, ?User $quem = null)
    {
        return $this->actingAs($quem ?? $this->ana)->post(route('receitas.ler-de-novo', $receita));
    }

    private function assertLeitura(Receita $receita, ?string $motivo, bool $lendo, bool $pode, ?User $quem = null): void
    {
        $this->actingAs($quem ?? $this->ana)->get(route('receitas.show', $receita))->assertInertia(fn (Assert $pagina) => $pagina
            ->where('receita.motivo', $motivo)->where('receita.lendo', $lendo)->where('pode.lerDeNovo', $pode));
    }

    public function test_o_rascunho_mostra_o_motivo_e_a_receita_pronta_nao(): void
    {
        $receita = $this->rascunho();
        $this->assertLeitura($receita, self::MOTIVO, lendo: false, pode: true);

        $this->put(route('receitas.update', $receita), ['titulo' => 'Bolo', 'ingredientes' => '3 ovos', 'rascunho' => false])->assertRedirect();
        $this->assertLeitura($receita, null, lendo: false, pode: false);
    }

    public function test_ler_de_novo_preenche_o_mesmo_rascunho(): void
    {
        $receita = $this->rascunho();

        $this->lerDeNovo($receita)->assertRedirect(route('receitas.show', $receita));
        Queue::assertPushedOn('importacao', LerPedido::class);
        $this->assertLeitura($receita, self::MOTIVO, lendo: true, pode: false);

        $this->rodar($receita->pedido);
        $receita->refresh();
        $this->assertSame(1, Receita::count());
        $this->assertSame([Receita::PRONTA, null, 'Bolo de coco'], [$receita->situacao, $receita->motivo_rascunho, $receita->titulo]);
        $this->assertSame(['3 ovos'], $receita->ingredientes->pluck('texto')->all());
        $this->assertSame('pronto', $receita->pedido->situacao);
        $this->assertLeitura($receita, null, lendo: false, pode: false);
    }

    public function test_se_falhar_de_novo_o_motivo_e_atualizado(): void
    {
        $receita = $this->rascunho();
        $this->lerDeNovo($receita);
        $this->leitor('O post do Instagram foi apagado ou é privado.');
        $this->rodar($receita->pedido);

        $this->assertSame(1, Receita::count());
        $this->assertLeitura($receita, 'O post do Instagram foi apagado ou é privado.', lendo: false, pode: true);
    }

    public function test_dois_toques_fazem_uma_leitura(): void
    {
        $receita = $this->rascunho();
        $this->lerDeNovo($receita)->assertRedirect();
        $this->lerDeNovo($receita)->assertRedirect();
        Queue::assertPushed(LerPedido::class, 1);

        $this->rodar($receita->pedido);
        $this->rodar($receita->pedido);
        $this->assertSame(1, $receita->pedido->refresh()->tentativas);
    }

    public function test_cada_leitura_conta_no_limite_do_dia(): void
    {
        $receita = $this->rascunho();
        $this->leitor(self::MOTIVO);
        foreach (range(2, 31) as $vez) {
            $this->lerDeNovo($receita);
            $this->rodar($receita->pedido);
        }

        $this->assertSame('Você já usou as 30 leituras de hoje. Tente de novo amanhã.', $receita->refresh()->motivo_rascunho);
    }

    public function test_o_que_a_pessoa_ja_escreveu_nao_e_trocado(): void
    {
        $receita = $this->rascunho();
        $this->actingAs($this->ana)->put(route('receitas.update', $receita), [
            'titulo' => 'Bolo da tia', 'porcoes' => '2 bolos', 'link_origem' => self::POST, 'rascunho' => true,
        ])->assertRedirect();
        $this->lerDeNovo($receita);
        $this->rodar($receita->pedido);
        $receita->refresh();
        $this->assertSame(['Bolo da tia', '2 bolos', '1 h'], [$receita->titulo, $receita->porcoes, $receita->tempo]);
        $this->assertSame(['3 ovos'], $receita->ingredientes->pluck('texto')->all());
    }

    public function test_rascunho_com_ingredientes_ou_com_outro_link_nao_e_lido_de_novo(): void
    {
        foreach ([['ingredientes' => '1 coco', 'link_origem' => self::POST], ['link_origem' => 'https://site.com/outro']] as $campos) {
            $receita = $this->rascunho();
            $this->actingAs($this->ana)->put(route('receitas.update', $receita), ['titulo' => 'Bolo', 'rascunho' => true, ...$campos])->assertRedirect();

            $this->assertLeitura($receita, self::MOTIVO, lendo: false, pode: false);
            $this->lerDeNovo($receita)->assertRedirect();
            Queue::assertNothingPushed();
            $receita->forceDelete();
        }
    }

    public function test_quem_completa_durante_a_leitura_nao_perde_nada(): void
    {
        $receita = $this->rascunho();
        $this->lerDeNovo($receita);
        $this->leitor(antes: fn () => $this->put(route('receitas.update', $receita), ['titulo' => 'Meu bolo', 'ingredientes' => '1 coco', 'rascunho' => false]));
        $this->rodar($receita->pedido);

        $receita->refresh();
        $this->assertSame(['Meu bolo', ['1 coco']], [$receita->titulo, $receita->ingredientes->pluck('texto')->all()]);
        $this->assertSame(1, Receita::count());
    }

    public function test_rascunho_apagado_durante_a_leitura_continua_na_lixeira_sem_criar_outro(): void
    {
        $receita = $this->rascunho();
        $this->lerDeNovo($receita);
        $receita->delete();
        $this->rodar($receita->pedido);

        $this->assertSame(1, Receita::withTrashed()->count());
        $this->assertTrue($receita->refresh()->trashed());
        $this->assertSame('rascunho', $receita->pedido->refresh()->situacao);
    }

    public function test_o_rascunho_movido_e_preenchido_no_livro_em_que_esta(): void
    {
        $receita = $this->rascunho();
        $outro = Livro::factory()->compartilhado()->for($this->ana, 'dono')->create();
        $receita->forceFill(['livro_id' => $outro->id])->save();
        $this->lerDeNovo($receita);
        $this->rodar($receita->pedido);

        $this->assertSame([$outro->id, Receita::PRONTA], [(int) $receita->refresh()->livro_id, $receita->situacao]);
    }

    public function test_se_a_receita_ja_entrou_por_outro_envio_o_rascunho_avisa(): void
    {
        $receita = $this->rascunho();
        Receita::factory()->for($this->ana->livroPessoal)->create(['link_origem' => self::POST]);
        $this->lerDeNovo($receita);
        $this->rodar($receita->pedido);

        $this->assertSame([Receita::RASCUNHO, 'Esta receita já está no livro.'], [$receita->refresh()->situacao, $receita->motivo_rascunho]);
    }

    public function test_membro_ve_o_motivo_mas_nao_le_de_novo_e_estranho_recebe_404(): void
    {
        $bia = $this->conta('Bia');
        $livro = Livro::factory()->compartilhado()->for($this->ana, 'dono')->create();
        $livro->membros()->attach($bia);
        $receita = $this->rascunho($livro);

        $this->assertLeitura($receita, self::MOTIVO, lendo: false, pode: false, quem: $bia);
        $this->lerDeNovo($receita, $bia)->assertForbidden();
        $this->lerDeNovo($receita, $this->conta('Rui'))->assertNotFound();
        Queue::assertNothingPushed();
    }

    public function test_a_copia_de_um_rascunho_nao_fica_ligada_ao_pedido(): void
    {
        $receita = $this->rascunho();
        $this->actingAs($this->ana)->post(route('receitas.copiar', $receita), ['livro_id' => $this->ana->livroPessoal->id])->assertRedirect();

        $copia = Receita::whereKeyNot($receita->id)->sole();
        $this->assertNull($copia->pedido_id);
        $this->assertLeitura($copia, self::MOTIVO, lendo: false, pode: false);
    }

    public function test_a_lista_conta_o_que_a_pessoa_mandou_e_ainda_esta_sendo_lido(): void
    {
        $lendo = fn (int $quantas, ?User $quem = null) => $this->actingAs($quem ?? $this->ana)->get(route('receitas.index'))
            ->assertInertia(fn (Assert $pagina) => $pagina->where('lendo', $quantas));

        $lendo(0);
        $pedido = $this->pedir();
        $this->pedir(link: 'https://site.com.br/bolo');
        $lendo(2);
        $lendo(0, $this->conta('Bia'));

        $this->rodar($pedido);
        $lendo(1);
    }

    public function test_o_link_repetido_e_avisado_uma_vez(): void
    {
        $pedido = $this->pedir(link: 'https://www.instagram.com/share/xyz');
        Receita::factory()->for($this->ana->livroPessoal)->create(['link_origem' => 'https://www.instagram.com/share/xyz']);
        $this->rodar($pedido);
        $this->assertSame('repetido', $pedido->refresh()->situacao);

        $avisos = fn (array $esperados, ?User $quem = null) => $this->actingAs($quem ?? $this->ana)->get(route('receitas.index'))
            ->assertInertia(fn (Assert $pagina) => $pagina->where('avisos', $esperados));
        $avisos([], $this->conta('Bia'));
        $avisos(['Uma receita que você mandou já estava no livro.']);
        $avisos([]);
    }
}
