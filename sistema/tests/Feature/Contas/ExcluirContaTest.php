<?php

namespace Tests\Feature\Contas;

use App\Acoes\CriarConta;
use App\Models\Convite;
use App\Models\Indicacao;
use App\Models\Livro;
use App\Models\PedidoDeImportacao;
use App\Models\Receita;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Excluir a própria conta (passo 48a, design 5.14): um teste por regra. A Ana é quem sai. */
class ExcluirContaTest extends TestCase
{
    use RefreshDatabase;

    private const SENHA = 'senha-bem-segura-1';

    private User $ana;

    private User $bia;

    private User $caio;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        foreach (['ana', 'bia', 'caio'] as $nome) {
            $this->{$nome} = app(CriarConta::class)->executar(ucfirst($nome), "{$nome}@example.com", self::SENHA);
        }
    }

    private function excluir(string $senha = self::SENHA): TestResponse
    {
        return $this->actingAs($this->ana->fresh())->from('/conta/excluir')->delete('/conta', ['current_password' => $senha]);
    }

    private function livroDe(User $dono, User ...$membros): Livro
    {
        $livro = Livro::factory()->compartilhado()->for($dono, 'dono')->create();
        foreach ($membros as $membro) {
            $livro->membros()->attach($membro);
            $this->travel(1)->minutes();
        }

        return $livro;
    }

    /** Com foto e miniatura no disco. */
    private function receita(Livro $livro, User $autor): Receita
    {
        $receita = Receita::factory()->for($livro)->comIngredientes()->create(['autor_id' => $autor->id]);
        $receita->forceFill(['foto' => "receitas/{$receita->id}.jpg", 'foto_miniatura' => "receitas/{$receita->id}-mini.jpg"])->save();
        Storage::disk('public')->put($receita->foto, 'x');
        Storage::disk('public')->put($receita->foto_miniatura, 'x');

        return $receita;
    }

    private function assertSumiu(Receita $receita): void
    {
        $this->assertNull(Receita::withTrashed()->find($receita->id));
        Storage::disk('public')->assertMissing([$receita->foto, $receita->foto_miniatura]);
    }

    private function assertFicou(Receita $receita, Livro $livro, ?User $autor): void
    {
        $atual = Receita::withTrashed()->findOrFail($receita->id);
        $this->assertSame($livro->id, $atual->livro_id);
        $this->assertSame($autor?->id, $atual->autor_id);
        Storage::disk('public')->assertExists([$receita->foto, $receita->foto_miniatura]);
    }

    public function test_a_conta_some_e_a_pessoa_cai_no_login_com_o_aviso(): void
    {
        $this->excluir()->assertRedirect(route('login'))->assertSessionHas('status', 'Sua conta foi excluída.');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'ana@example.com']);
        $this->get(route('receitas.index'))->assertRedirect(route('login'));
        $this->assertSame(2, User::count());
    }

    public function test_senha_errada_nao_apaga_nada(): void
    {
        $receita = $this->receita($this->ana->livroPessoal, $this->ana);

        foreach (['errada-errada', ''] as $senha) {
            $this->excluir($senha)->assertRedirect('/conta/excluir')->assertSessionHasErrors('current_password');
        }

        $this->assertAuthenticated();
        $this->assertNotNull($this->ana->fresh());
        $this->assertFicou($receita, $this->ana->livroPessoal, $this->ana);
    }

    public function test_a_sexta_tentativa_errada_no_minuto_bloqueia_mesmo_com_a_senha_certa(): void
    {
        $this->freezeTime();
        for ($i = 0; $i < 5; $i++) {
            $this->excluir('errada-errada');
        }

        $this->excluir()->assertSessionHasErrors(['current_password' => trans('auth.throttle', ['seconds' => 60])]);
        $this->assertNotNull($this->ana->fresh());
    }

    public function test_o_livro_pessoal_e_as_receitas_dele_somem_com_as_fotos(): void
    {
        $pessoal = $this->ana->livroPessoal;
        $receita = $this->receita($pessoal, $this->ana);
        $daBia = $this->receita($this->bia->livroPessoal, $this->bia);

        $this->excluir();

        $this->assertSumiu($receita);
        $this->assertNull(Livro::find($pessoal->id));
        $this->assertFicou($daBia, $this->bia->livroPessoal, $this->bia);
    }

    public function test_a_receita_no_livro_de_outro_fica_sem_autor_e_o_dono_passa_a_editar(): void
    {
        $daBia = $this->livroDe($this->bia, $this->ana, $this->caio);
        $receita = $this->receita($daBia, $this->ana);

        $this->excluir();

        $this->assertFicou($receita, $daBia, null);
        $this->actingAs($this->bia)->get(route('receitas.edit', $receita))->assertOk();
        $this->actingAs($this->caio)->get(route('receitas.edit', $receita))->assertForbidden();
        $this->assertFalse(DB::table('livro_membros')->where('user_id', $this->ana->id)->exists());
    }

    public function test_o_livro_dela_passa_ao_membro_mais_antigo_e_nada_dos_outros_se_perde(): void
    {
        $familia = $this->livroDe($this->ana, $this->caio, $this->bia); // o Caio entrou antes
        $daAna = $this->receita($familia, $this->ana);
        $daBia = $this->receita($familia, $this->bia);
        $daBiaNaLixeira = $this->receita($familia, $this->bia);
        $daBiaNaLixeira->delete();

        $this->excluir();

        $familia = $familia->fresh();
        $this->assertSame($this->caio->id, $familia->dono_id);
        $this->assertSame([$this->bia->id], $familia->membros()->pluck('users.id')->all());
        $this->assertFicou($daAna, $familia, null);
        $this->assertFicou($daBia, $familia, $this->bia);
        $this->assertFicou($daBiaNaLixeira, $familia, $this->bia);
        $this->actingAs($this->caio)->get(route('receitas.edit', $daAna))->assertOk();
    }

    public function test_o_livro_dela_sem_membros_e_apagado_com_as_receitas(): void
    {
        $sozinha = $this->livroDe($this->ana);
        $receita = $this->receita($sozinha, $this->ana);
        $semAutor = $this->receita($sozinha, $this->ana);
        $semAutor->forceFill(['autor_id' => null])->save();

        $this->excluir();

        $this->assertNull(Livro::find($sozinha->id));
        $this->assertSumiu($receita);
        $this->assertSumiu($semAutor);
    }

    public function test_as_receitas_dela_na_lixeira_saem_de_vez_de_qualquer_livro(): void
    {
        $noPessoal = $this->receita($this->ana->livroPessoal, $this->ana);
        $noDaBia = $this->receita($this->livroDe($this->bia, $this->ana), $this->ana);
        $noDela = $this->receita($this->livroDe($this->ana, $this->bia), $this->ana);
        foreach ([$noPessoal, $noDaBia, $noDela] as $receita) {
            $receita->delete();
        }

        $this->excluir();

        foreach ([$noPessoal, $noDaBia, $noDela] as $receita) {
            $this->assertSumiu($receita);
        }
    }

    public function test_os_favoritos_e_a_foto_do_perfil_somem(): void
    {
        $receita = $this->receita($this->livroDe($this->bia, $this->ana), $this->bia);
        $this->ana->favoritos()->attach($receita);
        $this->bia->favoritos()->attach($receita);
        Storage::disk('public')->put('perfis/ana.jpg', 'x');
        $this->ana->forceFill(['foto' => 'perfis/ana.jpg'])->save();

        $this->excluir();

        $this->assertSame([$this->bia->id], $receita->favoritadaPor()->pluck('users.id')->all());
        Storage::disk('public')->assertMissing('perfis/ana.jpg');
    }

    public function test_as_sessoes_dela_acabam_e_as_dos_outros_ficam(): void
    {
        foreach (['celular' => $this->ana, 'notebook' => $this->ana, 'da-bia' => $this->bia] as $id => $dono) {
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $dono->id, 'payload' => '', 'last_activity' => time()]);
        }

        $this->excluir();

        $this->assertSame(['da-bia'], DB::table('sessions')->whereNotNull('user_id')->pluck('id')->all());
    }

    public function test_o_nome_e_o_email_dela_nao_ficam_nos_convites_nem_no_esqueci_a_senha(): void
    {
        $this->bia->forceFill(['e_admin' => true])->save();
        Convite::factory()->create(['email' => 'ana@example.com', 'convidado_por_id' => $this->bia->id, 'usado_em' => now()]);
        $outro = Convite::factory()->create(['email' => 'davi@example.com', 'convidado_por_id' => $this->bia->id]);
        DB::table('password_reset_tokens')->insert(['email' => 'ana@example.com', 'token' => 'x', 'created_at' => now()]);

        $this->excluir();

        $this->assertSame([$outro->id], Convite::pluck('id')->all());
        $this->assertSame(0, DB::table('password_reset_tokens')->count());
    }

    public function test_as_indicacoes_dela_e_as_que_tem_o_email_dela_somem(): void
    {
        Indicacao::factory()->for($this->ana, 'indicadoPor')->create();
        Indicacao::factory()->create(['email' => 'ana@example.com', 'situacao' => Indicacao::CONVIDADA]);
        $outra = Indicacao::factory()->for($this->bia, 'indicadoPor')->create();

        $this->excluir()->assertSessionHasNoErrors();

        $this->assertSame([$outra->id], Indicacao::pluck('id')->all());
    }

    public function test_o_unico_administrador_nao_se_exclui(): void
    {
        $this->ana->forceFill(['e_admin' => true])->save();
        // Administrador bloqueado não conta: ele não consegue entrar.
        $this->bia->forceFill(['e_admin' => true, 'bloqueado_em' => now()])->save();

        $this->actingAs($this->ana->fresh())->get('/conta/excluir')->assertInertia(fn (Assert $tela) => $tela->where('unicoAdmin', true));
        $this->excluir()->assertForbidden();

        $this->assertNotNull($this->ana->fresh());
    }

    public function test_administrador_com_outro_administrador_se_exclui_e_os_convites_ficam_com_o_outro(): void
    {
        foreach ([$this->ana, $this->bia] as $admin) {
            $admin->forceFill(['e_admin' => true])->save();
        }
        $convite = Convite::factory()->create(['email' => 'davi@example.com', 'convidado_por_id' => $this->ana->id]);

        $this->excluir()->assertRedirect(route('login'));

        $this->assertNull($this->ana->fresh());
        $this->assertSame($this->bia->id, $convite->fresh()->convidado_por_id);
    }

    public function test_a_tela_abre_e_visitante_vai_para_o_login(): void
    {
        $this->get('/conta/excluir')->assertRedirect(route('login'));
        $this->delete('/conta')->assertRedirect(route('login'));

        $this->actingAs($this->ana)->get('/conta/excluir')
            ->assertInertia(fn (Assert $tela) => $tela->component('conta/Excluir', false)->where('unicoAdmin', false));
    }

    public function test_os_pedidos_de_importacao_e_as_fotos_das_paginas_somem(): void
    {
        Storage::fake('local');
        foreach ([$this->ana, $this->bia] as $pessoa) {
            $this->actingAs($pessoa)->post('/importacoes', [
                'envio' => (string) Str::uuid(),
                'fotos' => [UploadedFile::fake()->image('pagina.jpg')],
            ])->assertSessionHasNoErrors();
        }
        [$dela, $daBia] = PedidoDeImportacao::with('paginas')->orderBy('id')->get()->map(fn ($p) => $p->paginas[0]->arquivo);

        $this->excluir()->assertRedirect();

        $this->assertSame([$this->bia->id], PedidoDeImportacao::pluck('user_id')->all());
        Storage::disk('local')->assertMissing($dela);
        Storage::disk('local')->assertExists($daBia);
    }
}
