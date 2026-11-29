<?php

namespace App\Acoes;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Cria um usuário já com o livro pessoal, que é o livro padrão no começo. */
class CriarConta
{
    /**
     * Sem senha (null), a conta nasce com uma senha aleatória que ninguém conhece:
     * a pessoa define a dela pelo "Esqueci a senha".
     */
    public function executar(string $nome, string $email, ?string $senha): User
    {
        return DB::transaction(function () use ($nome, $email, $senha) {
            $usuario = User::create([
                'name' => trim($nome),
                'email' => Str::lower(trim($email)),
                'password' => $senha ?? Str::random(64),
            ]);

            $livro = $usuario->livros()->create(['nome' => 'Meu livro', 'e_pessoal' => true]);

            $usuario->forceFill([
                'livro_padrao_id' => $livro->id,
                'email_verified_at' => now(),
            ])->save();

            return $usuario;
        });
    }
}
