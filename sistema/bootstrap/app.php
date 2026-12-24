<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RecusarBloqueado;
use App\Http\Middleware\SomenteAdmin;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Produção: o Tailscale Funnel entrega pelo portão da rede do Docker (172.x) e põe o IP de quem
        // acessa em X-Forwarded-For. Só confia no cabeçalho vindo do notebook e das redes do Docker
        // (a porta 8095 só escuta em 127.0.0.1). Sem isso, todos teriam o mesmo IP e o limite de
        // tentativas de login bloquearia todo mundo junto.
        // Só o IP e o https: um X-Forwarded-Host forjado mudaria o endereço dos links (ex.: nova senha).
        $middleware->trustProxies(
            at: ['127.0.0.1', '172.16.0.0/12', '192.168.0.0/16'],
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO,
        );
        // Fora do ambiente local, só aceita o endereço do APP_URL (o do Funnel).
        $middleware->trustHosts();

        // O Compartilhar do Android não manda o token. Essa rota só redireciona, não grava nada.
        $middleware->validateCsrfTokens(except: ['compartilhar']);

        $middleware->alias(['admin' => SomenteAdmin::class]);

        // Quem já entrou e abre uma tela só de visitante (login, convite) vai para a lista.
        $middleware->redirectUsersTo(fn () => route('receitas.index'));

        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            // Depois do Inertia, para o redirecionamento de um envio sair como 303.
            RecusarBloqueado::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
