<?php

namespace App\Http\Controllers\Auth;

use App\Acoes\EncerrarOutrasSessoes;
use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class NewPasswordController extends Controller
{
    /**
     * Tela aberta pelo link do e-mail.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('auth/ResetPassword', [
            'email' => (string) $request->query('email', ''),
            'token' => $request->route('token'),
        ]);
    }

    /**
     * Grava a senha nova. O link vale uma vez só.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $situacao = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($usuario) use ($request) {
                // O "lembrar" antigo deixa de valer junto com a senha.
                $usuario->forceFill([
                    'password' => Hash::make($request->password),
                    'remember_token' => Str::random(60),
                ])->save();

                // Decisão do Sergio (2026-11-29): trocar a senha desconecta todos os aparelhos.
                app(EncerrarOutrasSessoes::class)->executar($usuario);

                event(new PasswordReset($usuario));
            }
        );

        if ($situacao === Password::PasswordReset) {
            return to_route('login')->with('status', trans($situacao));
        }

        throw ValidationException::withMessages(['email' => trans($situacao)]);
    }
}
