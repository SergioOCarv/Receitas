<?php

namespace App\Consultas;

use App\Models\Livro;
use App\Models\PedidoDeImportacao;
use App\Support\LinkCompartilhado;

/** O link já está no livro: numa receita (fora da lixeira) ou num pedido que ainda vai virar receita. */
class LinkNoLivro
{
    /** @param  ?PedidoDeImportacao  $menos  o pedido que está sendo lido: ele e o rascunho dele não contam como repetidos */
    public static function existe(Livro $livro, string $link, ?PedidoDeImportacao $menos = null): bool
    {
        $chave = LinkCompartilhado::chave($link);
        if (! $chave) {
            return false; // As fotos também ficam sem chave: não são o mesmo link.
        }

        return PedidoDeImportacao::where(['livro_id' => $livro->id, 'link_chave' => $chave])
            ->whereIn('situacao', PedidoDeImportacao::EM_ANDAMENTO)
            ->when($menos, fn ($pedidos) => $pedidos->whereKeyNot($menos->id))
            ->exists()
            // O link da receita pode ter sido digitado à mão: compara já limpo.
            || $livro->receitas()->whereNotNull('link_origem')
                ->when($menos, fn ($receitas) => $receitas->where(fn ($outra) => $outra->whereNull('pedido_id')->orWhereNot('pedido_id', $menos->id)))
                ->pluck('link_origem')
                ->contains(fn (string $outro) => LinkCompartilhado::chave($outro) === $chave);
    }
}
