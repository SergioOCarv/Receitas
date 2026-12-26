<?php

namespace App\Http\Controllers\Admin;

use App\Acoes\EnviarConvite;
use App\Http\Controllers\Controller;
use App\Models\Convite;
use App\Models\Indicacao;
use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ConviteController extends Controller
{
    use EnviaConvites;

    private const FUSO = 'America/Sao_Paulo';

    private const TEM_CONTA = 'Já existe uma conta com este e-mail.';

    /** Indicações pendentes (63a) e convites pendentes e vencidos (P46). */
    public function index(Request $request): Response
    {
        return Inertia::render('admin/Convites', [
            'indicacoes' => Indicacao::pendentes()->with('indicadoPor:id,name')->oldest('id')->get()->map(fn (Indicacao $i) => [
                'id' => $i->id,
                'nome' => $i->nome,
                'email' => $i->email,
                'por' => $i->indicadoPor->name,
            ]),
            'convites' => Convite::abertos()->latest()->latest('id')->get()->map(fn (Convite $c) => [
                'id' => $c->id,
                'nome' => $c->nome,
                'email' => $c->email,
                'situacao' => $c->situacao(),
                'validade' => $c->expira_em?->timezone(self::FUSO)->format('d/m/Y \à\s H:i'),
            ]),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(Request $request, EnviarConvite $enviar): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'email', 'max:255',
                function (string $campo, string $email, Closure $recusar) {
                    if (User::where('email', $email)->exists()) {
                        $recusar(self::TEM_CONTA);
                    } elseif (Convite::pendentes()->where('email', $email)->exists()) {
                        $recusar('Já existe um convite pendente para este e-mail. Use "Reenviar" na lista.');
                    }
                },
            ],
        ]);

        $this->comEnvio(fn () => $enviar->executar($dados['nome'], $dados['email'], $request->user()));

        return to_route('admin.convites.index')->with('status', "Convite enviado para {$dados['email']}.");
    }

    public function reenviar(Request $request, Convite $convite, EnviarConvite $enviar): RedirectResponse
    {
        $this->exigirAberto($convite);

        if (User::where('email', $convite->email)->exists()) {
            throw ValidationException::withMessages(['envio' => self::TEM_CONTA]);
        }

        $this->comEnvio(fn () => $enviar->reenviar($convite, $request->user()));

        return to_route('admin.convites.index')->with('status', "Convite reenviado para {$convite->email}.");
    }

    public function destroy(Convite $convite): RedirectResponse
    {
        $this->exigirAberto($convite);

        $convite->update(['cancelado_em' => now()]);

        return to_route('admin.convites.index')->with('status', "Convite de {$convite->nome} cancelado.");
    }

    /** Aceito ou cancelado não se reenvia nem se cancela. */
    private function exigirAberto(Convite $convite): void
    {
        abort_if(in_array($convite->situacao(), ['aceito', 'cancelado'], true), 404);
    }
}
