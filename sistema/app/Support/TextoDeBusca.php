<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Deixa um texto no formato da busca: minúsculas, sem acento e com um espaço só entre
 * as palavras. Assim "acucar" acha "Açúcar". A busca da Fase 5 usa a mesma função
 * no que a pessoa digita.
 */
final class TextoDeBusca
{
    public static function normalizar(string $texto): string
    {
        $simples = Str::lower(Str::ascii($texto));

        return trim(preg_replace('/\s+/', ' ', $simples));
    }
}
