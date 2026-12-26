<?php

namespace App\Http\Controllers\Admin;

use App\Acoes\EnviarConvite;
use App\Http\Controllers\Controller;
use App\Models\Indicacao;
use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Convidar ou recusar quem foi indicado (passo 63a). A lista fica na tela de convites. */
class IndicacaoController extends Controller
{
    use EnviaConvites;

    /** O EnviarConvite dá a indicação por convidada. */
    public function convidar(Request $request, int $indicacao, EnviarConvite $enviar): RedirectResponse
    {
        return $this->responder($indicacao, function (Indicacao $indicacao) use ($request, $enviar) {
            if (User::where('email', $indicacao->email)->exists()) {
                throw ValidationException::withMessages(['envio' => 'Já existe uma conta com este e-mail.']);
            }

            $this->comEnvio(fn () => $enviar->executar($indicacao->nome, $indicacao->email, $request->user()));

            return "Convite enviado para {$indicacao->email}.";
        });
    }

    /** Ninguém é avisado. */
    public function recusar(int $indicacao): RedirectResponse
    {
        return $this->responder($indicacao, function (Indicacao $indicacao) {
            $indicacao->update(['situacao' => Indicacao::RECUSADA]);

            return "Indicação de {$indicacao->nome} recusada.";
        });
    }

    /** A trava na linha impede que dois toques mandem dois convites. */
    private function responder(int $id, Closure $acao): RedirectResponse
    {
        $status = DB::transaction(function () use ($id, $acao) {
            $indicacao = Indicacao::pendentes()->lockForUpdate()->find($id);

            return $indicacao ? $acao($indicacao) : 'Esta indicação já foi respondida.';
        });

        return to_route('admin.convites.index')->with('status', $status);
    }
}
