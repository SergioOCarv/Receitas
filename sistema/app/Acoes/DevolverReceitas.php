<?php

namespace App\Acoes;

use App\Models\Livro;
use App\Models\Receita;
use App\Models\User;

/**
 * Devolve receitas de um livro compartilhado ao livro pessoal de quem as criou. Usada ao
 * apagar um livro (passo 44) e, depois, ao remover um membro (45) e excluir a conta (48a).
 * Quem chama abre a transação.
 */
class DevolverReceitas
{
    /** As receitas da pessoa naquele livro, inclusive as da lixeira. */
    public function doAutor(Livro $livro, User $autor): void
    {
        Receita::withTrashed()
            ->where('livro_id', $livro->id)
            ->where('autor_id', $autor->id)
            ->update(['livro_id' => $autor->livroPessoal->id]);
    }

    /** Todas: cada uma vai para o pessoal do autor; sem autor, para o pessoal do dono (P53). */
    public function todasDoLivro(Livro $livro): void
    {
        $autores = Receita::withTrashed()->where('livro_id', $livro->id)->whereNotNull('autor_id')->distinct()->pluck('autor_id');

        User::whereKey($autores)->get()->each(fn (User $autor) => $this->doAutor($livro, $autor));

        Receita::withTrashed()
            ->where('livro_id', $livro->id)
            ->whereNull('autor_id')
            ->update(['livro_id' => $livro->dono->livroPessoal->id]);
    }
}
