<?php

namespace App\Leitura;

/** Tira de um link o texto em que a receita pode estar. Quem monta a receita é a IA. */
interface Leitor
{
    /** @throws FalhaDeLeitura */
    public function ler(string $link): TextoLido;
}
