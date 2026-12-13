<?php

namespace Tests\Feature\Receitas;

use App\Acoes\CriarConta;
use App\Models\Livro;
use App\Models\Receita;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// "Apagadas recentemente": restaurar por 30 dias, depois some sozinha (passo 34a, P47).
class LixeiraTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private User $beto;

    private Livro $familia;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->ana = app(CriarConta::class)->executar('Ana', 'ana@example.com', 'senha-bem-segura-1');
        $this->beto = app(CriarConta::class)->executar('Beto', 'beto@example.com', 'senha-bem-segura-1');

        // Livro da Ana com o Beto de membro.
        $this->familia = Livro::factory()->compartilhado()->for($this->ana, 'dono')->create();
        $this->familia->membros()->attach($this->beto);
    }

    /** Receita com foto, escrita pela pessoa no livro da família. */
    private function receitaDe(User $autor, array $campos = []): Receita
    {
        $receita = Receita::factory()->comIngredientes()->for($this->familia)->create($campos);
        $receita->forceFill([
            'autor_id' => $autor->id,
            'foto' => "receitas/{$receita->id}-a.jpg",
            'foto_miniatura' => "receitas/{$receita->id}-a-mini.jpg",
        ])->save();
        Storage::disk('public')->put($receita->foto, 'foto');
        Storage::disk('public')->put($receita->foto_miniatura, 'mini');

        return $receita;
    }

    private function apagada(User $autor, array $campos = []): Receita
    {
        $receita = $this->receitaDe($autor, $campos);
        $receita->delete();

        return $receita;
    }

    private function lista(User $quem): array
    {
        $itens = [];
        $this->actingAs($quem)->get(route('conta.apagadas'))->assertOk()
            ->assertInertia(function (Assert $pagina) use (&$itens) {
                $pagina->component('conta/Apagadas');
                $itens = $pagina->toArray()['props']['receitas'];
            });

        return $itens;
    }

    public function test_a_lista_mostra_so_o_que_a_pessoa_pode_restaurar(): void
    {
        $doBeto = $this->apagada($this->beto, ['titulo' => 'Do Beto']);
        $this->apagada($this->ana, ['titulo' => 'Da Ana']);
        $this->receitaDe($this->beto, ['titulo' => 'Viva']);

        $itens = $this->lista($this->beto);

        $this->assertSame([[
            'id' => $doBeto->id,
            'titulo' => 'Do Beto',
            'miniatura' => Storage::disk('public')->url($doBeto->foto_miniatura),
            'tipo' => null,
            'dias' => 30,
        ]], $itens);
    }

    public function test_sem_autor_aparece_para_o_dono_do_livro(): void
    {
        $orfa = $this->apagada($this->beto);
        $orfa->forceFill(['autor_id' => null])->save();

        $this->assertSame([$orfa->id], array_column($this->lista($this->ana), 'id'));
        $this->assertSame([], $this->lista($this->beto));
    }

    public function test_conta_os_dias_e_esconde_o_que_passou_de_30(): void
    {
        $antiga = $this->apagada($this->ana, ['titulo' => 'Antiga']);
        $this->travel(29)->days();
        $nova = $this->apagada($this->ana, ['titulo' => 'Nova']);

        $this->assertSame([[$nova->id, 30], [$antiga->id, 1]], array_map(fn ($item) => [$item['id'], $item['dias']], $this->lista($this->ana)));

        $this->travel(1)->days();
        $this->assertSame([$nova->id], array_column($this->lista($this->ana), 'id'));
    }

    public function test_apagar_leva_o_desfazer_para_o_aviso_da_lista(): void
    {
        $receita = $this->receitaDe($this->ana);

        $this->actingAs($this->ana)->delete(route('receitas.destroy', $receita));

        $this->get(route('receitas.index'))->assertInertia(fn (Assert $pagina) => $pagina
            ->where('status', 'Receita apagada')
            ->where('desfazer', $receita->id));
    }

    public function test_restaurar_devolve_ao_mesmo_livro(): void
    {
        $receita = $this->apagada($this->beto);

        $this->actingAs($this->beto)->from(route('conta.apagadas'))->post(route('receitas.restaurar', $receita->id))
            ->assertRedirect(route('conta.apagadas'))
            ->assertSessionHas('status', 'Receita restaurada.');

        $receita->refresh();
        $this->assertFalse($receita->trashed());
        $this->assertTrue($receita->livro->is($this->familia));
        $this->assertSame([], $this->lista($this->beto));
    }

    public function test_quem_saiu_do_livro_recupera_no_livro_pessoal(): void
    {
        $receita = $this->apagada($this->beto);
        $this->familia->membros()->detach($this->beto);

        $this->actingAs($this->beto)->post(route('receitas.restaurar', $receita->id))
            ->assertSessionHas('status', 'Voltou para o seu livro pessoal.');

        $receita->refresh();
        $this->assertFalse($receita->trashed());
        $this->assertTrue($receita->livro->is($this->beto->livroPessoal));
    }

    public function test_a_confirmacao_de_apagar_de_vez(): void
    {
        $receita = $this->apagada($this->ana);

        $this->actingAs($this->ana)->get(route('receitas.confirmar-de-vez', $receita->id))
            ->assertOk()
            ->assertInertia(fn (Assert $pagina) => $pagina
                ->component('receitas/Apagar')
                ->where('deVez', true)
                ->where('receita.id', $receita->id));
    }

    public function test_apagar_de_vez_tira_do_banco_e_do_disco(): void
    {
        $receita = $this->apagada($this->ana);

        $this->actingAs($this->ana)->delete(route('receitas.de-vez', $receita->id))
            ->assertRedirect(route('conta.apagadas'))
            ->assertSessionHas('status', 'Receita apagada de vez.');

        $this->assertNull(Receita::withTrashed()->find($receita->id));
        Storage::disk('public')->assertMissing([$receita->foto, $receita->foto_miniatura]);
    }

    public function test_os_outros_nao_restauram_nem_apagam_de_vez(): void
    {
        $receita = $this->apagada($this->ana);
        $carla = app(CriarConta::class)->executar('Carla', 'carla@example.com', 'senha-bem-segura-1');

        // Membro do livro, sem poder: 403. Quem não participa: 404.
        foreach ([[$this->beto, 403], [$carla, 404]] as [$quem, $codigo]) {
            $this->actingAs($quem)->post(route('receitas.restaurar', $receita->id))->assertStatus($codigo);
            $this->actingAs($quem)->get(route('receitas.confirmar-de-vez', $receita->id))->assertStatus($codigo);
            $this->actingAs($quem)->delete(route('receitas.de-vez', $receita->id))->assertStatus($codigo);
        }

        $this->assertSoftDeleted($receita, deletedAtColumn: 'apagada_em');
        Storage::disk('public')->assertExists($receita->foto);
    }

    public function test_receita_que_nao_esta_na_lixeira_nao_se_apaga_de_vez(): void
    {
        $receita = $this->receitaDe($this->ana);

        $this->actingAs($this->ana)->delete(route('receitas.de-vez', $receita->id))->assertForbidden();

        $this->assertNotNull($receita->fresh());
        Storage::disk('public')->assertExists($receita->foto);
    }

    public function test_pede_login(): void
    {
        $receita = $this->apagada($this->ana);

        $this->get(route('conta.apagadas'))->assertRedirect(route('login'));
        $this->post(route('receitas.restaurar', $receita->id))->assertRedirect(route('login'));
        $this->delete(route('receitas.de-vez', $receita->id))->assertRedirect(route('login'));
    }

    public function test_a_limpeza_diaria_apaga_a_de_31_dias_e_deixa_a_de_29(): void
    {
        $velha = $this->apagada($this->ana);
        $this->travel(2)->days();
        $recente = $this->apagada($this->ana);
        $viva = $this->receitaDe($this->ana);
        $this->travel(29)->days();

        $this->artisan('model:prune')->assertSuccessful();

        $this->assertNull(Receita::withTrashed()->find($velha->id));
        Storage::disk('public')->assertMissing([$velha->foto, $velha->foto_miniatura]);
        $this->assertSoftDeleted($recente, deletedAtColumn: 'apagada_em');
        $this->assertNotNull($viva->fresh());
        Storage::disk('public')->assertExists([$recente->foto, $viva->foto]);
    }

    public function test_a_limpeza_esta_agendada_todo_dia(): void
    {
        $limpeza = collect(app(Schedule::class)->events())->first(fn ($evento) => str_contains((string) $evento->command, 'model:prune'));

        $this->assertNotNull($limpeza);
        $this->assertSame('0 0 * * *', $limpeza->expression);
    }
}
