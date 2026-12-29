<?php

namespace Tests\Feature\Receitas;

use App\Models\Livro;
use App\Models\Receita;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ListaTest extends TestCase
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

    private function lista(array $parametros = [])
    {
        return $this->actingAs($this->ana)->get(route('receitas.index', $parametros));
    }

    public function test_sem_login_vai_para_o_login(): void
    {
        $this->get(route('receitas.index'))->assertRedirect(route('login'));
    }

    public function test_lista_vazia(): void
    {
        $this->lista()->assertOk()->assertInertia(fn (Assert $pagina) => $pagina
            ->component('receitas/Lista')
            ->has('receitas', 0)
            ->where('proxima', null));
    }

    public function test_mostra_as_receitas_dos_livros_da_pessoa_e_so_elas(): void
    {
        $familia = Livro::factory()->compartilhado()->create();
        $familia->membros()->attach($this->ana);
        $alheio = Livro::factory()->compartilhado()->create();

        Receita::factory()->for($this->pessoal)->create(['titulo' => 'Minha']);
        Receita::factory()->for($familia)->create(['titulo' => 'Da família']);
        Receita::factory()->for($alheio)->create(['titulo' => 'De estranho']);
        Receita::factory()->for($this->pessoal)->create(['titulo' => 'Apagada'])->delete();

        $this->lista()->assertInertia(fn (Assert $pagina) => $pagina
            ->has('receitas', 2)
            ->where('receitas', fn ($receitas) => collect($receitas)->pluck('titulo')->sort()->values()->all() === ['Da família', 'Minha']));
    }

    public function test_a_mais_recente_vem_primeiro(): void
    {
        Receita::factory()->for($this->pessoal)->create(['titulo' => 'Antiga', 'created_at' => now()->subDays(2)]);
        Receita::factory()->for($this->pessoal)->create(['titulo' => 'Nova', 'created_at' => now()]);
        Receita::factory()->for($this->pessoal)->create(['titulo' => 'Do meio', 'created_at' => now()->subDay()]);

        $this->lista()->assertInertia(fn (Assert $pagina) => $pagina
            ->where('receitas.0.titulo', 'Nova')
            ->where('receitas.1.titulo', 'Do meio')
            ->where('receitas.2.titulo', 'Antiga'));
    }

    public function test_mostra_tipos_na_ordem_favorita_rascunho_e_so_os_campos_da_lista(): void
    {
        $receita = Receita::factory()->for($this->pessoal)->rascunho()->create(['titulo' => 'Bolo']);
        $receita->definirTipos(['doce', 'assado']);
        $this->ana->favoritos()->attach($receita);

        $this->lista()->assertInertia(fn (Assert $pagina) => $pagina
            ->has('receitas.0', fn (Assert $item) => $item
                ->where('id', $receita->id)
                ->where('titulo', 'Bolo')
                ->where('rascunho', true)
                ->where('favorita', true)
                ->where('miniatura', null)
                ->where('letraCursiva', false)
                ->where('tipos', [['slug' => 'doce', 'nome' => 'Doce'], ['slug' => 'assado', 'nome' => 'Assado']])));
    }

    public function test_a_estrela_e_de_cada_pessoa(): void
    {
        $familia = Livro::factory()->compartilhado()->create();
        $familia->membros()->attach($this->ana);
        $receita = Receita::factory()->for($familia)->create();
        $familia->dono->favoritos()->attach($receita);

        $this->lista()->assertInertia(fn (Assert $pagina) => $pagina->where('receitas.0.favorita', false));
    }

    public function test_miniatura_vira_endereco(): void
    {
        $receita = Receita::factory()->for($this->pessoal)->create();
        $receita->forceFill(['foto_miniatura' => 'receitas/1-abc-mini.jpg'])->save();

        $this->lista()->assertInertia(fn (Assert $pagina) => $pagina
            ->where('receitas.0.miniatura', fn ($url) => str_ends_with($url, '/storage/receitas/1-abc-mini.jpg')));
    }

    public function test_paginas_de_40(): void
    {
        Receita::factory()->count(41)->for($this->pessoal)->create();

        $this->lista()->assertInertia(fn (Assert $pagina) => $pagina->has('receitas', 40)->where('proxima', 2));
        $this->lista(['page' => 2])->assertInertia(fn (Assert $pagina) => $pagina->has('receitas', 1)->where('proxima', null));
    }

    public function test_no_voltar_do_celular_vem_todas_as_paginas_que_a_tela_mostrava(): void
    {
        Receita::factory()->count(85)->for($this->pessoal)->create();
        $inteira = fn (mixed $ate) => $this->withHeader('X-Lista-Inteira', '1')->lista(['page' => $ate]);

        $inteira(1)->assertInertia(fn (Assert $pagina) => $pagina->has('receitas', 40)->where('proxima', 2));
        $inteira(2)->assertInertia(fn (Assert $pagina) => $pagina->has('receitas', 80)->where('proxima', 3));
        $inteira(3)->assertInertia(fn (Assert $pagina) => $pagina->has('receitas', 85)->where('proxima', null));
        $inteira('99999999999999999999')->assertOk();
        $inteira('-5')->assertInertia(fn (Assert $pagina) => $pagina->has('receitas', 40)->where('proxima', 2));
    }

    public function test_inicio_e_dashboard_levam_a_lista(): void
    {
        $this->actingAs($this->ana);

        $this->get('/')->assertRedirect(route('receitas.index'));
        $this->get('/dashboard')->assertRedirect(route('receitas.index'));
    }
}
