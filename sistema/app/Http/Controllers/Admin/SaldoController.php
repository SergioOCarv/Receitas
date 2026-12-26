<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SaldoDeIa;
use App\Support\Dolar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** O administrador digita o saldo real que viu na página de cobrança (passo 62a). */
class SaldoController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $dados = $request->validate(
            ['saldo' => ['required', 'string', 'regex:'.Dolar::FORMATO]],
            ['saldo.*' => 'Digite o valor em dólares, com até duas casas. Exemplo: 4,80.'],
        );

        SaldoDeIa::create(['user_id' => $request->user()->id, 'valor_microdolares' => Dolar::microdolares($dados['saldo'])]);

        return to_route('admin.painel')->with('status', 'Saldo salvo.');
    }
}
