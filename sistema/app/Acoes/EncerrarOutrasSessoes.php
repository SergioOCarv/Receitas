<?php

namespace App\Acoes;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Faz o usuário sair de todos os outros aparelhos (passo 26): apaga as sessões dele no banco
 * (exceto a atual, se houver) e troca o token do "lembrar", que mantinha o login nos aparelhos.
 */
class EncerrarOutrasSessoes
{
    public function executar(User $usuario, ?string $sessaoAtual = null): void
    {
        $consulta = DB::table(config('session.table', 'sessions'))->where('user_id', $usuario->getKey());

        if ($sessaoAtual !== null) {
            $consulta->where('id', '!=', $sessaoAtual);
        }

        $consulta->delete();

        $usuario->forceFill(['remember_token' => Str::random(60)])->save();
    }
}
