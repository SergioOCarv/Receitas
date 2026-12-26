<?php

namespace App\Http\Controllers;

use App\Models\PaginaDoPedido;
use App\Models\Receita;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Conferir a receita lida de uma foto (P58, passo 56b). A permissão está na rota. */
class ConferenciaController extends Controller
{
    /** A foto é privada: só sai por aqui, e o celular não a guarda. */
    public function pagina(Receita $receita, PaginaDoPedido $pagina): StreamedResponse
    {
        abort_unless($receita->pedido_id !== null && (int) $pagina->pedido_id === (int) $receita->pedido_id && $pagina->pronta(), 404);

        $disco = Storage::disk('local');
        abort_unless($disco->exists($pagina->arquivo), 404);

        return $disco->response($pagina->arquivo, null, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** "Conferi": o aviso some, e as fotos também, se nenhuma outra receita do envio precisar delas. */
    public function conferir(Receita $receita): RedirectResponse
    {
        $receita->forceFill(['a_conferir' => false, 'duvidas' => null])->save();
        $receita->pedido?->apagarPaginasSemUso();

        return to_route('receitas.show', $receita)->with('status', 'Receita conferida.');
    }
}
