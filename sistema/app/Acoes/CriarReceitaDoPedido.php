<?php

namespace App\Acoes;

use App\Ia\ReceitaExtraida;
use App\Models\PedidoDeImportacao;
use App\Models\Receita;
use Illuminate\Support\Facades\DB;

/** Termina um pedido de importação: grava a receita, ou o rascunho com o motivo (passo 56). */
class CriarReceitaDoPedido
{
    public function __construct(private SalvarReceita $salvar, private SalvarFotoReceita $salvarFoto) {}

    /** @param  ?array{foto: string, miniatura: string}  $capa  do SalvarFotoReceita::preparar */
    public function pronta(PedidoDeImportacao $pedido, ReceitaExtraida $extraida, ?array $capa): void
    {
        $this->gravar($pedido, PedidoDeImportacao::PRONTO, null, $extraida->dados(), $capa, $extraida->idioma);
    }

    /** @param  ?array{foto: string, miniatura: string}  $capa */
    public function rascunho(PedidoDeImportacao $pedido, string $motivo, ?array $capa = null): void
    {
        $this->gravar($pedido, PedidoDeImportacao::RASCUNHO, $motivo, ['titulo' => $pedido->nomeProvisorio()], $capa);
    }

    private function gravar(PedidoDeImportacao $pedido, string $situacao, ?string $motivo, array $dados, ?array $capa, ?string $idioma = null): void
    {
        $receita = DB::transaction(function () use ($pedido, $situacao, $motivo, $dados, $idioma) {
            // A leitura demora: nesse tempo a pessoa pode ter excluído a conta ou saído do livro.
            $atual = PedidoDeImportacao::whereKey($pedido->id)->where('situacao', PedidoDeImportacao::LENDO)->lockForUpdate()->first();
            if (! $atual) {
                return null;
            }

            $receita = new Receita;
            $receita->forceFill([
                'livro_id' => $atual->destino()->id,
                'autor_id' => $atual->user_id,
                'pedido_id' => $atual->id,
                'situacao' => $situacao === PedidoDeImportacao::PRONTO ? Receita::PRONTA : Receita::RASCUNHO,
                'motivo_rascunho' => $motivo,
                'idioma_original' => $idioma,
            ]);
            $this->salvar->executar($receita, [...$dados, 'link_origem' => $atual->link]);

            $atual->forceFill(['situacao' => $situacao, 'motivo' => $motivo])->save();

            return $receita;
        });

        if ($receita && $capa) {
            $this->salvarFoto->gravar($receita, $capa);
        }
    }
}
