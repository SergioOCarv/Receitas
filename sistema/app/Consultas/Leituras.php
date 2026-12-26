<?php

namespace App\Consultas;

use App\Leitura\Leitores;
use App\Models\PedidoDeImportacao;
use App\Models\User;

/** O que a pessoa mandou pelo Compartilhar e a lista precisa contar para ela (passo 57). */
class Leituras
{
    public function __construct(private Leitores $leitores) {}

    /** Quantos envios ainda vão virar receita. O que não tem leitor não conta: o aviso ficaria aceso para sempre. */
    public function emAndamento(User $usuario): int
    {
        return PedidoDeImportacao::where('user_id', $usuario->id)
            ->whereIn('situacao', PedidoDeImportacao::EM_ANDAMENTO)
            ->pluck('link')
            ->filter(fn (?string $link) => $this->leitores->para($link) !== null)
            ->count();
    }

    /**
     * O link curto só mostra que é repetido depois de lido. Avisa uma vez só.
     *
     * @return list<string>
     */
    public function avisosDeRepetidos(User $usuario): array
    {
        $avisados = PedidoDeImportacao::where('user_id', $usuario->id)
            ->where('situacao', PedidoDeImportacao::REPETIDO)
            ->whereNull('avisado_em')
            ->update(['avisado_em' => now()]);

        return match (true) {
            $avisados === 0 => [],
            $avisados === 1 => ['Uma receita que você mandou já estava no livro.'],
            default => ["{$avisados} receitas que você mandou já estavam no livro."],
        };
    }
}
