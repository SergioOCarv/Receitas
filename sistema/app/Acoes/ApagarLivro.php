<?php

namespace App\Acoes;

use App\Models\Livro;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Apaga um livro compartilhado. Nenhuma receita se perde (passo 44). */
class ApagarLivro
{
    public function __construct(private DevolverReceitas $devolver) {}

    public function executar(Livro $livro): void
    {
        DB::transaction(function () use ($livro) {
            $this->devolver->todasDoLivro($livro);

            // Quem tinha este livro como padrão volta ao pessoal.
            User::where('livro_padrao_id', $livro->id)->get()->each(
                fn (User $usuario) => $usuario->forceFill(['livro_padrao_id' => $usuario->livroPessoal->id])->save(),
            );

            $livro->delete(); // os membros saem em cascata
        });
    }
}
