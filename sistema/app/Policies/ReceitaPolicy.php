<?php

namespace App\Policies;

use App\Models\Livro;
use App\Models\Receita;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Regras das receitas (design 5.2). A tabela legível, com o teste de cada regra,
 * fica em docs/permissoes.md.
 *
 * Quem não participa do livro recebe 404: o app não confirma que a receita existe.
 * Quem participa, mas não pode a ação, recebe 403. Ser administrador não dá acesso
 * às receitas dos outros.
 */
class ReceitaPolicy
{
    public function ver(User $usuario, Receita $receita): Response
    {
        return $this->participa($usuario, $receita) ? Response::allow() : Response::denyAsNotFound();
    }

    public function favoritar(User $usuario, Receita $receita): Response
    {
        return $this->ver($usuario, $receita);
    }

    /** O autor; se o autor excluiu a conta ("autor removido"), o dono do livro. */
    public function editar(User $usuario, Receita $receita): Response
    {
        if (! $this->participa($usuario, $receita)) {
            return Response::denyAsNotFound();
        }

        return $this->responde($usuario, $receita) ? Response::allow() : Response::denyWithStatus(403);
    }

    /** Ver a foto da página de que ela foi lida e tocar em "Conferi" (P58). */
    public function conferir(User $usuario, Receita $receita): Response
    {
        return $this->editar($usuario, $receita);
    }

    /** A foto da receita em letra cursiva é de todos do livro; no rascunho, só de quem edita (C-125). */
    public function verOriginal(User $usuario, Receita $receita): Response
    {
        return $receita->situacao === Receita::PRONTA ? $this->ver($usuario, $receita) : $this->editar($usuario, $receita);
    }

    public function apagar(User $usuario, Receita $receita): Response
    {
        return $this->editar($usuario, $receita);
    }

    /**
     * O dono de um livro compartilhado tira a receita de um membro, que volta para o
     * livro pessoal do autor. A dele mesmo ele move; a de autor removido não tem para
     * onde voltar (ele apaga).
     */
    public function tirarDoLivro(User $usuario, Receita $receita): Response
    {
        if (! $this->participa($usuario, $receita)) {
            return Response::denyAsNotFound();
        }

        $pode = ! $receita->livro->e_pessoal
            && $this->mesmaPessoa($receita->livro->dono_id, $usuario)
            && $receita->autor_id !== null
            && ! $this->mesmaPessoa($receita->autor_id, $usuario);

        return $pode ? Response::allow() : Response::denyWithStatus(403);
    }

    /** Só o autor, para outro livro de que ele participa. */
    public function mover(User $usuario, Receita $receita, Livro $destino): bool
    {
        return ! $receita->trashed()
            && $this->mesmaPessoa($receita->autor_id, $usuario)
            && $receita->livro->temMembro($usuario)
            && $destino->isNot($receita->livro)
            && $destino->temMembro($usuario);
    }

    /** Quem vê a receita copia para qualquer livro de que participa, inclusive o mesmo (P55). */
    public function copiar(User $usuario, Receita $receita, Livro $destino): bool
    {
        return $this->participa($usuario, $receita) && $destino->temMembro($usuario);
    }

    /**
     * Lixeira (passo 34a): quem podia apagar. Não exige participar do livro ainda:
     * o autor que saiu recupera a receita no livro pessoal dele.
     */
    public function restaurar(User $usuario, Receita $receita): Response
    {
        if ($receita->trashed() && $this->responde($usuario, $receita)) {
            return Response::allow();
        }

        return $receita->livro->temMembro($usuario) ? Response::denyWithStatus(403) : Response::denyAsNotFound();
    }

    public function apagarDeVez(User $usuario, Receita $receita): Response
    {
        return $this->restaurar($usuario, $receita);
    }

    /** Participa do livro, e a receita não está na lixeira. */
    private function participa(User $usuario, Receita $receita): bool
    {
        return ! $receita->trashed() && $receita->livro->temMembro($usuario);
    }

    /** Quem responde pela receita: o autor, ou o dono do livro quando não há autor. */
    private function responde(User $usuario, Receita $receita): bool
    {
        if ($receita->autor_id === null) {
            return $this->mesmaPessoa($receita->livro->dono_id, $usuario);
        }

        return $this->mesmaPessoa($receita->autor_id, $usuario);
    }

    private function mesmaPessoa(int|string|null $id, User $usuario): bool
    {
        return $id !== null && (int) $id === (int) $usuario->id;
    }
}
