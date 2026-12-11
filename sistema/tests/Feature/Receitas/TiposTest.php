<?php

namespace Tests\Feature\Receitas;

use App\Models\Tipo;
use App\Support\Tipos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TiposTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_migracao_grava_os_18_tipos_na_ordem_dos_filtros(): void
    {
        $tipos = Tipo::orderBy('ordem')->get();

        $this->assertCount(18, $tipos);
        $this->assertSame(array_keys(Tipos::TODOS), $tipos->pluck('slug')->all());
        $this->assertSame(array_values(Tipos::TODOS), $tipos->pluck('nome')->all());
        $this->assertSame('Café da manhã', Tipo::where('slug', 'cafe-da-manha')->value('nome'));
    }

    public function test_a_lista_da_tela_e_a_mesma_do_servidor(): void
    {
        $codigo = file_get_contents(resource_path('js/lib/tipos.ts'));
        preg_match_all("/slug: '([^']+)', nome: '([^']+)'/", $codigo, $achados);

        $this->assertSame(array_keys(Tipos::TODOS), $achados[1], 'Os slugs do tipos.ts diferem do Tipos.php');
        $this->assertSame(array_values(Tipos::TODOS), $achados[2], 'Os nomes do tipos.ts diferem do Tipos.php');
    }
}
