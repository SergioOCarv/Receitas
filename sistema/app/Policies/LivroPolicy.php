<?php

namespace App\Policies;

use App\Models\Livro;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** Quem participa de um livro (o dono ou um membro) vê o livro e adiciona receitas nele. */
class LivroPolicy
{
    public function ver(User $usuario, Livro $livro): Response
    {
        // 404: para quem não participa, o livro "não existe".
        return $livro->temMembro($usuario) ? Response::allow() : Response::denyAsNotFound();
    }

    public function adicionarReceita(User $usuario, Livro $livro): bool
    {
        return $livro->temMembro($usuario);
    }
}
