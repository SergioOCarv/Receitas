<?php

namespace App\Http\Controllers;

use App\Avisos\AvisoDeIndicacao;
use App\Models\Convite;
use App\Models\Indicacao;
use App\Models\User;
use App\Support\UmaLinha;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Indicar alguém para usar o app (passo 63a, design 5.15). */
class IndicacaoController extends Controller
{
    private const POR_DIA = 5;

    /** O nome vai para o e-mail do convite: nada de link nem de endereço de site. */
    private const LINK_OU_SIMBOLO = '/[<>\[\]\/\\\\@]|[\p{L}\p{N}-]\.\p{L}{2,}/u';

    public function create(): Response
    {
        return Inertia::render('conta/Indicar');
    }

    /** A resposta é sempre a mesma: o app não revela quem já tem conta, convite ou indicação. */
    public function store(Request $request, AvisoDeIndicacao $aviso): RedirectResponse
    {
        // Texto que não é texto (uma lista) segue como veio, para a validação recusar.
        $request->merge(array_map(fn ($valor) => is_string($valor) ? UmaLinha::de($valor) : $valor, $request->only('nome', 'email')));
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:80', 'not_regex:'.self::LINK_OU_SIMBOLO],
            'email' => ['required', 'string', 'email', 'max:255'],
        ], ['nome.not_regex' => 'Escreva só o nome da pessoa, sem links nem símbolos.']);

        $dados['email'] = Str::lower($dados['email']);

        $this->contar($request->user());

        if (! $this->repetido($dados['email'])) {
            $aviso->gravar(Indicacao::create([
                'indicado_por_id' => $request->user()->id,
                'nome' => $dados['nome'],
                'email' => $dados['email'],
            ]));
        }

        return to_route('conta')->with('status', 'Indicação enviada. O administrador vai analisar.');
    }

    /** Conta também as repetidas, que não são gravadas: senão, o limite diria quem já tem conta. */
    private function contar(User $usuario): void
    {
        $hoje = now('America/Sao_Paulo')->toDateString();

        if (RateLimiter::hit("indicar|{$usuario->id}|{$hoje}", 86400) > self::POR_DIA) {
            throw ValidationException::withMessages([
                'email' => 'Você já fez '.self::POR_DIA.' indicações hoje. Tente de novo amanhã.',
            ]);
        }
    }

    private function repetido(string $email): bool
    {
        return User::where('email', $email)->exists()
            || Convite::pendentes()->where('email', $email)->exists()
            || Indicacao::pendentes()->where('email', $email)->exists();
    }
}
