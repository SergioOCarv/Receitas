<?php

namespace App\Support;

/** Valores digitados em dólar ("2,50" ou "2.50"), guardados em milionésimos inteiros. */
class Dolar
{
    /** Até 9999,99, sem ponto de milhar. */
    public const FORMATO = '/^\d{1,4}([.,]\d{1,2})?$/D';

    public static function microdolares(string $digitado): int
    {
        return (int) round((float) str_replace(',', '.', $digitado) * 100) * 10_000;
    }

    public static function paraCampo(int $microdolares): string
    {
        return number_format($microdolares / 1_000_000, 2, ',', '');
    }
}
