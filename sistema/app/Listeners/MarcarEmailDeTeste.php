<?php

namespace App\Listeners;

use Illuminate\Mail\Events\MessageSending;

/**
 * Regra geral do plano: todo e-mail enviado fora da produção termina o assunto com
 * " - teste do docker", para ninguém confundir um teste com um e-mail de verdade.
 */
class MarcarEmailDeTeste
{
    public const SUFIXO = ' - teste do docker';

    public function handle(MessageSending $evento): void
    {
        if (app()->isProduction()) {
            return;
        }

        $assunto = (string) $evento->message->getSubject();

        if (! str_ends_with($assunto, self::SUFIXO)) {
            $evento->message->subject($assunto.self::SUFIXO);
        }
    }
}
