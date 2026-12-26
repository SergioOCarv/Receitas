<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Livro escolhido no formulário ou no endereço: só vale um de que a pessoa participa (passo 47). */
final class LivroDaPessoa
{
    /** @return list<mixed> */
    public static function regras(User $usuario): array
    {
        return ['bail', 'integer', Rule::in($usuario->livrosQueParticipa()->pluck('id'))];
    }

    /**
     * O `?livro=`, se for um dos livros da pessoa.
     *
     * @param  list<array{id: int, nome: string}>  $livros
     */
    public static function doEndereco(Request $request, array $livros): ?int
    {
        $livro = $request->query('livro');

        return collect($livros)->pluck('id')->first(fn (int $id) => is_string($livro) && $livro === (string) $id);
    }

    /** @return array<string, string> */
    public static function mensagens(string $campo): array
    {
        return array_fill_keys(["{$campo}.required", "{$campo}.integer", "{$campo}.in"], 'Escolha um dos seus livros.');
    }
}
