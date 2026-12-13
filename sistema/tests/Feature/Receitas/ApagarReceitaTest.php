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

// Apagar receita, com tela de confirmação (passo 34, P47).
class ApagarReceitaTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private User $beto;

    private Receita $receita;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->ana = app(CriarConta::class)->executar('Ana', 'ana@example.com', 'senha-bem-segura-1');
        $this->beto = app(CriarConta::class)->executar('Beto', 'beto@example.com', 'senha-bem-segura-1');

        // Livro da Ana com o Beto de membro; a receita é da Ana e tem foto.
        $familia = Livro::factory()->compartilhado()->for($this->ana, 'dono')->create();
        $familia->membros()->attach($this->beto);
        $this->receita = Receita::factory()->comIngredientes()->for($familia)->create();
        $this->receita->definirTipos(['doce']);
        $this->receita->forceFill(['foto' => 'receitas/1-a.jpg', 'foto_miniatura' => 'receitas/1-a-mini.jpg'])->save();
        Storage::disk('public')->put('receitas/1-a.jpg', 'foto');
        Storage::disk('public')->put('receitas/1-a-mini.jpg', 'mini');
    }

    public function test_a_confirmacao_mostra_a_miniatura_e_o_titulo(): void
    {
        $this->actingAs($this->ana)->get(route('receitas.confirmar-apagar', $this->receita))
            ->assertOk()
            ->assertInertia(fn (Assert $pagina) => $pagina
                ->component('receitas/Apagar')
                ->where('receita', [
                    'id' => $this->receita->id,
                    'titulo' => 'Bolo de cenoura',
                    'miniatura' => Storage::disk('public')->url('receitas/1-a-mini.jpg'),
                    'tipo' => 'doce',
                ]));

        $this->assertNotSoftDeleted($this->receita, deletedAtColumn: 'apagada_em');
    }

    public function test_apagar_manda_para_a_lixeira_sem_perder_nada(): void
    {
        $this->actingAs($this->ana)->delete(route('receitas.destroy', $this->receita))
            ->assertRedirect(route('receitas.index'))
            ->assertSessionHas('status', 'Receita apagada');

        $this->assertSoftDeleted($this->receita, deletedAtColumn: 'apagada_em');
        $this->assertSame(3, $this->receita->ingredientes()->count());
        Storage::disk('public')->assertExists(['receitas/1-a.jpg', 'receitas/1-a-mini.jpg']);

        $this->get(route('receitas.index'))->assertInertia(fn (Assert $pagina) => $pagina
            ->where('status', 'Receita apagada')
            ->where('receitas', []));
        $this->get(route('receitas.show', $this->receita->id))->assertNotFound();
    }

    public function test_apagada_nao_se_apaga_nem_se_edita_de_novo(): void
    {
        $this->receita->delete();

        $this->actingAs($this->ana)->get(route('receitas.confirmar-apagar', $this->receita->id))->assertNotFound();
        $this->actingAs($this->ana)->delete(route('receitas.destroy', $this->receita->id))->assertNotFound();
        $this->actingAs($this->ana)->get(route('receitas.edit', $this->receita->id))->assertNotFound();
    }

    public function test_quem_nao_e_o_autor_recebe_403(): void
    {
        $this->actingAs($this->beto)->get(route('receitas.confirmar-apagar', $this->receita))->assertForbidden();
        $this->actingAs($this->beto)->delete(route('receitas.destroy', $this->receita))->assertForbidden();

        $this->assertNotSoftDeleted($this->receita, deletedAtColumn: 'apagada_em');
    }

    public function test_quem_nao_participa_recebe_404(): void
    {
        $carla = app(CriarConta::class)->executar('Carla', 'carla@example.com', 'senha-bem-segura-1');

        $this->actingAs($carla)->get(route('receitas.confirmar-apagar', $this->receita))->assertNotFound();
        $this->actingAs($carla)->delete(route('receitas.destroy', $this->receita))->assertNotFound();
    }

    public function test_pede_login(): void
    {
        $this->get(route('receitas.confirmar-apagar', $this->receita))->assertRedirect(route('login'));
        $this->delete(route('receitas.destroy', $this->receita))->assertRedirect(route('login'));

        $this->assertNotSoftDeleted($this->receita, deletedAtColumn: 'apagada_em');
    }
}
