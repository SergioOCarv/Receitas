<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * E-mail do "esqueci a senha".
 * Vai pela fila para a resposta ser igual (e igualmente rápida) com ou sem conta,
 * e cifrado porque o link fica guardado no banco até ser enviado.
 */
class RedefinirSenhaNotification extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(public string $token) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $minutos = config('auth.passwords.users.expire');
        $link = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        return (new MailMessage)
            ->subject('Criar nova senha no Bom Bocado')
            ->greeting("Olá, {$notifiable->name}!")
            ->line('Recebemos um pedido para criar uma senha nova para a sua conta.')
            ->action('Criar nova senha', $link)
            ->line("O link vale por {$minutos} minutos e só pode ser usado uma vez.")
            ->line('Se não foi você, é só ignorar este e-mail: a sua senha continua a mesma.');
    }
}
