<?php

namespace App\Http\Requests;

use App\Support\LeitorDeImagem;
use App\Support\LinkCompartilhado;
use App\Support\LivroDaPessoa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** O que o celular manda depois do Compartilhar (passo 50) ou do "Fotografar receita" (56a): textos com um link ou até 4 fotos. */
class ImportacaoRequest extends FormRequest
{
    public const MAXIMO_DE_FOTOS = 4;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'envio' => ['required', 'uuid'],
            'titulo' => ['nullable', 'string'],
            'texto' => ['nullable', 'string'],
            'link' => ['nullable', 'string'],
            // Só o "Fotografar receita" manda; o Compartilhar vai para o livro de destino.
            'livro_id' => ['nullable', ...LivroDaPessoa::regras($this->user())],
            'fotos' => ['nullable', 'array', 'max:'.self::MAXIMO_DE_FOTOS],
            'fotos.*' => LeitorDeImagem::regras(),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'fotos.max' => 'Mande até '.self::MAXIMO_DE_FOTOS.' fotos da mesma receita por vez.',
            ...LeitorDeImagem::mensagens('fotos.*'),
            ...LivroDaPessoa::mensagens('livro_id'),
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validador) {
            if ($validador->errors()->isEmpty() && ! $this->linkLimpo() && ! $this->file('fotos')) {
                $validador->errors()->add('link', 'Não achei um link nem uma foto no que você compartilhou.');
            }
        }];
    }

    /** O Android costuma pôr o link no texto, e não no campo de link. */
    public function linkLimpo(): ?string
    {
        return LinkCompartilhado::extrair($this->input('link'), $this->input('texto'), $this->input('titulo'));
    }
}
