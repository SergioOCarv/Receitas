<?php

namespace App\Http\Controllers\Admin;

use Closure;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/** O que as telas de convite e de indicação têm em comum ao mandar o e-mail. */
trait EnviaConvites
{
    /** Falha do servidor de e-mail vira aviso na tela, e o erro vai para o log. */
    private function comEnvio(Closure $acao): void
    {
        try {
            $acao();
        } catch (TransportExceptionInterface $erro) {
            report($erro);

            throw ValidationException::withMessages(['envio' => 'Não consegui enviar o e-mail. Tente de novo daqui a pouco.']);
        }
    }
}
