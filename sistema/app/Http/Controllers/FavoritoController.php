<?php

namespace App\Http\Controllers;

use App\Models\Receita;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** A estrela da receita (passo 35), de cada pessoa. A permissão é conferida na rota. */
class FavoritoController extends Controller
{
    public function store(Request $request, Receita $receita): RedirectResponse
    {
        // Sem duplicar se o pedido chegar duas vezes.
        $request->user()->favoritos()->syncWithoutDetaching([$receita->id]);

        return back();
    }

    public function destroy(Request $request, Receita $receita): RedirectResponse
    {
        $request->user()->favoritos()->detach($receita->id);

        return back();
    }
}
