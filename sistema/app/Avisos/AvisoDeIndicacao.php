<?php

namespace App\Avisos;

use App\Models\Indicacao;
use App\Support\UmaLinha;

/** Avisa o administrador de uma indicação (passo 63a). Texto aprovado pelo Sergio em 2026-12-26. */
class AvisoDeIndicacao
{
    public function __construct(private readonly CaixaDeAvisos $caixa) {}

    public function gravar(Indicacao $indicacao): void
    {
        $quem = UmaLinha::de($indicacao->indicadoPor->name);

        $this->caixa->gravar("indicacao-{$indicacao->id}", "Bom Bocado: {$quem} indicou uma pessoa", implode("\n", [
            "{$quem} indicou uma pessoa para usar o Bom Bocado.",
            '',
            '- Nome: '.UmaLinha::de($indicacao->nome),
            '- E-mail: '.UmaLinha::de($indicacao->email),
            '',
            'Para convidar ou recusar, abra os convites na Administração: '.route('admin.convites.index'),
        ]));
    }
}
