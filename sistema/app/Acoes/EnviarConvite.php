<?php

namespace App\Acoes;

use App\Models\Convite;
use App\Models\Indicacao;
use App\Models\User;
use App\Notifications\ConviteNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Grava o convite e manda o e-mail. Se o envio falhar, nada é gravado:
 * não fica convite "enviado" que ninguém recebeu, e no reenvio o link antigo continua valendo.
 */
class EnviarConvite
{
    public function executar(string $nome, string $email, User $admin): Convite
    {
        return DB::transaction(function () use ($nome, $email, $admin) {
            $nome = trim($nome);
            $email = Str::lower(trim($email));

            // Um convite vencido do mesmo e-mail sai da lista: o novo o substitui.
            Convite::abertos()->where('email', $email)->update(['cancelado_em' => now()]);

            $convite = new Convite(['nome' => $nome, 'email' => $email, 'convidado_por_id' => $admin->id]);

            return $this->enviar($convite, $admin);
        });
    }

    /** Link e prazo novos no mesmo convite; o link antigo deixa de valer. */
    public function reenviar(Convite $convite, User $admin): Convite
    {
        return DB::transaction(fn () => $this->enviar($convite, $admin));
    }

    private function enviar(Convite $convite, User $admin): Convite
    {
        $token = Str::random(64);

        $convite->fill([
            'token_hash' => Convite::hashDo($token),
            'expira_em' => now()->addDays(Convite::DIAS_DE_VALIDADE),
        ])->save();

        // Quem recebe um convite, por qualquer caminho, sai das indicações pendentes.
        Indicacao::pendentes()->where('email', $convite->email)->update(['situacao' => Indicacao::CONVIDADA]);

        Notification::route('mail', $convite->email)
            ->notifyNow(new ConviteNotification($token, $convite->nome, $admin->name));

        return $convite;
    }
}
