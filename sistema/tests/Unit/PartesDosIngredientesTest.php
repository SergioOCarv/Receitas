<?php

namespace Tests\Unit;

use App\Support\PartesDosIngredientes as Partes;
use PHPUnit\Framework\TestCase;

// As partes da receita ("Creme:") no formulário e no banco (C-122).
class PartesDosIngredientesTest extends TestCase
{
    public function test_a_linha_com_dois_pontos_da_nome_as_de_baixo(): void
    {
        $this->assertSame(
            ['1 pitada de sal', '[Creme] 3 gemas', '[Creme] 1 lata de leite', '[Cobertura] 3 claras'],
            Partes::doFormulario("1 pitada de sal\nCreme:\n- 3 gemas\n1 lata de leite\n\nCobertura :\n3 claras"),
        );
    }

    public function test_o_formulario_mostra_as_partes_e_salvar_de_novo_nao_muda_nada(): void
    {
        $textos = ['2 ovos', '[Creme] 3 gemas', '[Creme] 1 lata de leite', '[Cobertura] 3 claras'];
        $formulario = "2 ovos\n\nCreme:\n3 gemas\n1 lata de leite\n\nCobertura:\n3 claras";

        $this->assertSame($formulario, Partes::paraFormulario($textos));
        $this->assertSame($textos, Partes::doFormulario($formulario));
        $this->assertSame("Creme:\n3 gemas", Partes::paraFormulario(['[Creme] 3 gemas']));
        $this->assertSame('', Partes::paraFormulario([]));
    }

    public function test_o_formato_da_ia_e_o_antigo_continuam_valendo(): void
    {
        $this->assertSame(
            ['2 ovos', '1 pitada de sal', '[Massa] 1 xícara de leite', '[Massa] farinha', '[Calda] açúcar'],
            Partes::doFormulario("[Massa] 1 xícara de leite\n2 ovos\n[Calda] açúcar\n[massa] farinha\n1 pitada de sal"),
        );
    }

    public function test_titulo_geral_parte_vazia_e_dois_pontos_no_meio(): void
    {
        $this->assertSame(['3 ovos'], Partes::doFormulario("Ingredientes:\n3 ovos\nCalda:"));
        $this->assertSame(['Opcional: 1 colher de mel'], Partes::doFormulario('Opcional: 1 colher de mel'));
        $this->assertSame(['[]  sal'], Partes::doFormulario('[]  sal'));
        $this->assertSame([], Partes::doFormulario(null));
    }
}
