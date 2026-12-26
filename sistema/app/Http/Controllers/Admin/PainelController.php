<?php

namespace App\Http\Controllers\Admin;

use App\Consultas\ConsumoDeIa;
use App\Http\Controllers\Controller;
use App\Models\Configuracao;
use App\Models\Convite;
use App\Models\Indicacao;
use App\Models\SaldoDeIa;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Entrada da Administração: o resumo do mês e o menu (passo 62). Valores em milionésimos de dólar. */
class PainelController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $limites = Configuracao::atual();
        $saldo = SaldoDeIa::atual();

        return Inertia::render('admin/Painel', [
            'mes' => ConsumoDeIa::nomeDoMes(),
            'gasto' => ConsumoDeIa::doMes(),
            'leituras' => ConsumoDeIa::leiturasDoMes(),
            'cota' => $limites->cota_diaria,
            'teto' => $limites->teto_mensal_microdolares,
            // Nulo até o administrador informar o saldo real pela primeira vez.
            'saldo' => $saldo ? [
                'estimado' => $saldo->estimado(),
                'informado' => $saldo->valor_microdolares,
                'em' => $saldo->informado_em->timezone('America/Sao_Paulo')->format('d/m/Y'),
            ] : null,
            'pessoas' => User::count(),
            'convites' => Convite::abertos()->count(),
            'indicacoes' => Indicacao::pendentes()->count(),
            'status' => $request->session()->get('status'),
        ]);
    }
}
