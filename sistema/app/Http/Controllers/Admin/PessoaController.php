<?php

namespace App\Http\Controllers\Admin;

use App\Acoes\EncerrarOutrasSessoes;
use App\Consultas\ConsumoDeIa;
use App\Http\Controllers\Controller;
use App\Jobs\LerPedido;
use App\Models\PedidoDeImportacao;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/** Quem usa o app: consumo do mês, bloquear e desbloquear (passo 62). Nunca mostra o que cada um leu. */
class PessoaController extends Controller
{
    public function index(Request $request): Response
    {
        $uso = ConsumoDeIa::porPessoa();

        return Inertia::render('admin/Pessoas', [
            'mes' => ConsumoDeIa::nomeDoMes(),
            // Parte do total do mês que não é de ninguém da lista.
            'semConta' => $uso['']['gasto'] ?? 0,
            'pessoas' => User::orderBy('name')->orderBy('id')->get()->map(fn (User $pessoa) => [
                'id' => $pessoa->id,
                'nome' => $pessoa->name,
                'email' => $pessoa->email,
                'foto' => $pessoa->foto ? Storage::disk('public')->url($pessoa->foto) : null,
                'leituras' => $uso[$pessoa->id]['leituras'] ?? 0,
                'gasto' => $uso[$pessoa->id]['gasto'] ?? 0,
                'bloqueadaEm' => $pessoa->bloqueado_em?->timezone('America/Sao_Paulo')->format('d/m/Y'),
                'eu' => $pessoa->is($request->user()),
            ])->all(),
            'status' => $request->session()->get('status'),
        ]);
    }

    /** Sai de todos os aparelhos. As receitas dela nos livros compartilhados ficam. */
    public function bloquear(Request $request, User $pessoa, EncerrarOutrasSessoes $encerrar): RedirectResponse
    {
        abort_if($pessoa->is($request->user()), 403);

        if (! $pessoa->estaBloqueado()) {
            $pessoa->forceFill(['bloqueado_em' => now()])->save();
            $encerrar->executar($pessoa);
        }

        return to_route('admin.pessoas')->with('status', "Acesso de {$pessoa->name} bloqueado.");
    }

    /** O que ela mandou e ficou guardado vai para a fila. */
    public function desbloquear(User $pessoa): RedirectResponse
    {
        $pessoa->forceFill(['bloqueado_em' => null])->save();

        PedidoDeImportacao::where('user_id', $pessoa->id)->where('situacao', PedidoDeImportacao::RECEBIDO)
            ->eachById(LerPedido::enviar(...));

        return to_route('admin.pessoas')->with('status', "Acesso de {$pessoa->name} liberado.");
    }
}
