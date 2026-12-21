<?php

namespace App\Http\Requests;

use App\Models\Livro;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/** Criar e renomear livro compartilhado (passo 44). A permissão fica na rota. */
class LivroRequest extends FormRequest
{
    private const MAXIMO_DE_LIVROS = 20;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['nome' => ['bail', 'required', 'string', 'max:60', $this->nomeLivre(...), $this->dentroDoLimite(...)]];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'Informe o nome do livro.',
            'nome.max' => 'O nome pode ter no máximo 60 caracteres.',
        ];
    }

    /**
     * Sem repetir entre os livros do mesmo dono. A comparação ignora maiúsculas e é feita
     * aqui porque o SQLite dos testes e o MariaDB comparam de jeitos diferentes.
     */
    private function nomeLivre(string $atributo, mixed $valor, Closure $falhou): void
    {
        $repetido = $this->user()->livros()
            ->when($this->livro(), fn ($livros, Livro $livro) => $livros->whereKeyNot($livro->id))
            ->pluck('nome')
            ->contains(fn (string $nome) => Str::lower($nome) === Str::lower($valor));

        if ($repetido) {
            $falhou('Você já tem um livro com esse nome.');
        }
    }

    /** O limite só vale ao criar. */
    private function dentroDoLimite(string $atributo, mixed $valor, Closure $falhou): void
    {
        if (! $this->livro() && $this->user()->livros()->where('e_pessoal', false)->count() >= self::MAXIMO_DE_LIVROS) {
            $falhou('Você já tem '.self::MAXIMO_DE_LIVROS.' livros compartilhados.');
        }
    }

    /** O livro que está sendo renomeado; nulo ao criar. */
    private function livro(): ?Livro
    {
        return $this->route('livro');
    }
}
