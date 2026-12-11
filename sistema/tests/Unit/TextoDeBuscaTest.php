<?php

namespace Tests\Unit;

use App\Support\TextoDeBusca;
use PHPUnit\Framework\TestCase;

class TextoDeBuscaTest extends TestCase
{
    public function test_tira_acentos_maiusculas_e_espacos_repetidos(): void
    {
        $this->assertSame('acucar mascavo', TextoDeBusca::normalizar('  Açúcar   MASCAVO '));
    }

    public function test_cedilha_e_til_viram_letras_simples(): void
    {
        $this->assertSame('pao de queijo com maca', TextoDeBusca::normalizar('Pão de queijo com maçã'));
    }

    public function test_quebras_de_linha_e_tabulacao_viram_um_espaco(): void
    {
        $this->assertSame('2 xicaras de farinha', TextoDeBusca::normalizar("2\txícaras\nde  farinha"));
    }
}
