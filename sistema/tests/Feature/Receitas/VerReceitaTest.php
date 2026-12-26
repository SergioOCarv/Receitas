<?php

namespace Tests\Feature\Receitas;

use App\Acoes\CriarConta;
use App\Models\Livro;
use App\Models\Receita;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// Tela da receita (passo 33).
class VerReceitaTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private User $beto;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->ana = app(CriarConta::class)->executar('Ana', 'ana@example.com', 'senha-bem-segura-1');
        $this->beto = app(CriarConta::class)->executar('Beto', 'beto@example.com', 'senha-bem-segura-1');
    }

    /** Livro da Ana com o Beto de membro. */
    private function livroDaFamilia(): Livro
    {
        $livro = Livro::factory()->compartilhado()->for($this->ana, 'dono')->create();
        $livro->membros()->attach($this->beto);

        return $livro;
    }

    private function receitaEm(Livro $livro, array $campos = []): Receita
    {
        return Receita::factory()->for($livro)->create($campos);
    }

    public function test_pede_login(): void
    {
        $receita = $this->receitaEm($this->ana->livroPessoal);

        $this->get(route('receitas.show', $receita))->assertRedirect(route('login'));
    }

    public function test_mostra_os_campos_da_receita(): void
    {
        $receita = Receita::factory()->comIngredientes()->for($this->ana->livroPessoal)->create([
            'descricao' => 'O da vovó.',
            'link_origem' => 'https://www.exemplo.com/bolo',
        ]);
        $receita->definirTipos(['doce', 'assado']);
        $receita->forceFill(['foto' => 'receitas/1-abc.jpg'])->save();

        $this->actingAs($this->ana)->get(route('receitas.show', $receita))
            ->assertOk()
            ->assertInertia(fn (Assert $pagina) => $pagina
                ->component('receitas/Receita')
                ->where('receita.id', $receita->id)
                ->where('receita.titulo', 'Bolo de cenoura')
                ->where('receita.descricao', 'O da vovó.')
                ->where('receita.porcoes', '8 fatias')
                ->where('receita.tempo', '50 min')
                ->where('receita.foto', Storage::disk('public')->url('receitas/1-abc.jpg'))
                ->where('receita.linkOrigem', 'https://www.exemplo.com/bolo')
                ->where('receita.livro', $this->ana->livroPessoal->nome)
                ->where('receita.autor', 'Ana')
                ->where('receita.favorita', false)
                ->where('receita.rascunho', false)
                ->where('receita.tipos', [['slug' => 'doce', 'nome' => 'Doce'], ['slug' => 'assado', 'nome' => 'Assado']])
                ->where('receita.ingredientes', ['3 cenouras', '2 xícaras de açúcar', '3 ovos'])
                ->where('receita.passos', ['Bata tudo no liquidificador.', 'Asse por 40 minutos.']));
    }

    public function test_favorita_vale_para_quem_esta_olhando(): void
    {
        $receita = $this->receitaEm($this->livroDaFamilia());
        $this->beto->favoritos()->attach($receita);

        $this->actingAs($this->beto)->get(route('receitas.show', $receita))
            ->assertInertia(fn (Assert $pagina) => $pagina->where('receita.favorita', true));
        $this->actingAs($this->ana)->get(route('receitas.show', $receita))
            ->assertInertia(fn (Assert $pagina) => $pagina->where('receita.favorita', false));
    }

    public function test_membro_ve_mas_so_o_autor_pode_editar_e_apagar(): void
    {
        $receita = $this->receitaEm($this->livroDaFamilia());

        $this->actingAs($this->beto)->get(route('receitas.show', $receita))
            ->assertOk()
            ->assertInertia(fn (Assert $pagina) => $pagina->where('pode', ['editar' => false, 'lerDeNovo' => false, 'lerDeNovo' => false, 'apagar' => false, 'tirarDoLivro' => false]));
        $this->actingAs($this->ana)->get(route('receitas.show', $receita))
            ->assertInertia(fn (Assert $pagina) => $pagina->where('pode', ['editar' => true, 'lerDeNovo' => false, 'lerDeNovo' => false, 'apagar' => true, 'tirarDoLivro' => false]));
    }

    public function test_quem_nao_participa_recebe_404(): void
    {
        $receita = $this->receitaEm($this->ana->livroPessoal);

        $this->actingAs($this->beto)->get(route('receitas.show', $receita))->assertNotFound();
    }

    public function test_receita_apagada_ou_que_nao_existe_da_404(): void
    {
        $receita = $this->receitaEm($this->ana->livroPessoal);
        $receita->delete();

        $this->actingAs($this->ana)->get(route('receitas.show', $receita))->assertNotFound();
        $this->actingAs($this->ana)->get('receitas/999999')->assertNotFound();
        $this->actingAs($this->ana)->get('receitas/abc')->assertNotFound();
    }

    public function test_sem_autor_a_tela_recebe_nulo(): void
    {
        $receita = Receita::factory()->semAutor()->for($this->livroDaFamilia())->create();

        $this->actingAs($this->beto)->get(route('receitas.show', $receita))
            ->assertInertia(fn (Assert $pagina) => $pagina->where('receita.autor', null));
    }

    public function test_link_de_origem_so_sai_se_for_http(): void
    {
        $receita = $this->receitaEm($this->ana->livroPessoal, ['link_origem' => 'javascript:alert(1)']);

        $this->actingAs($this->ana)->get(route('receitas.show', $receita))
            ->assertInertia(fn (Assert $pagina) => $pagina->where('receita.linkOrigem', null));
    }
}
