<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Opções do usuário, abertas pela bolinha do topo (design 5.2). */
class ContaController extends Controller
{
    public function opcoes(Request $request): Response
    {
        return Inertia::render('conta/Opcoes', [
            'status' => $request->session()->get('status'),
        ]);
    }

    /** Só o nome (P45). O e-mail não muda por aqui: a conta nasce por convite. */
    public function atualizarNome(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'name' => ['required', 'string', 'max:80'],
        ]);

        $request->user()->update($dados);

        return to_route('conta')->with('status', 'Nome salvo.');
    }
}
