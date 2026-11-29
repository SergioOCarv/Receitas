<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** E-mail do comando bombocado:email-teste: confere o envio e o visual dos e-mails (passo 20). */
class EmailDeTesteNotification extends Notification
{
    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Teste de e-mail do Bom Bocado')
            ->line('Este é um e-mail de teste do Bom Bocado.')
            ->line('Se ele chegou na caixa de entrada (e não no spam), o envio está funcionando.')
            ->action('Abrir o Bom Bocado', url('/'));
    }
}
