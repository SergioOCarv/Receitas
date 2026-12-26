<?php

namespace App\Ia;

use App\Consultas\ConsumoDeIa;
use App\Leitura\FalhaDeLeitura;
use App\Models\Configuracao;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

/** O único lugar que decide se uma leitura pode acontecer: teto mensal de todos e cota diária da pessoa (passo 61). */
class Limites
{
    /** Gasta uma leitura do dia ou recusa, com o motivo. */
    public static function gastarLeitura(User $usuario): void
    {
        $limites = Configuracao::atual();

        if ($limites->cota_diaria === 0 || $limites->teto_mensal_microdolares === 0) {
            throw new FalhaDeLeitura('A leitura automática está desligada. Fale com o administrador.');
        }

        // Antes da cota: o teto estourado não gasta a leitura do dia.
        if (ConsumoDeIa::doMes() >= $limites->teto_mensal_microdolares) {
            throw new FalhaDeLeitura('O app chegou ao limite de leituras deste mês. Tente de novo a partir do dia 1º.');
        }

        if (! RateLimiter::attempt(self::chaveDoDia($usuario), $limites->cota_diaria, fn () => true, 86_400)) {
            $usadas = $limites->cota_diaria === 1 ? 'a sua leitura' : "as {$limites->cota_diaria} leituras";
            throw new FalhaDeLeitura("Você já usou {$usadas} de hoje. Tente de novo amanhã.");
        }
    }

    /** O dia é o de Brasília. */
    public static function chaveDoDia(User $usuario): string
    {
        return "leituras|{$usuario->id}|".now('America/Sao_Paulo')->toDateString();
    }
}
