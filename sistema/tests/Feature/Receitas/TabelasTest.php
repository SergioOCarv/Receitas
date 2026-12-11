<?php

namespace Tests\Feature\Receitas;

use App\Models\Livro;
use App\Models\Receita;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TabelasTest extends TestCase
{
    use RefreshDatabase;

    public function test_receita_nova_fica_pronta_com_o_autor_dono_do_livro(): void
    {
        $receita = Receita::factory()->create()->fresh();

        $this->assertSame(Receita::PRONTA, $receita->situacao);
        $this->assertTrue($receita->autor->is($receita->livro->dono));
    }

    public function test_ingredientes_e_passos_voltam_na_ordem_gravada(): void
    {
        $receita = Receita::factory()->create();
        $receita->ingredientes()->createMany([
            ['ordem' => 2, 'texto' => 'Açúcar', 'nome_busca' => 'acucar'],
            ['ordem' => 0, 'texto' => 'Farinha', 'nome_busca' => 'farinha'],
            ['ordem' => 1, 'texto' => 'Ovos', 'nome_busca' => 'ovos'],
        ]);
        $receita->passos()->createMany([
            ['ordem' => 1, 'texto' => 'Asse.'],
            ['ordem' => 0, 'texto' => 'Misture.'],
        ]);

        $receita = $receita->fresh();
        $this->assertSame(['Farinha', 'Ovos', 'Açúcar'], $receita->ingredientes->pluck('texto')->all());
        $this->assertSame(['Misture.', 'Asse.'], $receita->passos->pluck('texto')->all());
    }

    public function test_os_tipos_seguem_a_ordem_escolhida_e_o_primeiro_e_o_principal(): void
    {
        $receita = Receita::factory()->create();
        $receita->definirTipos(['doce', 'assado', 'sobremesa']);

        $receita = $receita->fresh();
        $this->assertSame(['doce', 'assado', 'sobremesa'], $receita->tipos->pluck('slug')->all());
        $this->assertSame('doce', $receita->tipoPrincipal()?->slug);

        $receita->definirTipos(['assado']);
        $this->assertSame(['assado'], $receita->fresh()->tipos->pluck('slug')->all());
    }

    public function test_receita_sem_tipo_nao_tem_tipo_principal(): void
    {
        $this->assertNull(Receita::factory()->create()->tipoPrincipal());
    }

    public function test_apagar_so_manda_para_a_lixeira(): void
    {
        $receita = Receita::factory()->comIngredientes()->create();

        $receita->delete();

        $this->assertNull(Receita::find($receita->id));
        $guardada = Receita::withTrashed()->find($receita->id);
        $this->assertNotNull($guardada->apagada_em);
        $this->assertSame(3, $guardada->ingredientes()->count());
    }

    public function test_apagar_de_vez_leva_ingredientes_passos_tipos_e_favoritos(): void
    {
        $receita = Receita::factory()->comIngredientes()->create();
        $receita->definirTipos(['doce']);
        $receita->livro->dono->favoritos()->attach($receita);

        $receita->forceDelete();

        foreach (['receitas', 'ingredientes', 'passos', 'receita_tipo', 'favoritos'] as $tabela) {
            $this->assertSame(0, DB::table($tabela)->count(), "Sobrou linha em {$tabela}");
        }
    }

    public function test_favoritos_sao_de_cada_pessoa_e_nao_duplicam(): void
    {
        $receita = Receita::factory()->create();
        $ana = $receita->livro->dono;

        $ana->favoritos()->attach($receita);

        $this->assertTrue($receita->favoritadaPor()->whereKey($ana->id)->exists());
        $this->assertSame(0, User::factory()->create()->favoritos()->count());
        $this->expectException(QueryException::class);
        $ana->favoritos()->attach($receita);
    }

    public function test_a_mesma_pessoa_nao_entra_duas_vezes_no_livro(): void
    {
        $livro = Livro::factory()->compartilhado()->create();
        $bia = User::factory()->create();
        $livro->membros()->attach($bia);

        $this->expectException(QueryException::class);
        $livro->membros()->attach($bia);
    }

    public function test_nao_da_para_apagar_um_livro_que_tem_receitas(): void
    {
        $receita = Receita::factory()->create();

        $this->expectException(QueryException::class);
        $receita->livro->delete();
    }

    public function test_quem_participa_de_um_livro(): void
    {
        $livro = Livro::factory()->compartilhado()->create();
        $bia = User::factory()->create();
        $caio = User::factory()->create();
        $livro->membros()->attach($bia);

        $this->assertTrue($livro->temMembro($livro->dono));
        $this->assertTrue($livro->temMembro($bia));
        $this->assertFalse($livro->temMembro($caio));

        $this->assertTrue($bia->livrosQueParticipa()->whereKey($livro->id)->exists());
        $this->assertTrue($livro->dono->livrosQueParticipa()->whereKey($livro->id)->exists());
        $this->assertFalse($caio->livrosQueParticipa()->whereKey($livro->id)->exists());
    }

    public function test_filtro_encadeado_vale_tambem_para_os_livros_da_propria_pessoa(): void
    {
        $livroDaAna = Livro::factory()->create();
        $outro = Livro::factory()->compartilhado()->create();

        $this->assertFalse($livroDaAna->dono->livrosQueParticipa()->whereKey($outro->id)->exists());
    }

    public function test_o_membro_mais_antigo_vem_primeiro(): void
    {
        $livro = Livro::factory()->compartilhado()->create();
        [$bia, $caio] = User::factory()->count(2)->create();
        $livro->membros()->attach($caio);
        $this->travel(1)->minute();
        $livro->membros()->attach($bia);

        $this->assertTrue($livro->membros()->first()->is($caio));
    }

    public function test_autor_apagado_deixa_a_receita_como_autor_removido(): void
    {
        $livro = Livro::factory()->compartilhado()->create();
        $bia = User::factory()->create();
        $livro->membros()->attach($bia);
        $receita = Receita::factory()->for($livro)->create(['autor_id' => $bia->id]);

        $bia->delete();

        $receita = $receita->fresh();
        $this->assertNotNull($receita, 'A receita da Bia sumiu junto com a conta');
        $this->assertNull($receita->autor_id);
        $this->assertFalse($livro->fresh()->temMembro($bia));
    }

    public function test_estado_sem_autor_da_fabrica(): void
    {
        $this->assertNull(Receita::factory()->semAutor()->create()->fresh()->autor);
    }

    public function test_rascunho_guarda_o_motivo(): void
    {
        $receita = Receita::factory()->rascunho()->create()->fresh();

        $this->assertSame(Receita::RASCUNHO, $receita->situacao);
        $this->assertNotEmpty($receita->motivo_rascunho);
    }
}
