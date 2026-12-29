<?php

namespace App\Ia;

use App\Consultas\ConsumoDeIa;
use App\Leitura\FalhaDeLeitura;
use App\Models\Configuracao;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

/** O único lugar que decide se uma leitura pode acontecer: teto mensal de todos, cota diária da pessoa (passo 61) e cota mensal de letra cursiva (C-128). */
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
        self::conferirTeto($limites);

        if (! RateLimiter::attempt(self::chaveDoDia($usuario), $limites->cota_diaria, fn () => true, 86_400)) {
            $usadas = $limites->cota_diaria === 1 ? 'a sua leitura' : "as {$limites->cota_diaria} leituras";
            throw new FalhaDeLeitura("Você já usou {$usadas} de hoje. Tente de novo amanhã.");
        }
    }

    /** Antes de chamar a IA da letra cursiva. Quem conta é o uso_ia: leitura sem resposta não gasta. */
    public static function conferirManuscrita(User $usuario): void
    {
        $limites = Configuracao::atual();

        if ($limites->cota_manuscritas === 0) {
            throw new FalhaDeLeitura('A leitura de letra cursiva está desligada. Dá para guardar só a foto.');
        }
        self::conferirTeto($limites);

        if (ConsumoDeIa::manuscritasDoMes($usuario) >= $limites->cota_manuscritas) {
            $usadas = $limites->cota_manuscritas === 1 ? 'a sua leitura' : "as {$limites->cota_manuscritas} leituras";
            throw new FalhaDeLeitura("Você já usou {$usadas} de letra cursiva deste mês. Dá para guardar só a foto agora ou ler de novo a partir do dia 1º.");
        }
    }

    private static function conferirTeto(Configuracao $limites): void
    {
        if (ConsumoDeIa::doMes() >= $limites->teto_mensal_microdolares) {
            throw new FalhaDeLeitura('O app chegou ao limite de leituras deste mês. Tente de novo a partir do dia 1º.');
        }
    }

    /** O dia é o de Brasília. */
    public static function chaveDoDia(User $usuario): string
    {
        return "leituras|{$usuario->id}|".now('America/Sao_Paulo')->toDateString();
    }
}
