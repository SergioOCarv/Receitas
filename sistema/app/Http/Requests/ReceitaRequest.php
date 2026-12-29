<?php

namespace App\Http\Requests;

use App\Acoes\SalvarReceita;
use App\Support\LeitorDeImagem;
use App\Support\LivroDaPessoa;
use App\Support\PartesDosIngredientes;
use App\Support\Tipos;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Formulário de criar e editar receita (passos 32 e 34). A permissão fica no controlador. */
class ReceitaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:120'],
            'descricao' => ['nullable', 'string', 'max:1000'],
            'porcoes' => ['nullable', 'string', 'max:40'],
            'tempo' => ['nullable', 'string', 'max:40'],
            'ingredientes' => ['nullable', 'string', $this->linhas(100, 300, 'ingredientes', 'Cada ingrediente')],
            'passos' => ['nullable', 'string', $this->linhas(60, 2000, 'passos', 'Cada passo')],
            'tipos' => ['nullable', 'array', 'max:5'],
            'tipos.*' => ['string', 'distinct', Rule::in(array_keys(Tipos::TODOS))],
            'link_origem' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'foto' => ['nullable', ...LeitorDeImagem::regras()],
            'tirar_foto' => ['nullable', 'boolean'],
            'rascunho' => ['nullable', 'boolean'],
            'letra_cursiva' => ['nullable', 'boolean'],
            // Só na receita nova; depois, o livro muda pelo "Mover".
            ...($this->routeIs('receitas.store') ? ['livro_id' => ['nullable', ...LivroDaPessoa::regras($this->user())]] : []),
        ];
    }

    public function messages(): array
    {
        return [
            'titulo.required' => 'Informe o título.',
            'titulo.max' => 'O título pode ter no máximo 120 caracteres.',
            'descricao.max' => 'A descrição pode ter no máximo 1000 caracteres.',
            'porcoes.max' => 'Use no máximo 40 caracteres.',
            'tempo.max' => 'Use no máximo 40 caracteres.',
            'tipos.max' => 'Escolha no máximo 5 tipos.',
            'tipos.*.distinct' => 'Este tipo já foi escolhido.',
            'tipos.*.in' => 'Escolha um tipo da lista.',
            'link_origem.max' => 'O link pode ter no máximo 2048 caracteres.',
            'link_origem.url' => 'Informe um link que comece com http:// ou https://.',
            ...LeitorDeImagem::mensagens('foto'),
            ...LivroDaPessoa::mensagens('livro_id'),
        ];
    }

    /** Limite de linhas e de caracteres por linha, contando como o SalvarReceita conta. */
    private function linhas(int $maximo, int $porLinha, string $nome, string $cada): Closure
    {
        return function (string $atributo, mixed $valor, Closure $falhou) use ($maximo, $porLinha, $nome, $cada) {
            $texto = is_string($valor) ? $valor : null;
            $linhas = $atributo === 'ingredientes' ? PartesDosIngredientes::doFormulario($texto) : SalvarReceita::linhas($texto);

            if (count($linhas) > $maximo) {
                $falhou("Use no máximo {$maximo} {$nome}.");
            } elseif (max(array_map('mb_strlen', $linhas) ?: [0]) > $porLinha) {
                $falhou("{$cada} pode ter no máximo {$porLinha} caracteres.");
            }
        };
    }
}
