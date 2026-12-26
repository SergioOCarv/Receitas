<?php

namespace Tests\Feature\Importacao;

use App\Acoes\CriarConta;
use App\Acoes\CriarReceitaDoPedido;
use App\Acoes\ExcluirConta;
use App\Acoes\PrepararPagina;
use App\Acoes\RegistrarPedido;
use App\Ia\LeituraDePaginas;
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
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** O aviso "Lida de uma foto", a página e o "Conferi" (passo 56b). A Bia é membro do livro da Ana; o Caio, não. */
class ConferirReceitaTest extends TestCase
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

    /** @return list<Receita> o que a leitura de um envio da Ana com duas fotos deixou */
    private function ler(string $situacao = 'ok', int $receitas = 1, array $mudancas = []): array
    {
        $pedido = app(RegistrarPedido::class)->executar($this->ana, $this->familia, (string) Str::uuid(), null, [
            UploadedFile::fake()->image('a.jpg', 300, 400), UploadedFile::fake()->image('b.jpg', 200, 300),
        ]);
        $pedido->forceFill(['situacao' => PedidoDeImportacao::LENDO])->save();
        $pedido->paginas->each(fn (PaginaDoPedido $pagina) => app(PrepararPagina::class)->executar($pagina));
        app(CriarReceitaDoPedido::class)->dasFotos($pedido, LeituraDePaginas::daResposta([
            'situacao' => $situacao, 'explicacao' => 'Motivo.',
            'receitas' => array_fill(0, $receitas, [
                'titulo' => 'Pavê', 'titulo_deduzido' => true, 'descricao' => '', 'porcoes' => '', 'tempo' => '', 'ingredientes' => ['3 gemas'],
                'passos' => ['Gele.'], 'tipos' => ['doce'], 'idioma_original' => 'pt', 'trechos_duvidosos' => ['3 gemas'], ...$mudancas,
            ]),
        ]));

        return Receita::where('pedido_id', $pedido->id)->orderBy('id')->get()->all();
    }

    private function endereco(Receita $receita, int $qual = 0): string
    {
        return route('receitas.pagina', [$receita, $receita->pedido->paginas[$qual]]);
    }

    private function assertFotos(int $quantas): void
    {
        $this->assertSame([$quantas, $quantas], [count(Storage::disk('local')->allFiles()), PaginaDoPedido::count()]);
    }

    private function assertTela(User $quem, Receita $receita, ?array $conferir, int $paginas): void
    {
        $this->actingAs($quem)->get(route('receitas.show', $receita))
            ->assertInertia(fn (Assert $pagina) => $pagina->where('receita.conferir', $conferir)->has('paginas', $paginas));
    }

    public function test_todos_veem_o_aviso_mas_so_quem_edita_recebe_as_paginas(): void
    {
        [$receita] = $this->ler();
        $duvidas = ['titulo' => true, 'trechos' => ['3 gemas']];

        $this->assertTela($this->ana, $receita, $duvidas, 2);
        $this->assertTela($this->bia, $receita, $duvidas, 0);

        [$semDuvida] = $this->ler(mudancas: ['titulo_deduzido' => false, 'trechos_duvidosos' => []]);
        $this->assertTela($this->ana, $semDuvida, ['titulo' => false, 'trechos' => []], 2);
        $this->assertTela($this->ana, Receita::factory()->for($this->familia)->create(['autor_id' => $this->ana->id]), null, 0);
    }

    public function test_a_pagina_so_abre_para_quem_edita_e_nao_tem_endereco_publico(): void
    {
        [$receita] = $this->ler();
        $endereco = $this->endereco($receita, 1);

        $this->get($endereco)->assertRedirect(route('login'));
        $resposta = $this->actingAs($this->ana)->get($endereco)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->assertStringContainsString('no-store', $resposta->headers->get('Cache-Control'));
        $this->assertSame(Storage::disk('local')->get($receita->pedido->paginas[1]->arquivo), $resposta->streamedContent());
        $this->actingAs($this->bia)->get($endereco)->assertForbidden();
        $this->actingAs($this->caio)->get($endereco)->assertNotFound();
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_pagina_de_outro_envio_ou_ainda_nao_preparada_nao_abre(): void
    {
        [$receita] = $this->ler();
        [$outra] = $this->ler();
        $minha = Receita::factory()->for($this->familia)->create(['autor_id' => $this->ana->id]);
        $this->actingAs($this->ana)->get(route('receitas.pagina', [$receita, $outra->pedido->paginas[0]]))->assertNotFound();
        $this->get(route('receitas.pagina', [$minha, $outra->pedido->paginas[0]]))->assertNotFound();

        // A original pode ser HEIC e ainda leva o lugar em que foi tirada.
        PaginaDoPedido::whereKey($receita->pedido->paginas[0]->id)->update(['arquivo' => 'paginas/1/original.heic']);
        $this->get($this->endereco($receita))->assertNotFound();
        $this->assertTela($this->ana, $receita, ['titulo' => true, 'trechos' => ['3 gemas']], 1);
    }

    public function test_conferi_tira_o_aviso_e_apaga_as_fotos(): void
    {
        [$receita] = $this->ler();
        $this->actingAs($this->bia)->post(route('receitas.conferir', $receita))->assertForbidden();
        $this->actingAs($this->caio)->post(route('receitas.conferir', $receita))->assertNotFound();
        $this->assertFotos(2);

        $this->actingAs($this->ana)->post(route('receitas.conferir', $receita))->assertRedirect(route('receitas.show', $receita));

        $this->assertFalse($receita->refresh()->a_conferir);
        $this->assertNull($receita->duvidas);
        $this->assertFotos(0);
        $this->assertTela($this->ana, $receita, null, 0);
        $this->post(route('receitas.conferir', $receita))->assertRedirect(); // toque duplo
    }

    public function test_com_duas_receitas_as_fotos_saem_so_depois_da_segunda(): void
    {
        [$uma, $outra] = $this->ler(receitas: 2);
        $this->actingAs($this->ana)->post(route('receitas.conferir', $uma));
        $this->assertFotos(2);
        $this->assertTela($this->ana, $uma->refresh(), null, 0);

        $outra->delete(); // na lixeira ainda pode voltar
        $this->assertFotos(2);
        $outra->prune();
        $this->assertFotos(0);
    }

    public function test_editar_nao_tira_o_aviso(): void
    {
        [$receita] = $this->ler();
        $this->actingAs($this->ana)->put(route('receitas.update', $receita), ['titulo' => 'Pavê da vó', 'ingredientes' => '4 gemas', 'rascunho' => false])->assertRedirect();

        $this->assertTrue($receita->refresh()->a_conferir);
        $this->assertFotos(2);
    }

    public function test_rascunho_mostra_a_pagina_e_so_pede_conferencia_quando_vira_receita(): void
    {
        [$receita] = $this->ler('incompleta', mudancas: ['passos' => []]);
        $this->assertTela($this->ana, $receita, null, 2);

        $this->actingAs($this->ana)->put(route('receitas.update', $receita), ['titulo' => 'Pavê', 'ingredientes' => '3 gemas', 'passos' => 'Gele.', 'rascunho' => false]);
        $this->assertTela($this->ana, $receita->refresh(), ['titulo' => true, 'trechos' => ['3 gemas']], 2);
    }

    public function test_foto_ilegivel_fica_ate_a_pessoa_completar_o_rascunho(): void
    {
        [$receita] = $this->ler('ilegivel');
        $salvar = fn (bool $rascunho) => $this->actingAs($this->ana)
            ->put(route('receitas.update', $receita), ['titulo' => 'Pavê', 'ingredientes' => '3 gemas', 'rascunho' => $rascunho])->assertRedirect();

        $salvar(rascunho: true);
        $this->assertTela($this->ana, $receita->refresh(), null, 2);
        $salvar(rascunho: false); // escrita pela pessoa: não há o que conferir
        $this->assertTela($this->ana, $receita->refresh(), null, 0);
        $this->assertFotos(0);
    }

    public function test_sem_a_foto_nao_da_para_ler_de_novo(): void
    {
        [$receita] = $this->ler('ilegivel');
        $this->assertTrue($receita->podeSerLidaDeNovo());

        $this->actingAs($this->ana)->put(route('receitas.update', $receita), ['titulo' => 'Pavê', 'ingredientes' => '3 gemas', 'rascunho' => false]);
        $this->put(route('receitas.update', $receita), ['titulo' => 'Pavê', 'ingredientes' => '', 'rascunho' => true])->assertRedirect();

        $this->assertTrue($receita->refresh()->esperaLeitura());
        $this->assertFalse($receita->podeSerLidaDeNovo());
    }

    public function test_a_copia_leva_o_aviso_sem_a_pagina(): void
    {
        [$receita] = $this->ler();
        $this->actingAs($this->bia)->post(route('receitas.copiar', $receita), ['livro_id' => $this->bia->livroPessoal->id])->assertRedirect();
        $copia = Receita::whereKeyNot($receita->id)->sole();
        $this->assertTela($this->bia, $copia, ['titulo' => true, 'trechos' => ['3 gemas']], 0);

        $this->post(route('receitas.conferir', $copia))->assertRedirect();
        $this->assertFalse($copia->refresh()->a_conferir);
        $this->assertTrue($receita->refresh()->a_conferir);
        $this->assertFotos(2);
    }

    public function test_se_quem_mandou_excluir_a_conta_o_dono_do_livro_ainda_confere(): void
    {
        [$receita] = $this->ler();
        $this->familia->forceFill(['dono_id' => $this->bia->id])->save();
        $this->familia->membros()->sync([$this->ana->id]);
        app(ExcluirConta::class)->executar($this->ana);

        $this->assertFotos(0);
        $this->assertTela($this->bia, $receita->refresh(), ['titulo' => true, 'trechos' => ['3 gemas']], 0);
        $this->post(route('receitas.conferir', $receita))->assertRedirect();
        $this->assertFalse($receita->refresh()->a_conferir);
    }
}
