<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Quem foi bloqueado sai do app na próxima requisição, mesmo já estando logado. */
class RecusarBloqueado
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->estaBloqueado()) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', User::MENSAGEM_BLOQUEADA);
        }

        return $next($request);
    }
}
