<?php

namespace App\Ia;

/** Custo estimado de uma chamada, em milionésimos de dólar. Os preços ficam em config/ia.php. */
class Preco
{
    public static function microdolares(string $modelo, int $entrada, int $saida): int
    {
        $precos = config('ia.precos')[$modelo];
        // Prompt acima do limite paga o preço maior na chamada inteira, inclusive na resposta.
        $faixa = $entrada > ($precos['limite_da_entrada'] ?? PHP_INT_MAX) ? $precos['acima'] : $precos['ate'];

        // Centavos por milhão de tokens = centésimos de microdólar por token. Só inteiros, e a sobra conta 1.
        return intdiv($entrada * $faixa['entrada'] + $saida * $faixa['saida'] + 99, 100);
    }
}
