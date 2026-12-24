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

    public function renomear(User $usuario, Livro $livro): Response
    {
        return $this->doDono($usuario, $livro);
    }

    public function apagar(User $usuario, Livro $livro): Response
    {
        return $this->doDono($usuario, $livro);
    }

    public function gerenciarMembros(User $usuario, Livro $livro): Response
    {
        return $this->doDono($usuario, $livro);
    }

    /** Só um membro. O dono não sai do próprio livro: ele apaga. */
    public function sair(User $usuario, Livro $livro): Response
    {
        if (! $livro->temMembro($usuario)) {
            return Response::denyAsNotFound();
        }

        return (int) $livro->dono_id === (int) $usuario->id ? Response::deny() : Response::allow();
    }

    /** Só o dono, e nunca no livro pessoal. Quem não participa recebe 404; quem participa, 403. */
    private function doDono(User $usuario, Livro $livro): Response
    {
        if (! $livro->temMembro($usuario)) {
            return Response::denyAsNotFound();
        }

        return (int) $livro->dono_id === (int) $usuario->id && ! $livro->e_pessoal ? Response::allow() : Response::deny();
    }
}
