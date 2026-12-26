<?php

namespace Tests\Feature\Admin;

use App\Models\Livro;
use App\Models\SaldoDeIa;
use App\Models\UsoDeIa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Saldo estimado da API: o valor informado pelo administrador menos o que o app gastou depois (passo 62a). */
class SaldoTest extends TestCase
{
    use RefreshDatabase;

    private User $chefe;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2027-01-31 22:30', 'America/Sao_Paulo'));
        $this->chefe = User::factory()->admin()->create();
        Livro::factory()->for($this->chefe, 'dono')->create();
    }

    private function gastar(int $custo): void
    {
        $this->travel(1)->minutes();
        UsoDeIa::create(['modelo' => 'x', 'tokens_entrada' => 1, 'tokens_saida' => 1, 'custo_microdolares' => $custo]);
        $this->travel(1)->minutes();
    }

    private function informar(mixed $saldo)
    {
        return $this->actingAs($this->chefe)->post('/admin/saldo', ['saldo' => $saldo]);
    }

    private function assertSaldo(?array $saldo): void
    {
        $this->actingAs($this->chefe)->get('/admin')->assertInertia(fn (Assert $pagina) => $pagina->where('saldo', $saldo));
    }

    public function test_sem_valor_informado_nao_ha_estimativa(): void
    {
        $this->gastar(900);
        $this->assertSaldo(null);
    }

    public function test_o_saldo_desconta_so_o_que_foi_gasto_depois_e_atravessa_o_mes(): void
    {
        $this->gastar(500_000);
        $this->informar('4,80')->assertRedirect(route('admin.painel'))->assertSessionHas('status', 'Saldo salvo.');
        $this->assertSaldo(['estimado' => 4_800_000, 'informado' => 4_800_000, 'em' => '31/01/2027']);

        $this->gastar(620_000);
        $this->travel(10)->days(); // o teto do mês recomeça, o saldo não
        $this->gastar(80_000);
        $this->assertSaldo(['estimado' => 4_100_000, 'informado' => 4_800_000, 'em' => '31/01/2027']);
    }

    public function test_um_valor_novo_recomeca_a_conta(): void
    {
        $this->informar('1');
        $this->gastar(300_000);
        $this->informar('10.50');
        $this->gastar(200_000);

        $this->assertSaldo(['estimado' => 10_300_000, 'informado' => 10_500_000, 'em' => '31/01/2027']);
        $this->assertSame(2, SaldoDeIa::count());
    }

    public function test_o_saldo_estimado_nao_fica_negativo(): void
    {
        $this->informar('0,50');
        $this->gastar(600_000);
        $this->assertSaldo(['estimado' => 0, 'informado' => 500_000, 'em' => '31/01/2027']);
    }

    /** @return array<string, array{mixed}> */
    public static function recusados(): array
    {
        return ['vazio' => [''], 'negativo' => ['-1'], 'texto' => ['dez'], 'três casas' => ['1,234'], 'grande demais' => ['10000'], 'lista' => [['1']], 'milhar' => ['1.000,00']];
    }

    #[DataProvider('recusados')]
    public function test_valor_invalido_e_recusado(mixed $saldo): void
    {
        $this->informar($saldo)->assertSessionHasErrors('saldo');
        $this->assertSame(0, SaldoDeIa::count());
    }

    public function test_so_o_administrador_informa(): void
    {
        $this->post('/admin/saldo', ['saldo' => '1'])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->post('/admin/saldo', ['saldo' => '1'])->assertForbidden();
        $this->assertSame(0, SaldoDeIa::count());
    }
}
