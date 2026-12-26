<?php

namespace App\Leitura;

/** Leitor de vídeo: a receita pode estar só no que a pessoa fala. */
interface LeitorComFala extends Leitor
{
    /**
     * O mesmo texto, com a transcrição da fala no fim.
     *
     * @throws FalhaDeLeitura
     */
    public function comFala(TextoLido $lido): TextoLido;
}
