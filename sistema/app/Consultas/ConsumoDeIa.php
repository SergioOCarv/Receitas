<?php

namespace App\Consultas;

use App\Models\UsoDeIa;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;

/** Quanto a IA foi usada, em milionésimos de dólar (estimado) e em leituras. O mês é o de Brasília. */
class ConsumoDeIa
{
    /**
     * Uma leitura pode ter duas chamadas; o registro antigo, sem código, conta como uma. Sem coalesce(leitura, id):
     * o MariaDB não mistura uuid com número (o SQLite dos testes aceita).
     */
    private const LEITURAS = 'count(distinct leitura) + count(*) - count(leitura)';

    public static function doMes(): int
    {
        return (int) self::noMes()->sum('custo_microdolares');
    }

    public static function desde(DateTimeInterface $quando): int
    {
        return (int) UsoDeIa::where('criado_em', '>=', $quando)->sum('custo_microdolares');
    }

    public static function leiturasDoMes(): int
    {
        return (int) self::noMes()->selectRaw(self::LEITURAS.' as leituras')->value('leituras');
    }

    /** Leituras de letra cursiva da pessoa neste mês (C-128). */
    public static function manuscritasDoMes(User $usuario): int
    {
        return (int) self::noMes()->where('user_id', $usuario->id)->where('modelo', config('ia.modelo_da_manuscrita'))
            ->selectRaw(self::LEITURAS.' as leituras')->value('leituras');
    }

    /** @return array<int|string, array{leituras: int, gasto: int}> por pessoa; a chave '' junta as contas excluídas */
    public static function porPessoa(): array
    {
        return self::noMes()->groupBy('user_id')
            ->selectRaw('user_id, '.self::LEITURAS.' as leituras, sum(custo_microdolares) as gasto')
            ->get()
            ->mapWithKeys(fn (UsoDeIa $uso) => [(string) $uso->user_id => ['leituras' => (int) $uso->leituras, 'gasto' => (int) $uso->gasto]])
            ->all();
    }

    /** "janeiro" */
    public static function nomeDoMes(): string
    {
        return now('America/Sao_Paulo')->locale('pt_BR')->isoFormat('MMMM');
    }

    private static function noMes(): Builder
    {
        $inicio = now('America/Sao_Paulo')->startOfMonth();

        return UsoDeIa::where('criado_em', '>=', $inicio->copy()->utc())->where('criado_em', '<', $inicio->copy()->addMonth()->utc());
    }
}
