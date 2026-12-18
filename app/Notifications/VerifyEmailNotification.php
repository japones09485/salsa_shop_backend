<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;

class VerifyEmailNotification extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes(Config::get('auth.verification.expire', 60)),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ]
        );

        return (new MailMessage())
            ->subject('Verifica tu correo en Supervinyl')
            ->greeting('Hola ' . $notifiable->name . ',')
            ->line('Gracias por crear tu cuenta en Supervinyl. Confirma tu correo para activarla del todo.')
            ->action('Verificar mi correo', $url)
            ->line('Este link vence en 60 minutos.')
            ->line('Si no creaste esta cuenta, podés ignorar este correo.')
            ->salutation('Saludos, el equipo de Supervinyl');
    }
}
