<?php

namespace Tests\Feature\Receitas;

use App\Acoes\CriarConta;
use App\Models\Livro;
use App\Models\Receita;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// Favoritar (passo 35). Cada pessoa tem as próprias estrelas.
class FavoritoTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private User $beto;

    private Receita $receita;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ana = app(CriarConta::class)->executar('Ana', 'ana@example.com', 'senha-bem-segura-1');
        $this->beto = app(CriarConta::class)->executar('Beto', 'beto@example.com', 'senha-bem-segura-1');

        // Livro da Ana com o Beto de membro; a receita é da Ana.
        $familia = Livro::factory()->compartilhado()->for($this->ana, 'dono')->create();
        $familia->membros()->attach($this->beto);
        $this->receita = Receita::factory()->for($familia)->create();
    }

    private function marcadaPara(User $quem): bool
    {
        $favorita = null;
        $this->actingAs($quem)->get(route('receitas.show', $this->receita))
            ->assertInertia(function (Assert $pagina) use (&$favorita) {
                $favorita = $pagina->toArray()['props']['receita']['favorita'];
            });

        return $favorita;
    }

    public function test_favoritar_e_desfavoritar_sem_sair_da_tela(): void
    {
        $tela = route('receitas.show', $this->receita);

        $this->actingAs($this->ana)->from($tela)->post(route('receitas.favoritar', $this->receita))->assertRedirect($tela);
        $this->assertTrue($this->marcadaPara($this->ana));
        $this->get(route('receitas.index'))->assertInertia(fn (Assert $pagina) => $pagina->where('receitas.0.favorita', true));

        $this->actingAs($this->ana)->from($tela)->delete(route('receitas.desfavoritar', $this->receita))->assertRedirect($tela);
        $this->assertFalse($this->marcadaPara($this->ana));
    }

    public function test_favoritar_duas_vezes_nao_duplica(): void
    {
        $this->actingAs($this->ana)->post(route('receitas.favoritar', $this->receita));
        $this->actingAs($this->ana)->post(route('receitas.favoritar', $this->receita))->assertSessionHasNoErrors();

        $this->assertSame(1, $this->receita->favoritadaPor()->count());
    }

    public function test_cada_pessoa_tem_as_proprias_estrelas(): void
    {
        $this->actingAs($this->beto)->post(route('receitas.favoritar', $this->receita));

        $this->assertTrue($this->marcadaPara($this->beto));
        $this->assertFalse($this->marcadaPara($this->ana));

        // Tirar a estrela de um não mexe na do outro.
        $this->actingAs($this->ana)->delete(route('receitas.desfavoritar', $this->receita));
        $this->assertTrue($this->marcadaPara($this->beto));
    }

    public function test_quem_nao_participa_recebe_404(): void
    {
        $carla = app(CriarConta::class)->executar('Carla', 'carla@example.com', 'senha-bem-segura-1');

        $this->actingAs($carla)->post(route('receitas.favoritar', $this->receita))->assertNotFound();
        $this->actingAs($carla)->delete(route('receitas.desfavoritar', $this->receita))->assertNotFound();
        $this->assertSame(0, $this->receita->favoritadaPor()->count());
    }

    public function test_receita_na_lixeira_da_404_e_pede_login(): void
    {
        $this->post(route('receitas.favoritar', $this->receita))->assertRedirect(route('login'));

        $this->receita->delete();
        $this->actingAs($this->ana)->post(route('receitas.favoritar', $this->receita->id))->assertNotFound();
    }
}
