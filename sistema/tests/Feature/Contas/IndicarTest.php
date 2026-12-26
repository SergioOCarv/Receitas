<?php

namespace Tests\Feature\Contas;

use App\Models\Convite;
use App\Models\Indicacao;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Indicar alguém (passo 63a, design 5.15): a Ana indica, e o administrador é avisado. */
class IndicarTest extends TestCase
{
    use RefreshDatabase;

    private const RESPOSTA = 'Indicação enviada. O administrador vai analisar.';

    private User $ana;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->travelTo(Carbon::parse('2027-01-15 12:00', 'America/Sao_Paulo'));
        $this->ana = User::factory()->create(['name' => 'Ana', 'email' => 'ana@example.com']);
    }

    private function indicar(string $nome = 'Elisa', string $email = 'elisa@example.com', ?User $quem = null): TestResponse
    {
        return $this->actingAs($quem ?? $this->ana)->from('/conta/indicar')->post('/conta/indicar', ['nome' => $nome, 'email' => $email]);
    }

    private function deuCerto(TestResponse $resposta): void
    {
        $resposta->assertSessionHasNoErrors()->assertRedirect(route('conta'))->assertSessionHas('status', self::RESPOSTA);
    }

    /** @return list<string> */
    private function avisos(): array
    {
        return array_map(fn (string $arquivo) => Storage::disk('local')->get($arquivo), Storage::disk('local')->files('avisos'));
    }

    public function test_a_tela_abre_e_visitante_vai_para_o_login(): void
    {
        $this->get('/conta/indicar')->assertRedirect(route('login'));
        $this->post('/conta/indicar')->assertRedirect(route('login'));
        $this->actingAs($this->ana)->get('/conta/indicar')->assertOk()->assertInertia(fn (Assert $p) => $p->component('conta/Indicar'));
    }

    public function test_indicar_grava_e_avisa_o_administrador(): void
    {
        $this->deuCerto($this->indicar('  Elisa ', ' Elisa@Example.com '));

        $indicacao = Indicacao::sole();
        $this->assertSame(['Elisa', 'elisa@example.com', 'pendente', $this->ana->id], [$indicacao->nome, $indicacao->email, $indicacao->situacao, $indicacao->indicado_por_id]);
        $this->assertSame([
            "Bom Bocado: Ana indicou uma pessoa - teste do docker\n\nAna indicou uma pessoa para usar o Bom Bocado.\n\n"
            ."- Nome: Elisa\n- E-mail: elisa@example.com\n\n"
            .'Para convidar ou recusar, abra os convites na Administração: '.route('admin.convites.index')."\n",
        ], $this->avisos());
    }

    /** O app não revela quem já usa: a resposta é a mesma, mas nada é gravado. */
    #[DataProvider('repetidos')]
    public function test_repetido_responde_igual_e_nao_grava(callable $antes): void
    {
        $antes();
        $quantas = Indicacao::count();

        $this->deuCerto($this->indicar(email: 'ELISA@example.com'));

        $this->assertSame($quantas, Indicacao::count());
        $this->assertSame([], $this->avisos());
    }

    /** @return array<string, array{callable}> */
    public static function repetidos(): array
    {
        return [
            'já tem conta' => [fn () => User::factory()->create(['email' => 'elisa@example.com'])],
            'convite pendente' => [fn () => Convite::factory()->create(['email' => 'elisa@example.com'])],
            'indicação pendente' => [fn () => Indicacao::factory()->create(['email' => 'elisa@example.com'])],
        ];
    }

    public function test_convite_vencido_ou_indicacao_recusada_nao_impedem(): void
    {
        Convite::factory()->vencido()->create(['email' => 'elisa@example.com']);
        Indicacao::factory()->create(['email' => 'elisa@example.com', 'situacao' => Indicacao::RECUSADA]);

        $this->deuCerto($this->indicar());

        $this->assertSame(1, Indicacao::pendentes()->count());
    }

    public function test_sao_5_por_dia_de_brasilia_para_cada_pessoa(): void
    {
        foreach (range(1, 5) as $n) {
            $this->deuCerto($this->indicar(email: "p{$n}@example.com"));
        }

        $this->indicar(email: 'p6@example.com')->assertRedirect('/conta/indicar')
            ->assertSessionHasErrors(['email' => 'Você já fez 5 indicações hoje. Tente de novo amanhã.']);
        $this->assertSame(5, Indicacao::count());

        $this->deuCerto($this->indicar(email: 'p6@example.com', quem: User::factory()->create()));

        $this->travelTo(Carbon::parse('2027-01-15 23:59', 'America/Sao_Paulo'));
        $this->indicar(email: 'p7@example.com')->assertSessionHasErrors('email');
        $this->travelTo(Carbon::parse('2027-01-16 00:01', 'America/Sao_Paulo'));
        $this->deuCerto($this->indicar(email: 'p7@example.com'));
    }

    /** Se só as gravadas contassem, o limite diria quem já tem conta. */
    public function test_o_repetido_tambem_conta_no_limite(): void
    {
        foreach (range(1, 5) as $n) {
            $this->deuCerto($this->indicar(email: 'ana@example.com'));
        }

        $this->indicar()->assertSessionHasErrors('email');
        $this->assertSame(0, Indicacao::count());
    }

    public function test_dados_invalidos_sao_recusados_sem_gastar_o_limite(): void
    {
        foreach (range(1, 6) as $n) {
            $this->indicar('', 'nao-e-email')->assertSessionHasErrors(['nome' => 'Informe o nome.', 'email' => 'Informe um e-mail válido.']);
        }
        $this->indicar(str_repeat('a', 81))->assertSessionHasErrors('nome');
        $this->indicar("\x07")->assertSessionHasErrors(['nome' => 'Informe o nome.']);
        $this->post('/conta/indicar', ['nome' => ['x'], 'email' => ['x']])->assertSessionHasErrors(['nome', 'email']);

        $this->deuCerto($this->indicar());
    }

    /** O nome vai para o e-mail do convite, e muitos programas de e-mail transformam endereço em link. */
    public function test_nome_com_link_ou_simbolo_e_recusado(): void
    {
        foreach (['Veja golpe.example', 'https://golpe', '[Elisa](x)', '<b>Elisa</b>', 'elisa@golpe'] as $nome) {
            $this->indicar($nome)->assertSessionHasErrors(['nome' => 'Escreva só o nome da pessoa, sem links nem símbolos.']);
        }
        $this->assertSame(0, Indicacao::count());

        foreach (["Joana D'Arc", 'Dr. José-Luís', 'Elisa (tia)', 'Ana M. Souza'] as $n => $nome) {
            $this->deuCerto($this->indicar($nome, "p{$n}@example.com"));
        }
        $this->assertSame(4, Indicacao::count());
    }

    public function test_quebra_de_linha_nos_nomes_nao_muda_o_email_do_aviso(): void
    {
        $this->ana->forceFill(['name' => "Ana\nCc: x@example.com"])->save();

        $this->deuCerto($this->indicar("Elisa\r\n\r\n- Telefone:\u{2028}123\x07"));

        $this->assertSame('Elisa - Telefone: 123', Indicacao::sole()->nome);
        $linhas = explode("\n", $this->avisos()[0]);
        $this->assertSame('Bom Bocado: Ana Cc: x@example.com indicou uma pessoa - teste do docker', $linhas[0]);
        $this->assertSame('- Nome: Elisa - Telefone: 123', $linhas[4]);
        $this->assertSame('- E-mail: elisa@example.com', $linhas[5]);
        $this->assertCount(9, $linhas);
    }
}
