<?php

namespace App\Http\Controllers;

use App\Acoes\CriarConta;
use App\Models\Convite;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/** Link do e-mail de convite: a pessoa cria a senha e já entra no app (design 5.1). */
class AceitarConviteController extends Controller
{
    /** Link que não vale: a mesma tela, sem dizer o motivo. */
    public function mostrar(string $token): Response
    {
        $convite = $this->valido(Convite::porToken($token));

        return Inertia::render('auth/AceitarConvite', [
            'convite' => $convite ? ['nome' => $convite->nome, 'email' => $convite->email, 'token' => $token] : null,
        ]);
    }

    public function aceitar(Request $request, string $token, CriarConta $criar): RedirectResponse
    {
        if (! $this->valido(Convite::porToken($token))) {
            return to_route('convite.mostrar', $token);
        }

        $dados = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        // A conta nasce na mesma transação que gasta o convite. A trava na linha impede
        // que dois envios do mesmo link criem a conta duas vezes.
        $usuario = DB::transaction(function () use ($token, $dados, $criar) {
            $convite = $this->valido(
                Convite::where('token_hash', Convite::hashDo($token))->lockForUpdate()->first()
            );

            if (! $convite) {
                return null;
            }

            // O e-mail é sempre o do convite, nunca o que vier no formulário.
            $usuario = $criar->executar($dados['name'], $convite->email, $dados['password']);
            $convite->update(['usado_em' => now()]);

            return $usuario;
        });

        if (! $usuario) {
            return to_route('convite.mostrar', $token);
        }

        Auth::login($usuario, remember: true); // P44: o app sempre lembra.
        $request->session()->regenerate();

        return redirect()->route('receitas.index');
    }

    /** O convite, só se estiver pendente e o e-mail ainda não tiver conta. */
    private function valido(?Convite $convite): ?Convite
    {
        if (! $convite || $convite->situacao() !== 'pendente') {
            return null;
        }

        return User::where('email', $convite->email)->exists() ? null : $convite;
    }
}
