<?php

namespace App\Ia;

use App\Leitura\FalhaDeLeitura;

/** Monta a receita a partir do que um leitor achou. */
interface ExtratorDeReceita
{
    /** @throws FalhaDeLeitura com o motivo para o rascunho */
    public function doTexto(string $texto): ReceitaExtraida;

    /**
     * @param  list<string>  $paginas  os JPEG das páginas, já preparados pelo PrepararPagina
     *
     * @throws FalhaDeLeitura
     */
    public function dasPaginas(array $paginas): LeituraDePaginas;
}
