<?php

namespace Tests\Feature\Receitas;

use App\Models\Livro;
use App\Models\Receita;
use App\Models\User;
use App\Support\TextoDeBusca;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Busca por nome e ingrediente, sem acento (passo 39). */
class BuscaTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private Livro $pessoal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ana = User::factory()->create();
        $this->pessoal = Livro::factory()->for($this->ana, 'dono')->create();
    }

    /** @param  list<string>  $ingredientes */
    private function receita(string $titulo, array $ingredientes = [], ?Livro $livro = null): Receita
    {
        $receita = Receita::factory()->for($livro ?? $this->pessoal)->create(['titulo' => $titulo]);

        foreach ($ingredientes as $ordem => $texto) {
            $receita->ingredientes()->create([
                'ordem' => $ordem,
                'texto' => $texto,
                'nome_busca' => TextoDeBusca::normalizar($texto),
            ]);
        }

        return $receita;
    }

    private function buscar(mixed $busca)
    {
        return $this->actingAs($this->ana)->get(route('receitas.index', ['busca' => $busca]));
    }

    /** @param  list<string>  $titulos  em qualquer ordem */
    private function assertAcha(string $busca, array $titulos): void
    {
        sort($titulos);

        $this->buscar($busca)->assertOk()->assertInertia(fn (Assert $pagina) => $pagina
            ->where('receitas', fn ($receitas) => collect($receitas)->pluck('titulo')->sort()->values()->all() === $titulos));
    }

    public function test_acha_ingrediente_sem_digitar_o_acento(): void
    {
        $this->receita('Pudim', ['1 xícara de Açúcar']);
        $this->receita('Omelete', ['3 ovos']);

        $this->assertAcha('acucar', ['Pudim']);
    }

    public function test_acha_o_titulo_sem_ligar_para_maiusculas_nem_acentos(): void
    {
        $this->receita('bolo de fubá');
        $this->receita('Pão de Queijo');

        $this->assertAcha('BOLO', ['bolo de fubá']);
        $this->assertAcha('pao de queijo', ['Pão de Queijo']);
        $this->assertAcha('FUBÁ', ['bolo de fubá']);
    }

    public function test_cada_palavra_precisa_aparecer_no_titulo_ou_em_algum_ingrediente(): void
    {
        $this->receita('Frango grelhado', ['suco de 1 limão']);
        $this->receita('Frango frito', ['sal a gosto']);
        $this->receita('Torta de limão', ['3 ovos']);

        $this->assertAcha('frango limao', ['Frango grelhado']);
    }

    public function test_nao_mostra_receita_de_livro_alheio_nem_apagada(): void
    {
        $alheio = Livro::factory()->compartilhado()->create();
        $familia = Livro::factory()->compartilhado()->create();
        $familia->membros()->attach($this->ana);

        $this->receita('Bolo meu');
        $this->receita('Bolo da família', [], $familia);
        $this->receita('Bolo de estranho', ['bolo'], $alheio);
        $this->receita('Bolo apagado', ['bolo'])->delete();

        $this->assertAcha('bolo', ['Bolo meu', 'Bolo da família']);
    }

    public function test_por_cento_e_sublinhado_sao_texto_comum(): void
    {
        $this->receita('Chocolate 50% cacau');
        $this->receita('Bolo com 500 g de farinha');
        $this->receita('Receita_antiga');

        $this->assertAcha('50%', ['Chocolate 50% cacau']);
        $this->assertAcha('_', ['Receita_antiga']);
    }

    public function test_busca_vazia_ou_so_com_espacos_mostra_tudo(): void
    {
        $this->receita('Bolo');
        $this->receita('Pudim');

        $this->assertAcha('', ['Bolo', 'Pudim']);
        $this->assertAcha('    ', ['Bolo', 'Pudim']);
    }

    public function test_so_as_6_primeiras_palavras_contam(): void
    {
        $this->receita('um dois tres quatro cinco seis');

        $this->assertAcha('um dois tres quatro cinco seis sete', ['um dois tres quatro cinco seis']);
    }

    public function test_devolve_o_que_foi_buscado(): void
    {
        $this->buscar('Açúcar')->assertInertia(fn (Assert $pagina) => $pagina->where('filtros.busca', 'Açúcar'));
        $this->buscar('')->assertInertia(fn (Assert $pagina) => $pagina->where('filtros.busca', ''));
    }

    public function test_recusa_busca_com_mais_de_100_caracteres_ou_que_nao_e_texto(): void
    {
        $this->buscar(str_repeat('a', 100))->assertSessionHasNoErrors();
        $this->buscar(str_repeat('a', 101))->assertSessionHasErrors('busca');
        $this->buscar(['bolo'])->assertSessionHasErrors('busca');
    }

    public function test_o_titulo_de_busca_acompanha_o_titulo(): void
    {
        $receita = $this->receita('Pão de Ló');
        $this->assertSame('pao de lo', $receita->fresh()->titulo_busca);

        $receita->update(['titulo' => 'Maçã do Amor']);
        $this->assertSame('maca do amor', $receita->fresh()->titulo_busca);
    }

    /** "ß" vira "ss": o título de busca pode passar do tamanho da coluna, e o MariaDB recusaria. */
    public function test_o_titulo_de_busca_cabe_na_coluna(): void
    {
        $receita = $this->receita(str_repeat('ß', 120));

        $this->assertSame(120, strlen($receita->fresh()->titulo_busca));
    }

    public function test_a_migracao_preenche_as_receitas_antigas(): void
    {
        $viva = $this->receita('Pão de Queijo');
        $apagada = $this->receita('Maçã assada');
        $apagada->delete();

        $migracao = require database_path('migrations/2026_12_13_000001_titulo_busca_nas_receitas.php');
        $migracao->down();
        $migracao->up();

        $this->assertSame('pao de queijo', DB::table('receitas')->where('id', $viva->id)->value('titulo_busca'));
        $this->assertSame('maca assada', DB::table('receitas')->where('id', $apagada->id)->value('titulo_busca'));
    }
}
