<?php

namespace Tests\Unit;

use App\Acoes\SalvarReceita;
use PHPUnit\Framework\TestCase;

// Como o texto "um por linha" vira ingredientes e passos (passo 32).
class LinhasDaReceitaTest extends TestCase
{
    public function test_tira_linhas_vazias_e_marcadores(): void
    {
        $texto = "- farinha\n\n• açúcar\r\n* sal\n1. Misture\n2) Asse\n  10. Sirva  ";

        $this->assertSame(['farinha', 'açúcar', 'sal', 'Misture', 'Asse', 'Sirva'], SalvarReceita::linhas($texto));
    }

    public function test_numeros_que_fazem_parte_do_ingrediente_ficam(): void
    {
        $texto = "2 ovos\n1.5 kg de farinha\n2 - 3 colheres de óleo\n1/2 xícara de leite\n200g de chocolate";

        $this->assertSame(
            ['2 ovos', '1.5 kg de farinha', '2 - 3 colheres de óleo', '1/2 xícara de leite', '200g de chocolate'],
            SalvarReceita::linhas($texto),
        );
    }

    public function test_texto_vazio_nao_tem_linhas(): void
    {
        $this->assertSame([], SalvarReceita::linhas(null));
        $this->assertSame([], SalvarReceita::linhas("  \n\n "));
    }
}
