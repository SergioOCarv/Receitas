<?php

namespace App\Providers;

use App\Support\EnderecoSeguro;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Links em https:// na produção (atrás do Tailscale Funnel).
        EnderecoSeguro::aplicar($this->app->environment(), (string) config('app.url'));

        $this->limitesDoEsqueciASenha();
        $this->limiteDeAdicionarPessoa();
    }

    /**
     * Adicionar pessoa ao livro: 30 tentativas por hora e por usuário. A resposta diz se o e-mail
     * tem conta; o limite impede descobrir contas testando e-mails em série.
     */
    private function limiteDeAdicionarPessoa(): void
    {
        RateLimiter::for('adicionar-pessoa', fn (Request $request) => Limit::perHour(30)
            ->by('adicionar-pessoa|'.$request->user()?->id)
            ->response(fn () => back()->withErrors(['email' => 'Muitas tentativas. Tente de novo mais tarde.'])));
    }

    /**
     * "Esqueci a senha": 6 envios por minuto e por IP, em cada um dos dois formulários.
     * O excesso volta como erro no campo de e-mail, e não como página de erro.
     */
    private function limitesDoEsqueciASenha(): void
    {
        foreach (['pedir-link', 'nova-senha'] as $nome) {
            RateLimiter::for($nome, fn (Request $request) => Limit::perMinute(6)
                ->by($request->ip())
                ->response(fn (Request $request, array $cabecalhos) => back()->withErrors([
                    'email' => trans('auth.throttle', ['seconds' => $cabecalhos['Retry-After'] ?? 60]),
                ])));
        }
    }
}
