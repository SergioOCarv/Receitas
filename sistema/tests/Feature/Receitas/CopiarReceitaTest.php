<?php

namespace Tests\Feature\Receitas;

use App\Acoes\CriarConta;
use App\Models\Livro;
use App\Models\Receita;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Qualquer participante faz a própria cópia, independente da original (passo 47a). */
class CopiarReceitaTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private User $bia;

    private User $caio;

    private Livro $familia;

    private Receita $daAna;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        foreach (['ana', 'bia', 'caio'] as $nome) {
            $this->{$nome} = app(CriarConta::class)->executar(ucfirst($nome), "{$nome}@example.com", 'senha-bem-segura-1');
        }

        // Livro da Ana com a Bia de membro; o Caio não participa.
        $this->familia = Livro::factory()->compartilhado()->for($this->ana, 'dono')->create(['nome' => 'Família']);
        $this->familia->membros()->attach($this->bia);

        Storage::disk('public')->put('receitas/original.jpg', 'foto grande');
        Storage::disk('public')->put('receitas/original-mini.jpg', 'foto pequena');
        $this->daAna = Receita::factory()->for($this->familia)->rascunho()->comIngredientes()->create([
            'autor_id' => $this->ana->id,
            'titulo' => 'Bolo de fubá',
            'descricao' => 'O da vovó.',
            'link_origem' => 'https://www.exemplo.com/bolo',
            'idioma_original' => 'en',
            'foto' => 'receitas/original.jpg',
            'foto_miniatura' => 'receitas/original-mini.jpg',
        ]);
        $this->daAna->definirTipos(['doce', 'assado']);
    }

    private function copiar(User $quem, mixed $livro): TestResponse
    {
        return $this->actingAs($quem)->post("/receitas/{$this->daAna->id}/copiar", ['livro_id' => $livro]);
    }

    private function ultima(): Receita
    {
        return Receita::latest('id')->firstOrFail();
    }

    public function test_a_copia_e_de_quem_copiou_e_leva_tudo_menos_as_estrelas(): void
    {
        $this->bia->favoritos()->attach($this->daAna);

        $resposta = $this->copiar($this->bia, $this->bia->livroPessoal->id)
            ->assertSessionHas('status', 'Receita copiada para Meu livro');

        $copia = $this->ultima();
        $resposta->assertRedirect(route('receitas.show', $copia));
        $this->assertFalse($copia->is($this->daAna));
        $this->assertTrue($copia->autor->is($this->bia));
        $this->assertTrue($copia->livro->is($this->bia->livroPessoal));

        $campos = ['titulo', 'titulo_busca', 'descricao', 'porcoes', 'tempo', 'link_origem', 'idioma_original', 'situacao', 'motivo_rascunho'];
        $this->assertSame($this->daAna->fresh()->only($campos), $copia->only($campos));
        foreach (['ingredientes' => ['ordem', 'texto', 'nome_busca'], 'passos' => ['ordem', 'texto']] as $lista => $colunas) {
            $this->assertNotEmpty($copia->{$lista});
            $this->assertSame($this->daAna->{$lista}->map->only($colunas)->all(), $copia->{$lista}->map->only($colunas)->all());
        }
        $this->assertSame(['doce', 'assado'], $copia->tipos->pluck('slug')->all());
        $this->assertSame(0, $copia->favoritadaPor()->count());
    }

    public function test_a_foto_da_copia_e_outro_arquivo_com_o_mesmo_conteudo(): void
    {
        $this->copiar($this->bia, $this->bia->livroPessoal->id);

        $copia = $this->ultima();
        $this->assertMatchesRegularExpression("#^receitas/{$copia->id}-\w{20}\.jpg$#", $copia->foto);
        $this->assertSame(str_replace('.jpg', '-mini.jpg', $copia->foto), $copia->foto_miniatura);
        $this->assertSame('foto grande', Storage::disk('public')->get($copia->foto));
        $this->assertSame('foto pequena', Storage::disk('public')->get($copia->foto_miniatura));
    }

    public function test_mudar_ou_apagar_de_vez_a_original_nao_mexe_na_copia(): void
    {
        $this->copiar($this->bia, $this->bia->livroPessoal->id);
        $copia = $this->ultima();

        $this->actingAs($this->ana)->put(route('receitas.update', $this->daAna), ['titulo' => 'Outro', 'ingredientes' => 'só água']);
        $this->assertSame('Bolo de fubá', $copia->fresh()->titulo);
        $this->assertCount(3, $copia->fresh()->ingredientes);

        $this->delete(route('receitas.destroy', $this->daAna));
        $this->delete(route('receitas.de-vez', $this->daAna));

        $this->assertNull(Receita::withTrashed()->find($this->daAna->id));
        Storage::disk('public')->assertMissing('receitas/original.jpg');
        Storage::disk('public')->assertExists([$copia->foto, $copia->foto_miniatura]);
        $this->actingAs($this->bia)->get(route('receitas.show', $copia))->assertOk();
    }

    public function test_sem_foto_e_para_o_mesmo_livro_e_duas_vezes_da_duas_copias(): void
    {
        $this->daAna->forceFill(['foto' => null, 'foto_miniatura' => null])->save();

        $this->copiar($this->bia, $this->familia->id)->assertSessionHas('status', 'Receita copiada para Família');
        $this->copiar($this->bia, $this->familia->id);

        $this->assertSame(3, $this->familia->receitas()->count());
        $this->assertNull($this->ultima()->foto);
    }

    public function test_se_a_foto_falhar_nada_e_gravado(): void
    {
        // A grande é copiada e a miniatura falha: a grande não pode sobrar no disco.
        Storage::disk('public')->delete('receitas/original-mini.jpg');

        $this->copiar($this->bia, $this->bia->livroPessoal->id)
            ->assertSessionHasErrors(['livro_id' => 'Não consegui copiar a foto. Tente de novo.']);

        $this->assertSame(1, Receita::count());
        $this->assertSame(['receitas/original.jpg'], Storage::disk('public')->allFiles());
    }

    public function test_livro_alheio_inexistente_ou_invalido_e_recusado(): void
    {
        foreach ([$this->ana->livroPessoal->id, 999999] as $livro) {
            $this->copiar($this->bia, $livro)->assertForbidden();
        }
        $this->copiar($this->bia, 'abc')->assertSessionHasErrors(['livro_id' => 'Escolha um dos seus livros.']);
        $this->copiar($this->bia, null)->assertSessionHasErrors('livro_id');

        $this->assertSame(1, Receita::count());
    }

    public function test_estranho_e_receita_na_lixeira_recebem_404(): void
    {
        $this->copiar($this->caio, $this->caio->livroPessoal->id)->assertNotFound();
        $this->daAna->delete();
        $this->copiar($this->bia, $this->bia->livroPessoal->id)->assertNotFound();

        $this->assertSame(1, Receita::withTrashed()->count());
    }

    public function test_a_tela_recebe_todos_os_livros_da_pessoa(): void
    {
        $this->actingAs($this->bia)->get(route('receitas.show', $this->daAna))
            ->assertInertia(fn (Assert $tela) => $tela->where('livros', [
                ['id' => $this->bia->livroPessoal->id, 'nome' => 'Meu livro'],
                ['id' => $this->familia->id, 'nome' => 'Família'],
            ]));
    }
}
