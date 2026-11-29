<?php

namespace App\Support;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Limite de tentativas de senha (plano, regras da Fase 3): 5 erros no último minuto bloqueiam
 * por 1 minuto. A chave leva o id do usuário, ex.: "confirmar-senha|7".
 * Usado na confirmação de senha (passo 18), na troca de senha (26) e na exclusão de conta (48a).
 */
class LimiteDeSenha
{
    public const MAXIMO = 5;

    public const SEGUNDOS = 60;

    /** Lança o erro "Muitas tentativas" no campo informado, se a chave estiver bloqueada. */
    public static function conferir(string $chave, string $campo): void
    {
        if (! RateLimiter::tooManyAttempts($chave, self::MAXIMO)) {
            return;
        }

        throw ValidationException::withMessages([
            $campo => trans('auth.throttle', ['seconds' => RateLimiter::availableIn($chave)]),
        ]);
    }

    public static function errou(string $chave): void
    {
        RateLimiter::hit($chave, self::SEGUNDOS);
    }

    public static function acertou(string $chave): void
    {
        RateLimiter::clear($chave);
    }
}
