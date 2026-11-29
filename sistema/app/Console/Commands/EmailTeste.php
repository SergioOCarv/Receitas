<?php

namespace App\Console\Commands;

use App\Notifications\EmailDeTesteNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

/** Manda um e-mail de teste pelo Gmail do app (passo 20). */
class EmailTeste extends Command
{
    protected $signature = 'bombocado:email-teste {para : endereço que vai receber o teste}';

    protected $description = 'Manda um e-mail de teste do Bom Bocado';

    public function handle(): int
    {
        $para = (string) $this->argument('para');

        if (! filter_var($para, FILTER_VALIDATE_EMAIL)) {
            $this->error('E-mail inválido: '.$para);

            return self::FAILURE;
        }

        Notification::route('mail', $para)->notifyNow(new EmailDeTesteNotification);

        $this->info('E-mail enviado para '.$para.'. Confira a caixa de entrada e o spam.');

        return self::SUCCESS;
    }
}
