<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Configuracao;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Cota diária e teto mensal da IA (passo 62). Quem aplica é o App\Ia\Limites. */
class LimiteController extends Controller
{
    public function edit(): Response
    {
        $limites = Configuracao::atual();

        return Inertia::render('admin/Limites', [
            'cota' => $limites->cota_diaria,
            'teto' => number_format($limites->teto_mensal_microdolares / 1_000_000, 2, ',', ''),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $teto = 'Digite um valor de 0 a 100, com até duas casas. Exemplo: 2,00.';
        $dados = $request->validate([
            'cota_diaria' => ['required', 'integer', 'between:0,500'],
            'teto_mensal' => ['required', 'string', 'regex:/^(\d{1,2}([.,]\d{1,2})?|100([.,]0{1,2})?)$/D'],
        ], [
            'cota_diaria.*' => 'Digite um número inteiro de 0 a 500.',
            'teto_mensal.*' => $teto,
        ]);

        Configuracao::atual()->fill([
            'cota_diaria' => $dados['cota_diaria'],
            'teto_mensal_microdolares' => (int) round((float) str_replace(',', '.', $dados['teto_mensal']) * 100) * 10_000,
        ])->save();

        return to_route('admin.painel')->with('status', 'Limites salvos.');
    }
}
