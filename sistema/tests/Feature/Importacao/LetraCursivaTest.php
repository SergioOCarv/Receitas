<?php

namespace Tests\Feature\Importacao;

use App\Acoes\CriarConta;
use App\Acoes\CriarReceitaDoPedido;
use App\Acoes\ExcluirConta;
use App\Acoes\PrepararPagina;
use App\Acoes\RegistrarPedido;
use App\Ia\LeituraDePaginas;
use App\Models\FotoOriginal;
use App\Models\Livro;
use App\Models\PaginaDoPedido;
use App\Models\PedidoDeImportacao;
use App\Models\Receita;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Receita manuscrita: a foto original fica (C-125). A Bia é membro do livro da Ana; o Caio, não. */
class LetraCursivaTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private User $bia;

    private User $caio;

    private Livro $familia;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        Storage::fake('local');
        Storage::fake('public');
        [$this->ana, $this->bia, $this->caio] = array_map(
            fn (string $nome) => app(CriarConta::class)->executar($nome, "{$nome}@example.com", 'senha-bem-segura-1'), ['ana', 'bia', 'caio'],
        );
        $this->familia = Livro::factory()->compartilhado()->for($this->ana, 'dono')->create();
        $this->familia->membros()->attach($this->bia);
    }

    /** O rascunho que a leitura de um envio da Ana com duas fotos deixou. */
    private function ler(string $situacao = 'manuscrita'): Receita
    {
        $pedido = app(RegistrarPedido::class)->executar($this->ana, $this->familia, (string) Str::uuid(), null, [
            UploadedFile::fake()->image('a.jpg', 300, 400), UploadedFile::fake()->image('b.jpg', 200, 300),
        ]);
        $pedido->forceFill(['situacao' => PedidoDeImportacao::LENDO])->save();
        $pedido->paginas->each(fn (PaginaDoPedido $pagina) => app(PrepararPagina::class)->executar($pagina));
        $this->terminar($pedido, $situacao);

        return Receita::where('pedido_id', $pedido->id)->sole();
    }

    private function terminar(PedidoDeImportacao $pedido, string $situacao): void
    {
        app(CriarReceitaDoPedido::class)->dasFotos($pedido, LeituraDePaginas::daResposta(['situacao' => $situacao, 'explicacao' => 'Motivo.', 'receitas' => []]));
    }

    private function salvar(Receita $receita, array $mudancas = []): TestResponse
    {
        return $this->actingAs($this->ana)->put(route('receitas.update', $receita), ['titulo' => 'Bolo da Lúcia', 'rascunho' => false, ...$mudancas]);
    }

    /** A manuscrita já salva como receita. */
    private function pronta(): Receita
    {
        $receita = $this->ler();
        $this->salvar($receita)->assertSessionHasNoErrors()->assertRedirect();

        return $receita->refresh();
    }

    private function assertArquivos(int $quantos): void
    {
        $this->assertCount($quantos, Storage::disk('local')->allFiles());
    }

    private function assertTela(User $quem, Receita $receita, int $originais, bool $marca = true): void
    {
        $this->actingAs($quem)->get(route('receitas.show', $receita))
            ->assertInertia(fn (Assert $pagina) => $pagina->has('originais', $originais)->where('receita.letraCursiva', $marca));
    }

    private function assertFormulario(Receita $receita, ?bool $marca): void
    {
        $this->actingAs($this->ana)->get(route('receitas.edit', $receita))
            ->assertInertia(fn (Assert $pagina) => $pagina->where('receita.letraCursiva', $marca));
    }

    public function test_a_leitura_marca_so_a_manuscrita(): void
    {
        $this->assertTrue($this->ler()->letra_cursiva);
        $this->assertFalse($this->ler('ilegivel')->letra_cursiva);
    }

    public function test_so_com_o_titulo_vira_receita_e_a_foto_fica_para_todos_do_livro(): void
    {
        $receita = $this->ler();
        $this->assertTela($this->bia, $receita, 0);
        $original = Storage::disk('local')->get($receita->pedido->paginas[0]->arquivo);

        $this->salvar($receita)->assertSessionHasNoErrors();
        $receita->refresh();

        $this->assertSame(Receita::PRONTA, $receita->situacao);
        $this->assertSame(0, PaginaDoPedido::count());
        $this->assertArquivos(2);
        $this->assertTela($this->ana, $receita, 2);
        $this->assertTela($this->bia, $receita, 2);

        $endereco = route('receitas.original', [$receita, $receita->fotosOriginais[0]]);
        $resposta = $this->actingAs($this->bia)->get($endereco)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->assertStringContainsString('no-store', $resposta->headers->get('Cache-Control'));
        $this->assertSame($original, $resposta->streamedContent());
        $this->actingAs($this->caio)->get($endereco)->assertNotFound();
        $this->assertSame([], Storage::disk('public')->allFiles());
        auth()->logout();
        $this->get($endereco)->assertRedirect(route('login'));
    }

    public function test_foto_de_outra_receita_nao_abre(): void
    {
        [$uma, $outra] = [$this->pronta(), $this->pronta()];
        $this->actingAs($this->ana)->get(route('receitas.original', [$uma, $outra->fotosOriginais[0]]))->assertNotFound();
    }

    public function test_salvar_de_novo_nao_repete_a_foto(): void
    {
        $receita = $this->pronta();
        $this->salvar($receita, ['letra_cursiva' => true])->assertSessionHasNoErrors();
        $this->assertSame(2, FotoOriginal::count());
        $this->assertArquivos(2);
    }

    public function test_de_volta_a_rascunho_so_quem_edita_ve_a_foto(): void
    {
        $receita = $this->pronta();
        $this->salvar($receita, ['rascunho' => true]);

        $this->assertTela($this->ana, $receita, 2);
        $this->assertTela($this->bia, $receita, 0);
        $this->get(route('receitas.original', [$receita, $receita->fotosOriginais[0]]))->assertForbidden();

        $this->post(route('receitas.copiar', $receita), ['livro_id' => $this->bia->livroPessoal->id])->assertRedirect();
        $this->assertSame(2, FotoOriginal::count());
    }

    public function test_a_ilegivel_pode_ser_marcada_a_mao(): void
    {
        $receita = $this->ler('ilegivel');
        $this->assertFormulario($receita, false);
        $this->salvar($receita, ['letra_cursiva' => true])->assertSessionHasNoErrors();
        $this->assertTela($this->bia, $receita, 2);
    }

    public function test_sem_foto_da_pagina_nao_ha_o_que_marcar(): void
    {
        $receita = Receita::factory()->for($this->familia)->create(['autor_id' => $this->ana->id]);
        $this->assertFormulario($receita, null);
        $this->salvar($receita, ['letra_cursiva' => true])->assertSessionHasNoErrors();
        $this->assertFalse($receita->refresh()->letra_cursiva);
    }

    public function test_desmarcar_apaga_a_foto(): void
    {
        $receita = $this->pronta();
        $this->assertFormulario($receita, true);
        $this->salvar($receita, ['letra_cursiva' => false])->assertSessionHasNoErrors();

        $this->assertFalse($receita->refresh()->letra_cursiva);
        $this->assertSame(0, FotoOriginal::count());
        $this->assertArquivos(0);
    }

    public function test_ler_de_novo_nao_tira_a_marca_feita_a_mao(): void
    {
        $receita = $this->ler('ilegivel');
        $this->salvar($receita, ['rascunho' => true, 'letra_cursiva' => true]);
        $pedido = $receita->pedido->refresh();
        $pedido->forceFill(['situacao' => PedidoDeImportacao::LENDO])->save();
        $this->terminar($pedido, 'ilegivel');

        $this->assertTrue($receita->refresh()->letra_cursiva);
    }

    public function test_arquivo_que_sumiu_nao_impede_de_salvar(): void
    {
        $receita = $this->ler();
        Storage::disk('local')->delete($receita->pedido->paginas[0]->arquivo);

        $this->salvar($receita)->assertSessionHasNoErrors();
        $this->assertSame(Receita::PRONTA, $receita->refresh()->situacao);
        $this->assertSame(1, $receita->fotosOriginais()->count());
    }

    public function test_a_copia_tem_as_proprias_fotos(): void
    {
        $receita = $this->pronta();
        $this->actingAs($this->bia)->post(route('receitas.copiar', $receita), ['livro_id' => $this->bia->livroPessoal->id])->assertRedirect();
        $copia = Receita::whereKeyNot($receita->id)->sole();
        $this->assertTela($this->bia, $copia, 2);
        $this->assertArquivos(4);

        $receita->delete();
        $this->assertArquivos(4); // na lixeira ainda pode voltar
        $receita->prune();
        $this->assertArquivos(2);
        $this->actingAs($this->bia)->get(route('receitas.original', [$copia, $copia->fotosOriginais[1]]))->assertOk();
    }

    public function test_excluir_a_conta_mantem_a_foto_so_no_livro_dos_outros(): void
    {
        $fica = $this->pronta();
        $vai = $this->pronta();
        $vai->forceFill(['livro_id' => $this->ana->livroPessoal->id])->save();
        app(ExcluirConta::class)->executar($this->ana);

        $this->assertArquivos(2);
        $this->assertTela($this->bia, $fica, 2);
    }
}
