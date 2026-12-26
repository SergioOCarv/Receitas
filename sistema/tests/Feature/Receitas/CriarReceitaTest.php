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
use Imagick;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

// Criar receita à mão, com foto (passo 32).
class CriarReceitaTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->ana = app(CriarConta::class)->executar('Ana', 'ana@example.com', 'senha-bem-segura-1');
    }

    private function enviar(array $dados): TestResponse
    {
        return $this->actingAs($this->ana)->post(route('receitas.store'), $dados);
    }

    private function ultima(): Receita
    {
        return Receita::latest('id')->firstOrFail();
    }

    public function test_o_formulario_abre_logado_e_pede_login_sem_estar(): void
    {
        $this->get(route('receitas.create'))->assertRedirect(route('login'));

        $this->actingAs($this->ana)->get(route('receitas.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $pagina) => $pagina->component('receitas/Formulario')->where('receita', null));
    }

    public function test_criar_so_com_o_titulo(): void
    {
        $resposta = $this->enviar(['titulo' => 'Bolo de fubá'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Receita criada.');

        $receita = $this->ultima();
        $resposta->assertRedirect(route('receitas.show', $receita));
        $this->assertSame('Bolo de fubá', $receita->titulo);
        $this->assertSame(Receita::PRONTA, $receita->situacao);
        $this->assertTrue($receita->autor->is($this->ana));
        $this->assertTrue($receita->livro->is($this->ana->livroPadrao));
        $this->assertNull($receita->foto);
    }

    public function test_vai_para_o_livro_padrao_mesmo_que_nao_seja_o_pessoal(): void
    {
        $familia = Livro::factory()->compartilhado()->for($this->ana, 'dono')->create();
        $this->ana->forceFill(['livro_padrao_id' => $familia->id])->save();

        $this->enviar(['titulo' => 'Pudim'])->assertSessionHasNoErrors();

        $this->assertTrue($this->ultima()->livro->is($familia));
    }

    public function test_livro_padrao_de_que_ja_nao_participa_vai_para_o_pessoal(): void
    {
        $alheio = Livro::factory()->compartilhado()->create();
        $this->ana->forceFill(['livro_padrao_id' => $alheio->id])->save();

        $this->enviar(['titulo' => 'Pudim'])->assertSessionHasNoErrors();

        $this->assertTrue($this->ultima()->livro->is($this->ana->livroPessoal));
    }

    public function test_a_receita_vai_para_o_livro_escolhido(): void
    {
        $familia = Livro::factory()->compartilhado()->create();
        $familia->membros()->attach($this->ana);

        $this->enviar(['titulo' => 'Pudim', 'livro_id' => $familia->id])->assertSessionHasNoErrors();

        $this->assertTrue($this->ultima()->livro->is($familia));
    }

    public function test_livro_alheio_ou_inexistente_e_recusado(): void
    {
        $alheio = Livro::factory()->compartilhado()->create();

        foreach ([$alheio->id, 999999, 'abc'] as $livro) {
            $this->enviar(['titulo' => 'Pudim', 'livro_id' => $livro])
                ->assertSessionHasErrors(['livro_id' => 'Escolha um dos seus livros.']);
        }
        $this->assertSame(0, Receita::count());
    }

    public function test_editar_nao_troca_o_livro(): void
    {
        $familia = Livro::factory()->compartilhado()->for($this->ana, 'dono')->create();
        $this->enviar(['titulo' => 'Pudim']);
        $receita = $this->ultima();

        $this->put(route('receitas.update', $receita), ['titulo' => 'Pudim', 'livro_id' => $familia->id])->assertSessionHasNoErrors();

        $this->assertTrue($receita->fresh()->livro->is($this->ana->livroPessoal));
    }

    public function test_o_livro_inicial_segue_o_endereco_e_ignora_livro_alheio(): void
    {
        $familia = Livro::factory()->compartilhado()->for($this->ana, 'dono')->create(['nome' => 'Família']);
        $alheio = Livro::factory()->compartilhado()->create();
        $pessoal = $this->ana->livroPessoal->id;
        $this->actingAs($this->ana);

        foreach (['' => $pessoal, "?livro={$familia->id}" => $familia->id, "?livro={$alheio->id}" => $pessoal, '?livro[]=1' => $pessoal] as $fim => $esperado) {
            $this->get('/receitas/nova'.$fim)->assertInertia(fn (Assert $pagina) => $pagina
                ->where('livroInicial', $esperado)
                ->where('livros', [['id' => $pessoal, 'nome' => 'Meu livro'], ['id' => $familia->id, 'nome' => 'Família']]));
        }
    }

    public function test_grava_todos_os_campos(): void
    {
        $this->enviar([
            'titulo' => '  Bolo de cenoura  ',
            'descricao' => 'O da vovó.',
            'porcoes' => '8 fatias',
            'tempo' => '50 min',
            'ingredientes' => "3 cenouras\n\n  2 xícaras de Açúcar \r\n- 3 ovos\n",
            'passos' => "1. Bata tudo.\n\n2) Asse por 40 minutos.",
            'tipos' => ['doce', 'assado'],
            'link_origem' => 'https://www.exemplo.com/bolo',
        ])->assertSessionHasNoErrors();

        $receita = $this->ultima();
        $this->assertSame('Bolo de cenoura', $receita->titulo);
        $this->assertSame('O da vovó.', $receita->descricao);
        $this->assertSame(['8 fatias', '50 min'], [$receita->porcoes, $receita->tempo]);
        $this->assertSame(['3 cenouras', '2 xícaras de Açúcar', '3 ovos'], $receita->ingredientes->pluck('texto')->all());
        $this->assertSame('2 xicaras de acucar', $receita->ingredientes[1]->nome_busca);
        $this->assertSame(['Bata tudo.', 'Asse por 40 minutos.'], $receita->passos->pluck('texto')->all());
        $this->assertSame(['doce', 'assado'], $receita->tipos->pluck('slug')->all());
        $this->assertSame('https://www.exemplo.com/bolo', $receita->link_origem);
    }

    public function test_ingrediente_que_cresce_na_busca_cabe_na_coluna(): void
    {
        $this->enviar(['titulo' => 'Bolo', 'ingredientes' => str_repeat('ß', 300)])->assertSessionHasNoErrors();

        $this->assertSame(300, mb_strlen($this->ultima()->ingredientes[0]->nome_busca));
    }

    public function test_salvar_rascunho_ou_como_receita(): void
    {
        $this->enviar(['titulo' => 'Pela metade', 'rascunho' => true])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Rascunho salvo.');
        $this->assertSame(Receita::RASCUNHO, $this->ultima()->situacao);

        $this->enviar(['titulo' => 'Inteira', 'rascunho' => false])->assertSessionHas('status', 'Receita criada.');
        $this->assertSame(Receita::PRONTA, $this->ultima()->situacao);
    }

    public function test_campos_obrigatorios_e_tamanhos(): void
    {
        $this->enviar(['titulo' => ''])->assertSessionHasErrors(['titulo' => 'Informe o título.']);
        $this->enviar(['titulo' => str_repeat('a', 121)])->assertSessionHasErrors('titulo');
        $this->enviar(['titulo' => 'Ok', 'porcoes' => str_repeat('a', 41)])->assertSessionHasErrors('porcoes');
        $this->enviar(['titulo' => 'Ok', 'tempo' => str_repeat('a', 41)])->assertSessionHasErrors('tempo');
        $this->enviar(['titulo' => 'Ok', 'descricao' => str_repeat('a', 1001)])->assertSessionHasErrors('descricao');

        $this->assertSame(0, Receita::count());
    }

    public function test_limite_de_linhas_e_de_tamanho_de_cada_linha(): void
    {
        $this->enviar(['titulo' => 'Ok', 'ingredientes' => implode("\n", array_fill(0, 101, 'sal'))])
            ->assertSessionHasErrors(['ingredientes' => 'Use no máximo 100 ingredientes.']);
        $this->enviar(['titulo' => 'Ok', 'ingredientes' => str_repeat('a', 301)])
            ->assertSessionHasErrors(['ingredientes' => 'Cada ingrediente pode ter no máximo 300 caracteres.']);
        $this->enviar(['titulo' => 'Ok', 'passos' => implode("\n", array_fill(0, 61, 'mexa'))])
            ->assertSessionHasErrors(['passos' => 'Use no máximo 60 passos.']);
        $this->enviar(['titulo' => 'Ok', 'passos' => str_repeat('a', 2001)])
            ->assertSessionHasErrors(['passos' => 'Cada passo pode ter no máximo 2000 caracteres.']);

        $this->assertSame(0, Receita::count());
    }

    public function test_tipos_fora_da_lista_repetidos_ou_demais_sao_recusados(): void
    {
        $this->enviar(['titulo' => 'Ok', 'tipos' => ['picante']])->assertSessionHasErrors('tipos.0');
        $this->enviar(['titulo' => 'Ok', 'tipos' => ['doce', 'doce']])->assertSessionHasErrors('tipos.1');
        $this->enviar(['titulo' => 'Ok', 'tipos' => ['doce', 'assado', 'quente', 'frio', 'bebida', 'lanche']])
            ->assertSessionHasErrors(['tipos' => 'Escolha no máximo 5 tipos.']);

        $this->assertSame(0, Receita::count());
    }

    public function test_link_que_nao_e_http_e_recusado(): void
    {
        foreach (['javascript:alert(1)', 'ftp://exemplo.com/x', 'nao e link'] as $link) {
            $this->enviar(['titulo' => 'Ok', 'link_origem' => $link])
                ->assertSessionHasErrors(['link_origem' => 'Informe um link que comece com http:// ou https://.']);
        }

        $this->assertSame(0, Receita::count());
    }

    public function test_campos_protegidos_nao_vem_do_formulario(): void
    {
        $outro = Livro::factory()->create();

        $this->enviar([
            'titulo' => 'Ok',
            'autor_id' => $outro->dono_id,
            'situacao' => Receita::RASCUNHO,
            'foto' => null,
        ])->assertSessionHasNoErrors();

        $receita = $this->ultima();
        $this->assertTrue($receita->livro->is($this->ana->livroPadrao));
        $this->assertTrue($receita->autor->is($this->ana));
        $this->assertSame(Receita::PRONTA, $receita->situacao);
    }

    // Foto

    private function assertFotos(Receita $receita): array
    {
        $disco = Storage::disk('public');
        $this->assertMatchesRegularExpression("#^receitas/{$receita->id}-[A-Za-z0-9]{20}\\.jpg$#", $receita->foto);
        $this->assertSame(str_replace('.jpg', '-mini.jpg', $receita->foto), $receita->foto_miniatura);
        $disco->assertExists([$receita->foto, $receita->foto_miniatura]);

        return [getimagesizefromstring($disco->get($receita->foto)), getimagesizefromstring($disco->get($receita->foto_miniatura))];
    }

    public function test_foto_grande_sai_com_1600_de_largura_e_miniatura_de_240(): void
    {
        $this->enviar(['titulo' => 'Ok', 'foto' => UploadedFile::fake()->image('foto.jpg', 4000, 3000)])->assertSessionHasNoErrors();

        [$foto, $mini] = $this->assertFotos($this->ultima());
        $this->assertSame([1600, 1200, IMAGETYPE_JPEG], [$foto[0], $foto[1], $foto[2]]);
        $this->assertSame([240, 240, IMAGETYPE_JPEG], [$mini[0], $mini[1], $mini[2]]);
    }

    public function test_foto_pequena_nao_e_aumentada(): void
    {
        $this->enviar(['titulo' => 'Ok', 'foto' => UploadedFile::fake()->image('foto.png', 800, 600)])->assertSessionHasNoErrors();

        [$foto] = $this->assertFotos($this->ultima());
        $this->assertSame([800, 600], [$foto[0], $foto[1]]);
    }

    public function test_foto_comprida_de_celular_tem_altura_limitada(): void
    {
        $this->enviar(['titulo' => 'Ok', 'foto' => UploadedFile::fake()->image('tela.png', 1000, 9000)])->assertSessionHasNoErrors();

        [$foto] = $this->assertFotos($this->ultima());
        $this->assertSame(3200, $foto[1]);
    }

    public function test_foto_heic_do_celular_e_aceita(): void
    {
        $heic = new UploadedFile(base_path('tests/arquivos/amostra.heic'), 'IMG_0001.heic', null, null, true);

        $this->enviar(['titulo' => 'Ok', 'foto' => $heic])->assertSessionHasNoErrors();

        $this->assertFotos($this->ultima());
    }

    public function test_os_dados_escondidos_da_foto_sao_apagados(): void
    {
        $imagem = new Imagick;
        $imagem->newImage(500, 500, 'blue');
        $imagem->setImageFormat('jpeg');
        $imagem->setImageProperty('comment', 'LOCAL-SECRETO-GPS');

        $this->enviar(['titulo' => 'Ok', 'foto' => UploadedFile::fake()->createWithContent('gps.jpg', $imagem->getImageBlob())])
            ->assertSessionHasNoErrors();

        $receita = $this->ultima();
        foreach ([$receita->foto, $receita->foto_miniatura] as $caminho) {
            $this->assertStringNotContainsString('LOCAL-SECRETO-GPS', Storage::disk('public')->get($caminho));
        }
    }

    public function test_foto_recusada_nao_cria_a_receita(): void
    {
        $this->enviar(['titulo' => 'Ok', 'foto' => UploadedFile::fake()->create('receita.pdf', 100, 'application/pdf')])
            ->assertSessionHasErrors(['foto' => 'Envie uma foto (JPEG, PNG, WebP ou HEIC).']);
        $this->enviar(['titulo' => 'Ok', 'foto' => UploadedFile::fake()->create('grande.jpg', 15 * 1024 + 1, 'image/jpeg')])
            ->assertSessionHasErrors(['foto' => 'A foto pode ter no máximo 15 MB.']);
        $this->enviar(['titulo' => 'Ok', 'foto' => UploadedFile::fake()->createWithContent('quebrada.jpg', "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00lixo")])
            ->assertSessionHasErrors(['foto' => 'Não consegui ler esta imagem. Tente outra.']);

        $this->assertSame(0, Receita::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_foto_com_quadros_demais_e_recusada(): void
    {
        $animacao = new Imagick;
        for ($i = 0; $i < 21; $i++) {
            // Quadros diferentes e com tempo entre eles: iguais, o WebP junta tudo num quadro só.
            $animacao->newImage(60, 60, $i % 2 ? 'blue' : 'red');
            $animacao->setImageFormat('webp');
            $animacao->setImageDelay(10);
        }

        $this->enviar(['titulo' => 'Ok', 'foto' => UploadedFile::fake()->createWithContent('animada.webp', $animacao->getImagesBlob())])
            ->assertSessionHasErrors(['foto' => 'Esta imagem é grande demais. Tente outra.']);

        $this->assertSame(0, Receita::count());
    }

    public function test_a_receita_mostra_o_aviso_e_a_lista_a_miniatura(): void
    {
        $this->enviar(['titulo' => 'Ok', 'foto' => UploadedFile::fake()->image('foto.jpg', 500, 500)]);

        $this->get(route('receitas.show', $this->ultima()))->assertInertia(fn (Assert $pagina) => $pagina
            ->where('status', 'Receita criada.'));
        $this->get(route('receitas.index'))->assertInertia(fn (Assert $pagina) => $pagina
            ->where('receitas.0.miniatura', Storage::disk('public')->url($this->ultima()->foto_miniatura)));
    }
}
