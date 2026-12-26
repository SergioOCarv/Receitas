<?php

namespace App\Support;

use Illuminate\Support\Str;

/** Texto digitado por alguém, numa linha só e sem caracteres de controle: não muda a forma de um e-mail. */
class UmaLinha
{
    public static function de(string $texto): string
    {
        return Str::squish(preg_replace('/[\p{Cc}\p{Zl}\p{Zp}]+/u', ' ', $texto) ?? '');
    }
}
