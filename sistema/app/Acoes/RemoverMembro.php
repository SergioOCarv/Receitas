<?php

namespace App\Acoes;

use App\Models\Livro;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Tira a pessoa do livro, pelo "Remover" do dono ou pelo "Sair do livro" dela (passo 45). */
class RemoverMembro
{
    public function __construct(private DevolverReceitas $devolver) {}

    public function executar(Livro $livro, User $membro): void
    {
        DB::transaction(function () use ($livro, $membro) {
            $livro->membros()->detach($membro);
            $this->devolver->doAutor($livro, $membro);

            // Só mexe no padrão se ele era este livro.
            if ((int) $membro->livro_padrao_id === (int) $livro->id) {
                $membro->forceFill(['livro_padrao_id' => $membro->livroPessoal->id])->save();
            }
        });
    }
}
