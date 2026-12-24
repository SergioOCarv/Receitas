<?php

namespace Tests\Feature\Receitas;

use App\Models\Livro;
use App\Models\Receita;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * Regras de permissão das receitas e dos livros (design 5.2). A tabela legível,
 * com o teste que prova cada regra, fica em docs/permissoes.md.
 *
 * Cenário: a Ana é dona do "Livro da família", a Bia é membro, o Caio não participa
 * (e é administrador, para provar que isso não dá acesso às receitas dos outros).
 */
class PermissoesTest extends TestCase
{
    use RefreshDatabase;

    private User $ana;

    private User $bia;

    private User $caio;

    private Livro $familia;

    private Livro $pessoalDaAna;

    private Livro $pessoalDaBia;

    private Receita $daAna;

    private Receita $daBia;

    private Receita $orfa;

    private Receita $pessoal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ana = User::factory()->create(['name' => 'Ana']);
        $this->bia = User::factory()->create(['name' => 'Bia']);
        $this->caio = User::factory()->admin()->create(['name' => 'Caio']);

        $this->pessoalDaAna = Livro::factory()->for($this->ana, 'dono')->create();
        $this->pessoalDaBia = Livro::factory()->for($this->bia, 'dono')->create();
        $this->familia = Livro::factory()->compartilhado()->for($this->ana, 'dono')->create();
        $this->familia->membros()->attach($this->bia);

        $this->daAna = Receita::factory()->for($this->familia)->create(['autor_id' => $this->ana->id]);
        $this->daBia = Receita::factory()->for($this->familia)->create(['autor_id' => $this->bia->id]);
        $this->orfa = Receita::factory()->for($this->familia)->semAutor()->create();
        $this->pessoal = Receita::factory()->for($this->pessoalDaAna)->create(['autor_id' => $this->ana->id]);
    }

    private function pode(User $quem, string $acao, mixed ...$argumentos): bool
    {
        return Gate::forUser($quem)->allows($acao, $argumentos);
    }

    /** Código HTTP da recusa: 404 esconde que a receita existe, 403 diz "não é seu". */
    private function recusa(User $quem, string $acao, mixed ...$argumentos): ?int
    {
        return Gate::forUser($quem)->inspect($acao, $argumentos)->status();
    }

    // Ver e favoritar

    public function test_membros_veem_e_favoritam_todas_as_receitas_do_livro(): void
    {
        foreach ([$this->ana, $this->bia] as $membro) {
            foreach ([$this->daAna, $this->daBia, $this->orfa] as $receita) {
                $this->assertTrue($this->pode($membro, 'ver', $receita));
                $this->assertTrue($this->pode($membro, 'favoritar', $receita));
            }
        }
    }

    public function test_quem_nao_participa_nao_ve_nem_favorita_e_recebe_404(): void
    {
        foreach (['ver', 'favoritar', 'editar', 'apagar', 'tirarDoLivro'] as $acao) {
            $this->assertFalse($this->pode($this->caio, $acao, $this->daAna));
            $this->assertSame(404, $this->recusa($this->caio, $acao, $this->daAna), $acao);
        }
    }

    public function test_o_livro_pessoal_e_so_do_dono(): void
    {
        $this->assertTrue($this->pode($this->ana, 'ver', $this->pessoal));
        $this->assertFalse($this->pode($this->bia, 'ver', $this->pessoal));
        $this->assertFalse($this->pode($this->bia, 'ver', $this->pessoalDaAna));
        $this->assertFalse($this->pode($this->bia, 'adicionarReceita', $this->pessoalDaAna));
    }

    public function test_quem_saiu_do_livro_deixa_de_ver(): void
    {
        $this->familia->membros()->detach($this->bia);

        $this->assertFalse($this->pode($this->bia, 'ver', $this->daAna));
        $this->assertFalse($this->pode($this->bia, 'ver', $this->familia));
    }

    // Editar e apagar

    public function test_so_o_autor_edita_e_apaga(): void
    {
        $this->assertTrue($this->pode($this->bia, 'editar', $this->daBia));
        $this->assertTrue($this->pode($this->bia, 'apagar', $this->daBia));
        $this->assertTrue($this->pode($this->ana, 'editar', $this->pessoal));
    }

    public function test_membro_nao_edita_nem_apaga_a_receita_dos_outros_e_recebe_403(): void
    {
        foreach (['editar', 'apagar'] as $acao) {
            $this->assertFalse($this->pode($this->bia, $acao, $this->daAna));
            $this->assertSame(403, $this->recusa($this->bia, $acao, $this->daAna), $acao);
        }
    }

    public function test_dono_do_livro_nao_edita_nem_apaga_a_receita_de_um_membro(): void
    {
        $this->assertFalse($this->pode($this->ana, 'editar', $this->daBia));
        $this->assertFalse($this->pode($this->ana, 'apagar', $this->daBia));
    }

    public function test_autor_removido_o_dono_do_livro_edita_e_apaga(): void
    {
        $this->assertTrue($this->pode($this->ana, 'editar', $this->orfa));
        $this->assertTrue($this->pode($this->ana, 'apagar', $this->orfa));
        $this->assertFalse($this->pode($this->bia, 'editar', $this->orfa));
        $this->assertFalse($this->pode($this->bia, 'apagar', $this->orfa));
    }

    public function test_autor_que_saiu_do_livro_nao_mexe_mais_na_receita(): void
    {
        $this->familia->membros()->detach($this->bia);

        $this->assertFalse($this->pode($this->bia, 'editar', $this->daBia));
        $this->assertFalse($this->pode($this->bia, 'apagar', $this->daBia));
    }

    // Tirar do livro

    public function test_dono_do_livro_tira_do_livro_a_receita_de_um_membro(): void
    {
        $this->assertTrue($this->pode($this->ana, 'tirarDoLivro', $this->daBia));
    }

    public function test_membro_nao_tira_receita_do_livro(): void
    {
        $this->assertFalse($this->pode($this->bia, 'tirarDoLivro', $this->daAna));
        $this->assertFalse($this->pode($this->bia, 'tirarDoLivro', $this->daBia));
    }

    public function test_dono_nao_tira_do_livro_a_propria_receita_nem_a_de_autor_removido(): void
    {
        // A dele, ele move; a de autor removido não tem livro pessoal para onde voltar (ele apaga).
        $this->assertFalse($this->pode($this->ana, 'tirarDoLivro', $this->daAna));
        $this->assertFalse($this->pode($this->ana, 'tirarDoLivro', $this->orfa));
    }

    public function test_ninguem_tira_receita_do_livro_pessoal(): void
    {
        $this->assertFalse($this->pode($this->ana, 'tirarDoLivro', $this->pessoal));
    }

    // Mover

    public function test_o_autor_move_para_um_livro_em_que_participa(): void
    {
        $this->assertTrue($this->pode($this->bia, 'mover', $this->daBia, $this->pessoalDaBia));
        $this->assertTrue($this->pode($this->ana, 'mover', $this->pessoal, $this->familia));
    }

    public function test_mover_para_livro_em_que_nao_participa_e_recusado(): void
    {
        $this->assertFalse($this->pode($this->bia, 'mover', $this->daBia, $this->pessoalDaAna));
    }

    public function test_so_o_autor_move_e_nao_para_o_mesmo_livro(): void
    {
        $this->assertFalse($this->pode($this->ana, 'mover', $this->daBia, $this->pessoalDaAna));
        $this->assertFalse($this->pode($this->bia, 'mover', $this->daBia, $this->familia));
        $this->assertFalse($this->pode($this->ana, 'mover', $this->orfa, $this->pessoalDaAna));
    }

    // Livros

    public function test_membros_veem_o_livro_e_adicionam_receitas(): void
    {
        foreach ([$this->ana, $this->bia] as $membro) {
            $this->assertTrue($this->pode($membro, 'ver', $this->familia));
            $this->assertTrue($this->pode($membro, 'adicionarReceita', $this->familia));
        }
        $this->assertFalse($this->pode($this->caio, 'adicionarReceita', $this->familia));
        $this->assertSame(404, $this->recusa($this->caio, 'ver', $this->familia));
    }

    // Lixeira

    public function test_quem_apagou_restaura_e_apaga_de_vez(): void
    {
        $this->daBia->delete();
        $this->orfa->delete();

        $this->assertTrue($this->pode($this->bia, 'restaurar', $this->daBia));
        $this->assertTrue($this->pode($this->bia, 'apagarDeVez', $this->daBia));
        $this->assertTrue($this->pode($this->ana, 'restaurar', $this->orfa));
        $this->assertFalse($this->pode($this->ana, 'restaurar', $this->daBia));
        $this->assertFalse($this->pode($this->caio, 'apagarDeVez', $this->daBia));
    }

    public function test_autor_que_saiu_do_livro_ainda_restaura_a_propria_receita(): void
    {
        // Ela volta para o livro pessoal dele (passo 34a).
        $this->daBia->delete();
        $this->familia->membros()->detach($this->bia);

        $this->assertTrue($this->pode($this->bia, 'restaurar', $this->daBia));
    }

    public function test_receita_fora_da_lixeira_nao_se_restaura_nem_apaga_de_vez(): void
    {
        $this->assertFalse($this->pode($this->bia, 'restaurar', $this->daBia));
        $this->assertFalse($this->pode($this->bia, 'apagarDeVez', $this->daBia));
    }

    public function test_receita_na_lixeira_nao_se_ve_nem_edita(): void
    {
        $this->daBia->delete();

        $this->assertFalse($this->pode($this->bia, 'ver', $this->daBia));
        $this->assertFalse($this->pode($this->bia, 'editar', $this->daBia));
        $this->assertSame(404, $this->recusa($this->bia, 'ver', $this->daBia));
    }
}
