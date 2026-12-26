<?php

namespace App\Console\Commands;

use App\Acoes\CriarReceitaDoPedido;
use App\Jobs\LerPedido;
use App\Models\PedidoDeImportacao;
use Illuminate\Console\Command;

/**
 * Nenhum envio some (passo 56): relê o que ficou parado no meio e põe na fila o que estava guardado,
 * inclusive o que chegou antes de haver leitor para ele.
 */
class RetomarImportacoes extends Command
{
    private const TENTATIVAS = 3;

    /** Bem mais que o tempo máximo de um trabalho na fila (3 minutos). */
    private const PARADO_HA_MINUTOS = 10;

    protected $signature = 'bombocado:retomar-importacoes';

    protected $description = 'Relê os pedidos do Compartilhar que ficaram guardados ou pararam no meio';

    public function handle(CriarReceitaDoPedido $criar): int
    {
        PedidoDeImportacao::where('situacao', PedidoDeImportacao::LENDO)
            ->where('updated_at', '<', now()->subMinutes(self::PARADO_HA_MINUTOS))
            ->each(fn (PedidoDeImportacao $pedido) => $pedido->tentativas >= self::TENTATIVAS
                ? $criar->rascunho($pedido, 'O app tentou ler '.self::TENTATIVAS.' vezes e não conseguiu.')
                : $pedido->forceFill(['situacao' => PedidoDeImportacao::RECEBIDO])->save());

        // Quem já está na fila não entra de novo (ShouldBeUnique).
        PedidoDeImportacao::where('situacao', PedidoDeImportacao::RECEBIDO)
            ->whereHas('usuario', fn ($usuario) => $usuario->whereNull('bloqueado_em'))
            ->eachById(LerPedido::enviar(...));

        return self::SUCCESS;
    }
}
