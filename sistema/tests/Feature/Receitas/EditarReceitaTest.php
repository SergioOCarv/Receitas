<?php

namespace Tests\Feature\Receitas;

use App\Acoes\CriarConta;
use App\Models\Livro;
use App\Models\Receita;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// Editar receita (passo 34).
class EditarReceitaTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private User $beto;

    private Livro $familia;

    private Receita $receita;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->ana = app(CriarConta::class)->executar('Ana', 'ana@example.com', 'senha-bem-segura-1');
        $this->beto = app(CriarConta::class)->executar('Beto', 'beto@example.com', 'senha-bem-segura-1');

        // Livro da Ana com o Beto de membro; a receita é da Ana.
        $this->familia = Livro::factory()->compartilhado()->for($this->ana, 'dono')->create();
        $this->familia->membros()->attach($this->beto);
        $this->receita = Receita::factory()->comIngredientes()->for($this->familia)->create();
    }

    private function salvar(User $quem, array $dados): TestResponse
    {
        return $this->actingAs($quem)->put(route('receitas.update', $this->receita), $dados);
    }

    /** Põe uma foto na receita pelo próprio app e devolve os dois arquivos. */
    private function comFoto(): array
    {
        $this->salvar($this->ana, ['titulo' => 'Bolo', 'foto' => UploadedFile::fake()->image('antiga.jpg', 500, 500)])
            ->assertSessionHasNoErrors();
        $this->receita->refresh();

        return [$this->receita->foto, $this->receita->foto_miniatura];
    }

    public function test_o_formulario_vem_preenchido(): void
    {
        $this->receita->definirTipos(['doce', 'assado']);
        $this->receita->update(['descricao' => 'O da vovó.', 'link_origem' => 'https://www.exemplo.com/bolo']);
        $this->receita->forceFill(['foto' => 'receitas/1-abc.jpg'])->save();

        $this->actingAs($this->ana)->get(route('receitas.edit', $this->receita))
            ->assertOk()
            ->assertInertia(fn (Assert $pagina) => $pagina
                ->component('receitas/Formulario')
                ->where('receita', [
                    'id' => $this->receita->id,
                    'titulo' => 'Bolo de cenoura',
                    'descricao' => 'O da vovó.',
                    'porcoes' => '8 fatias',
                    'tempo' => '50 min',
                    'linkOrigem' => 'https://www.exemplo.com/bolo',
                    'tipos' => ['doce', 'assado'],
                    'ingredientes' => "3 cenouras\n2 xícaras de açúcar\n3 ovos",
                    'passos' => "Bata tudo no liquidificador.\nAsse por 40 minutos.",
                    'foto' => Storage::disk('public')->url('receitas/1-abc.jpg'),
                    'letraCursiva' => null,
                ]));
    }

    public function test_o_autor_edita_e_os_itens_antigos_sao_trocados(): void
    {
        $this->receita->definirTipos(['doce']);

        $this->salvar($this->ana, [
            'titulo' => 'Bolo de fubá',
            'porcoes' => '10 fatias',
            'ingredientes' => "2 xícaras de fubá\n3 ovos",
            'passos' => 'Asse.',
            'tipos' => ['assado'],
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('receitas.show', $this->receita))
            ->assertSessionHas('status', 'Alterações salvas.');

        $receita = $this->receita->refresh();
        $this->assertSame(1, Receita::count());
        $this->assertSame('Bolo de fubá', $receita->titulo);
        $this->assertSame('10 fatias', $receita->porcoes);
        $this->assertNull($receita->tempo);
        $this->assertSame(['2 xícaras de fubá', '3 ovos'], $receita->ingredientes->pluck('texto')->all());
        $this->assertSame(['Asse.'], $receita->passos->pluck('texto')->all());
        $this->assertSame(['assado'], $receita->tipos->pluck('slug')->all());
    }

    public function test_as_partes_vao_e_voltam_do_formulario(): void
    {
        $this->salvar($this->ana, ['titulo' => 'Pavê', 'ingredientes' => "2 ovos\n\nCreme:\n3 gemas"])->assertSessionHasNoErrors();

        $this->assertSame(['2 ovos', '[Creme] 3 gemas'], $this->receita->ingredientes()->pluck('texto')->all());
        $this->actingAs($this->ana)->get(route('receitas.edit', $this->receita))
            ->assertInertia(fn (Assert $pagina) => $pagina->where('receita.ingredientes', "2 ovos\n\nCreme:\n3 gemas"));

        // O nome da parte conta no tamanho, porque vai junto para o banco.
        $this->salvar($this->ana, ['titulo' => 'Pavê', 'ingredientes' => "Creme:\n".str_repeat('a', 295)])->assertSessionHasErrors('ingredientes');
    }

    public function test_salvar_tira_o_aviso_de_preparo_incompleto(): void
    {
        $this->receita->forceFill(['preparo_incompleto' => true])->save();
        $ver = fn (bool $avisa) => $this->actingAs($this->ana)->get(route('receitas.show', $this->receita))
            ->assertInertia(fn (Assert $pagina) => $pagina->where('receita.preparoIncompleto', $avisa));

        $ver(true);
        $this->salvar($this->ana, ['titulo' => 'Bolo', 'passos' => "Bata.\nAsse."])->assertSessionHasNoErrors();
        $ver(false);
    }

    public function test_livro_autor_e_situacao_nao_mudam_pelo_formulario(): void
    {
        $this->salvar($this->ana, [
            'titulo' => 'Ok',
            'livro_id' => $this->beto->livroPessoal->id,
            'autor_id' => $this->beto->id,
            'situacao' => Receita::RASCUNHO,
        ])->assertSessionHasNoErrors();

        $receita = $this->receita->refresh();
        $this->assertTrue($receita->livro->is($this->familia));
        $this->assertTrue($receita->autor->is($this->ana));
        $this->assertSame(Receita::PRONTA, $receita->situacao);
    }

    public function test_salvar_como_receita_tira_do_rascunho_e_salvar_rascunho_volta(): void
    {
        $this->receita->forceFill(['situacao' => Receita::RASCUNHO, 'motivo_rascunho' => 'Não consegui ler o link.'])->save();

        $this->salvar($this->ana, ['titulo' => 'Bolo', 'rascunho' => false])->assertSessionHas('status', 'Alterações salvas.');
        $this->assertSame(Receita::PRONTA, $this->receita->refresh()->situacao);
        $this->assertNull($this->receita->motivo_rascunho);

        $this->salvar($this->ana, ['titulo' => 'Bolo', 'rascunho' => true])->assertSessionHas('status', 'Rascunho salvo.');
        $this->assertSame(Receita::RASCUNHO, $this->receita->refresh()->situacao);
    }

    public function test_quem_nao_e_o_autor_recebe_403(): void
    {
        $this->actingAs($this->beto)->get(route('receitas.edit', $this->receita))->assertForbidden();
        $this->salvar($this->beto, ['titulo' => 'Do Beto'])->assertForbidden();

        $this->assertSame('Bolo de cenoura', $this->receita->refresh()->titulo);
    }

    public function test_quem_nao_participa_recebe_404_mesmo_com_dados_invalidos(): void
    {
        $carla = app(CriarConta::class)->executar('Carla', 'carla@example.com', 'senha-bem-segura-1');

        $this->actingAs($carla)->get(route('receitas.edit', $this->receita))->assertNotFound();
        $this->salvar($carla, ['titulo' => ''])->assertNotFound();
    }

    public function test_pede_login(): void
    {
        $this->get(route('receitas.edit', $this->receita))->assertRedirect(route('login'));
        $this->put(route('receitas.update', $this->receita), ['titulo' => 'Ok'])->assertRedirect(route('login'));
    }

    public function test_as_mesmas_conferencias_da_criacao(): void
    {
        $this->salvar($this->ana, ['titulo' => ''])->assertSessionHasErrors(['titulo' => 'Informe o título.']);

        $this->assertSame('Bolo de cenoura', $this->receita->refresh()->titulo);
    }

    public function test_salvar_sem_mexer_na_foto_mantem_a_foto(): void
    {
        $fotos = $this->comFoto();

        $this->salvar($this->ana, ['titulo' => 'Bolo', 'tirar_foto' => false])->assertSessionHasNoErrors();

        $this->assertSame($fotos, [$this->receita->refresh()->foto, $this->receita->foto_miniatura]);
        Storage::disk('public')->assertExists($fotos);
    }

    public function test_trocar_a_foto_apaga_os_arquivos_antigos(): void
    {
        $antigas = $this->comFoto();

        $this->salvar($this->ana, ['titulo' => 'Bolo', 'foto' => UploadedFile::fake()->image('nova.jpg', 600, 600)])
            ->assertSessionHasNoErrors();

        $receita = $this->receita->refresh();
        $this->assertNotSame($antigas[0], $receita->foto);
        Storage::disk('public')->assertExists([$receita->foto, $receita->foto_miniatura]);
        Storage::disk('public')->assertMissing($antigas);
    }

    public function test_tirar_a_foto_apaga_os_dois_arquivos(): void
    {
        $antigas = $this->comFoto();

        $this->salvar($this->ana, ['titulo' => 'Bolo', 'tirar_foto' => true])->assertSessionHasNoErrors();

        $this->assertNull($this->receita->refresh()->foto);
        $this->assertNull($this->receita->foto_miniatura);
        Storage::disk('public')->assertMissing($antigas);
    }

    public function test_foto_recusada_nao_muda_nada(): void
    {
        $fotos = $this->comFoto();

        $this->salvar($this->ana, ['titulo' => 'Outro nome', 'foto' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('foto');

        $this->assertSame('Bolo', $this->receita->refresh()->titulo);
        Storage::disk('public')->assertExists($fotos);
    }
}
