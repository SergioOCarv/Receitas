<?php

namespace App\Providers;

use Anthropic\Client;
use App\Ia\ExtratorClaude;
use App\Ia\ExtratorDeReceita;
use App\Support\EnderecoSeguro;
use GuzzleHttp\Client as Guzzle;
use App\Support\LugarDeAcesso;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ExtratorDeReceita::class, function () {
            // Sem chave, o SDK procuraria outra credencial na máquina: aqui, fica sem cliente.
            $cliente = fn (int $segundos, int $repeticoes) => config('ia.chave') ? new Client(apiKey: config('ia.chave'), requestOptions: [
                // O tempo máximo só vale no cliente HTTP; o SDK não o aplica.
                'transporter' => new Guzzle(['timeout' => $segundos, 'connect_timeout' => 10, 'http_errors' => false]),
                'maxRetries' => $repeticoes,
            ]) : null;

            return new ExtratorClaude($cliente(config('ia.segundos'), 1), config('ia.modelo'), $cliente(config('ia.segundos_da_manuscrita'), 0));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Links em https:// na produção (atrás do Tailscale Funnel).
        EnderecoSeguro::aplicar($this->app->environment(), (string) config('app.url'));

        // Nome digitado por alguém não vira link nem imagem nos e-mails.
        Markdown::withSecuredEncoding();

        $this->limitesDoEsqueciASenha();
        $this->limiteDeAdicionarPessoa();
        $this->limiteDeEnvios();
    }

    /** Links e fotos para ler: 60 por hora e por pessoa. As fotos ficam no disco até a leitura (passo 73). */
    private function limiteDeEnvios(): void
    {
        RateLimiter::for('enviar-receita', fn (Request $request) => Limit::perHour(60)
            ->by('enviar-receita|'.$request->user()?->id)
            ->response(fn () => back()->withErrors([
                'link' => 'Você mandou muitas receitas em pouco tempo. Tente de novo mais tarde.',
            ])));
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
                ->by(LugarDeAcesso::de($request))
                ->response(fn (Request $request, array $cabecalhos) => back()->withErrors([
                    'email' => trans('auth.throttle', ['seconds' => $cabecalhos['Retry-After'] ?? 60]),
                ])));
        }
    }
}
