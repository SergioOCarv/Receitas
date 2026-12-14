<?php

namespace Tests\Feature\Receitas;

use App\Models\Livro;
use App\Models\Receita;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Seletor de livro na lista (passo 41). */
class SeletorDeLivroTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private Livro $pessoal;

    private Livro $familia;

    private Livro $alheio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ana = User::factory()->create();
        $this->pessoal = Livro::factory()->for($this->ana, 'dono')->create();
        $this->familia = Livro::factory()->compartilhado()->create(['nome' => 'Família']);
        $this->familia->membros()->attach($this->ana);
        $this->alheio = Livro::factory()->compartilhado()->create(['nome' => 'Segredo dos outros']);
    }

    private function receita(string $titulo, Livro $livro, string $tipo = 'doce', bool $rascunho = false): Receita
    {
        $fabrica = Receita::factory()->for($livro);
        $receita = ($rascunho ? $fabrica->rascunho() : $fabrica)->create(['titulo' => $titulo]);
        $receita->definirTipos([$tipo]);

        return $receita;
    }

    private function lista(array $parametros = [])
    {
        return $this->actingAs($this->ana)->get(route('receitas.index', $parametros));
    }

    /** @param  list<string>  $titulos  em qualquer ordem */
    private function assertAcha(array $parametros, array $titulos): void
    {
        sort($titulos);

        $this->lista($parametros)->assertOk()->assertInertia(fn (Assert $pagina) => $pagina
            ->where('receitas', fn ($receitas) => collect($receitas)->pluck('titulo')->sort()->values()->all() === $titulos));
    }

    public function test_o_livro_escolhido_mostra_so_o_que_esta_nele(): void
    {
        $this->receita('Minha', $this->pessoal);
        $this->receita('Da Ana na família', $this->familia)->forceFill(['autor_id' => $this->ana->id])->save();
        $this->receita('Do dono da família', $this->familia);

        $this->assertAcha(['livro' => $this->pessoal->id], ['Minha']);
        $this->assertAcha(['livro' => $this->familia->id], ['Da Ana na família', 'Do dono da família']);
        $this->assertAcha([], ['Minha', 'Da Ana na família', 'Do dono da família']);
    }

    public function test_livro_alheio_ou_invalido_e_ignorado_e_nao_revela_nada(): void
    {
        $this->receita('Minha', $this->pessoal);
        $this->receita('Secreta', $this->alheio, 'molho', rascunho: true);

        foreach ([$this->alheio->id, 999999, 'abc', [$this->familia->id]] as $livro) {
            $this->assertAcha(['livro' => $livro], ['Minha']);
            $this->lista(['livro' => $livro])->assertInertia(fn (Assert $pagina) => $pagina
                ->where('filtros.livro', null)
                ->where('chips.tipos', [['slug' => 'doce', 'nome' => 'Doce']])
                ->where('chips.rascunhos', false));
        }
    }

    public function test_traz_os_livros_da_pessoa_o_pessoal_primeiro_e_os_outros_em_ordem_alfabetica(): void
    {
        $zumba = Livro::factory()->compartilhado()->create(['nome' => 'Zumba']);
        $arvore = Livro::factory()->compartilhado()->create(['nome' => 'Árvore', 'dono_id' => $this->ana->id]);
        $zumba->membros()->attach($this->ana);
        $this->pessoal->update(['nome' => 'Outro nome']);

        $this->lista()->assertInertia(fn (Assert $pagina) => $pagina->where('livros', [
            ['id' => $this->pessoal->id, 'nome' => 'Meu livro'],
            ['id' => $arvore->id, 'nome' => 'Árvore'],
            ['id' => $this->familia->id, 'nome' => 'Família'],
            ['id' => $zumba->id, 'nome' => 'Zumba'],
        ]));
    }

    public function test_quem_tem_um_livro_so_recebe_um_item(): void
    {
        $this->familia->membros()->detach($this->ana);

        $this->lista()->assertInertia(fn (Assert $pagina) => $pagina->has('livros', 1));
    }

    public function test_devolve_o_livro_escolhido(): void
    {
        $this->lista(['livro' => $this->familia->id])->assertInertia(fn (Assert $pagina) => $pagina->where('filtros.livro', $this->familia->id));
        $this->lista()->assertInertia(fn (Assert $pagina) => $pagina->where('filtros.livro', null));
    }

    public function test_os_chips_sao_os_do_livro_escolhido(): void
    {
        $this->receita('Minha', $this->pessoal, 'doce', rascunho: true);
        $this->receita('Da família', $this->familia, 'assado');

        $this->lista(['livro' => $this->familia->id])->assertInertia(fn (Assert $pagina) => $pagina
            ->where('chips.tipos', [['slug' => 'assado', 'nome' => 'Assado']])
            ->where('chips.rascunhos', false));
    }

    public function test_livro_tipo_e_busca_somam(): void
    {
        $this->receita('Bolo da família', $this->familia);
        $this->receita('Bolo salgado da família', $this->familia, 'salgado');
        $this->receita('Pudim da família', $this->familia);
        $this->receita('Bolo meu', $this->pessoal);

        $this->assertAcha(['livro' => $this->familia->id, 'tipo' => 'doce', 'busca' => 'bolo'], ['Bolo da família']);
    }
}
