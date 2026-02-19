<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail as VerifyEmailBase;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyEmail extends VerifyEmailBase
{
    protected function buildMailMessage($url)
    {
        return (new MailMessage)
            ->subject('Verifica tu dirección de correo electrónico')
            ->line('Por favor haz clic en el botón de abajo para verificar tu dirección de correo electrónico.')
            ->action('Verificar Email', $url)
            ->line('Si no creaste una cuenta, no es necesario realizar ninguna acción.');
    }

    protected function verificationUrl($notifiable)
    {
        $url = parent::verificationUrl($notifiable);
        return str_replace(config('app.url') . '/api', config('app.frontend_url'), $url);
    }
}
