<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Validation\Rule;

/** Validação de um livro escolhido no formulário: só vale um de que a pessoa participa (passo 47). */
final class LivroDaPessoa
{
    /** @return list<mixed> */
    public static function regras(User $usuario): array
    {
        return ['bail', 'integer', Rule::in($usuario->livrosQueParticipa()->pluck('id'))];
    }

    /** @return array<string, string> */
    public static function mensagens(string $campo): array
    {
        return array_fill_keys(["{$campo}.required", "{$campo}.integer", "{$campo}.in"], 'Escolha um dos seus livros.');
    }
}
