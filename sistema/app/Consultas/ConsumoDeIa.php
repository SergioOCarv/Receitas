<?php

namespace App\Consultas;

use App\Models\UsoDeIa;

/** Quanto a IA custou, em milionésimos de dólar (estimado). O mês é o de Brasília. */
class ConsumoDeIa
{
    public static function doMes(): int
    {
        $inicio = now('America/Sao_Paulo')->startOfMonth();

        return (int) UsoDeIa::where('criado_em', '>=', $inicio->copy()->utc())
            ->where('criado_em', '<', $inicio->copy()->addMonth()->utc())
            ->sum('custo_microdolares');
    }
}
