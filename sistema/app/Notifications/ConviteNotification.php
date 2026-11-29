<?php

namespace App\Notifications;

use App\Models\Convite;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** E-mail com o link para a pessoa convidada criar a senha. */
class ConviteNotification extends Notification
{
    public function __construct(
        public string $token,
        public string $nome,
        public string $nomeDeQuemConvidou,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Você foi convidado para o Bom Bocado')
            ->greeting("Olá, {$this->nome}!")
            ->line("{$this->nomeDeQuemConvidou} convidou você para o Bom Bocado, um livro de receitas no celular.")
            ->action('Criar minha senha', route('convite.mostrar', $this->token))
            ->line('O link vale por '.Convite::DIAS_DE_VALIDADE.' dias e só pode ser usado uma vez.')
            ->line('Se você não esperava este convite, é só ignorar este e-mail.');
    }
}
