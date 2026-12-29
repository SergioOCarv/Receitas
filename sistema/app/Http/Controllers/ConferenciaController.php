<?php

namespace App\Http\Controllers;

use App\Models\FotoOriginal;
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

        return $this->foto($pagina->arquivo);
    }

    /** A foto da receita em letra cursiva (C-125). */
    public function original(Receita $receita, FotoOriginal $foto): StreamedResponse
    {
        abort_unless((int) $foto->receita_id === (int) $receita->id, 404);

        return $this->foto($foto->arquivo);
    }

    private function foto(string $arquivo): StreamedResponse
    {
        $disco = Storage::disk('local');
        abort_unless($disco->exists($arquivo), 404);

        return $disco->response($arquivo, null, [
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
