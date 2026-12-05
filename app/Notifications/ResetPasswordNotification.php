<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    use Queueable;

    /** Traducciones del pie del correo (`lang/es.json`). */
    public $locale = 'es';

    public function __construct(
        public string $token,
        public string $username,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $expire = (int) config('auth.passwords.users.expire', 60);

        // APP_URL del .env define el host (en 205: http://192.168.20.205:8007).
        $url = route('password.reset', [
            'token' => $this->token,
            'username' => $this->username,
        ], absolute: true);

        $nombre = trim((string) ($notifiable->name ?? ''));
        $greeting = $nombre !== '' ? 'Hola, '.$nombre : 'Hola';

        return (new MailMessage)
            ->subject('Restablecer contraseña — '.config('app.name'))
            ->greeting($greeting)
            ->line('Recibimos una solicitud para restablecer la contraseña de su usuario **'.$this->username.'** en '.config('app.name').'.')
            ->action('Elegir nueva contraseña', $url)
            ->line('Este enlace caduca en '.$expire.' minutos.')
            ->line('Si usted no solicitó este cambio, puede ignorar este correo; su contraseña no se modificará.')
            ->salutation("Saludos,\n".config('app.name'));
    }
}
