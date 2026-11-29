<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Rotas da Administração: só o administrador (403 para os outros). */
class SomenteAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->e_admin, 403);

        return $next($request);
    }
}
