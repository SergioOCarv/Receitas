<?php

namespace Tests\Feature\Receitas;

use App\Models\Livro;
use App\Models\Receita;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Filtros por tipo, favoritas e rascunhos (passo 40; P49 e P50). */
class FiltrosTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private Livro $pessoal;

    private Livro $familia;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ana = User::factory()->create();
        $this->pessoal = Livro::factory()->for($this->ana, 'dono')->create();
        $this->familia = Livro::factory()->compartilhado()->create();
        $this->familia->membros()->attach($this->ana);
    }

    /** @param  list<string>  $tipos */
    private function receita(string $titulo, array $tipos = [], ?Livro $livro = null, bool $favorita = false, bool $rascunho = false): Receita
    {
        $fabrica = Receita::factory()->for($livro ?? $this->pessoal);
        $receita = ($rascunho ? $fabrica->rascunho() : $fabrica)->create(['titulo' => $titulo]);
        $receita->definirTipos($tipos);

        if ($favorita) {
            $this->ana->favoritos()->attach($receita);
        }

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

    public function test_o_tipo_mostra_quem_o_tem_principal_ou_nao(): void
    {
        $this->receita('Pudim', ['doce', 'gelado']);
        $this->receita('Sorvete', ['gelado']);
        $this->receita('Pão', ['assado']);

        $this->assertAcha(['tipo' => 'gelado'], ['Pudim', 'Sorvete']);
    }

    public function test_favoritas_sao_so_as_da_pessoa(): void
    {
        $this->receita('Minha favorita', favorita: true);
        $doOutro = $this->receita('Favorita do outro', livro: $this->familia);
        $this->familia->dono->favoritos()->attach($doOutro);
        $this->receita('Comum');

        $this->assertAcha(['favoritas' => 1], ['Minha favorita']);
    }

    public function test_rascunhos_mostra_so_rascunhos(): void
    {
        $this->receita('Pela metade', rascunho: true);
        $this->receita('Pronta');

        $this->assertAcha(['rascunhos' => 1], ['Pela metade']);
    }

    public function test_tipo_favoritas_rascunhos_e_busca_somam(): void
    {
        $this->receita('Doce favorito', ['doce'], favorita: true);
        $this->receita('Bolo doce favorito em rascunho', ['doce'], favorita: true, rascunho: true);
        $this->receita('Bolo doce', ['doce']);
        $this->receita('Salgado favorito', ['salgado'], favorita: true);

        $this->assertAcha(['tipo' => 'doce', 'favoritas' => 1], ['Doce favorito', 'Bolo doce favorito em rascunho']);
        $this->assertAcha(['tipo' => 'doce', 'favoritas' => 1, 'rascunhos' => 1], ['Bolo doce favorito em rascunho']);
        $this->assertAcha(['tipo' => 'doce', 'busca' => 'bolo'], ['Bolo doce favorito em rascunho', 'Bolo doce']);
    }

    public function test_o_filtro_nao_alcanca_livro_alheio_nem_a_lixeira(): void
    {
        $alheio = Livro::factory()->compartilhado()->create();
        $this->receita('De estranho', ['doce'], $alheio, favorita: true);
        $this->receita('Apagada', ['doce'], favorita: true)->delete();

        $this->assertAcha(['tipo' => 'doce'], []);
        $this->assertAcha(['favoritas' => 1], []);
    }

    public function test_filtro_desconhecido_e_ignorado(): void
    {
        $this->receita('Bolo', ['doce']);

        $this->assertAcha(['tipo' => 'inventado'], ['Bolo']);
        $this->assertAcha(['tipo' => ['doce']], ['Bolo']);
        $this->assertAcha(['favoritas' => 'talvez', 'rascunhos' => ['1']], ['Bolo']);
        $this->lista(['tipo' => 'inventado'])->assertInertia(fn (Assert $pagina) => $pagina->where('filtros.tipo', ''));
    }

    public function test_letra_cursiva_filtra_soma_e_so_mostra_o_chip_se_houver(): void
    {
        $this->receita('Pudim impresso', ['doce']);
        $this->lista()->assertInertia(fn (Assert $pagina) => $pagina->where('chips.cursiva', false));

        foreach ([['Pudim da Lúcia', ['doce'], null], ['Farofa da Lúcia', ['salgado'], $this->familia]] as [$titulo, $tipos, $livro]) {
            $this->receita($titulo, $tipos, $livro)->forceFill(['letra_cursiva' => true])->save();
        }
        // De um livro de que ela não participa.
        $this->receita('Alheia', [], Livro::factory()->compartilhado()->create())->forceFill(['letra_cursiva' => true])->save();

        $this->assertAcha(['cursiva' => 1], ['Pudim da Lúcia', 'Farofa da Lúcia']);
        $this->assertAcha(['cursiva' => 1, 'tipo' => 'doce'], ['Pudim da Lúcia']);
        $this->assertAcha(['cursiva' => 1, 'busca' => 'farofa'], ['Farofa da Lúcia']);
        $this->lista(['cursiva' => 1])->assertInertia(fn (Assert $pagina) => $pagina
            ->where('chips.cursiva', true)->where('filtros.cursiva', true)->where('receitas.0.letraCursiva', true));
    }

    public function test_devolve_os_filtros_aplicados(): void
    {
        $this->lista(['tipo' => 'doce', 'favoritas' => 1])->assertInertia(fn (Assert $pagina) => $pagina
            ->where('filtros', ['busca' => '', 'tipo' => 'doce', 'favoritas' => true, 'rascunhos' => false, 'cursiva' => false, 'livro' => null]));
    }

    /** P50: só os tipos com receita nos livros visíveis, na ordem da lista fixa. */
    public function test_os_chips_trazem_so_os_tipos_usados_e_se_ha_rascunho(): void
    {
        $alheio = Livro::factory()->compartilhado()->create();
        $this->receita('De estranho', ['frito'], $alheio, rascunho: true);
        $this->receita('Apagada', ['molho'], rascunho: true)->delete();
        $this->receita('Pudim', ['doce', 'gelado']);
        $this->receita('Pão', ['assado'], $this->familia);

        $chips = [
            ['slug' => 'gelado', 'nome' => 'Gelado'],
            ['slug' => 'assado', 'nome' => 'Assado'],
            ['slug' => 'doce', 'nome' => 'Doce'],
        ];

        $this->lista()->assertInertia(fn (Assert $pagina) => $pagina
            ->where('chips.tipos', $chips)
            ->where('chips.rascunhos', 0));

        // Os chips não mudam com o que está filtrado.
        $this->lista(['tipo' => 'doce', 'busca' => 'pudim'])->assertInertia(fn (Assert $pagina) => $pagina->where('chips.tipos', $chips));

        $this->receita('Pela metade', rascunho: true);
        $this->lista()->assertInertia(fn (Assert $pagina) => $pagina->where('chips.rascunhos', 1));
    }

    public function test_ver_mais_continua_filtrado(): void
    {
        foreach (range(1, 41) as $n) {
            $this->receita("Doce {$n}", ['doce']);
        }
        $this->receita('Salgado', ['salgado']);

        $this->lista(['tipo' => 'doce'])->assertInertia(fn (Assert $pagina) => $pagina->has('receitas', 40)->where('proxima', 2));
        $this->lista(['tipo' => 'doce', 'page' => 2])->assertInertia(fn (Assert $pagina) => $pagina->has('receitas', 1)->where('proxima', null));
    }
}
