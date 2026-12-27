<?php

namespace App\Support;

/** Lê resources/textos/perguntas-frequentes.md; o formato está explicado no alto do arquivo. */
final class PerguntasFrequentes
{
    private const BOTAO_INDICAR = '[botão: indicar]';

    /** @return list<array{pergunta: string, resposta: list<string>, indicar: bool}> */
    public static function todas(): array
    {
        $texto = str_replace("\r\n", "\n", file_get_contents(resource_path('textos/perguntas-frequentes.md')));
        $blocos = preg_split('/^## /m', $texto);
        array_shift($blocos); // a explicação do formato

        return array_map(function (string $bloco) {
            $partes = array_map(trim(...), preg_split('/\n\s*\n/', trim($bloco)));
            $pergunta = array_shift($partes);

            return [
                'pergunta' => $pergunta,
                'resposta' => array_values(array_diff($partes, [self::BOTAO_INDICAR])),
                'indicar' => in_array(self::BOTAO_INDICAR, $partes, true),
            ];
        }, $blocos);
    }
}
