<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\LimiteDeSenha;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ConfirmablePasswordController extends Controller
{
    /**
     * Tela de confirmar a senha.
     */
    public function show(): Response
    {
        return Inertia::render('auth/ConfirmPassword');
    }

    /**
     * Confere a senha, com limite de tentativas por usuário (passo 18).
     */
    public function store(Request $request): RedirectResponse
    {
        $chave = 'confirmar-senha|'.$request->user()->id;
        LimiteDeSenha::conferir($chave, 'password');

        if (! Auth::guard('web')->validate([
            'email' => $request->user()->email,
            'password' => $request->password,
        ])) {
            LimiteDeSenha::errou($chave);

            throw ValidationException::withMessages([
                'password' => __('auth.password'),
            ]);
        }

        LimiteDeSenha::acertou($chave);
        $request->session()->put('auth.password_confirmed_at', time());

        return redirect()->intended(route('receitas.index', absolute: false));
    }
}
