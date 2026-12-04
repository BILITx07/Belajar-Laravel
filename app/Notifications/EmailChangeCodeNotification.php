<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailChangeCodeNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $code,
        public readonly int $expiresInMinutes
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Kode Verifikasi Perubahan Email SIPDIRA SPASIAL')
            ->greeting('Verifikasi alamat email baru')
            ->line('Gunakan kode berikut untuk memverifikasi alamat email baru akun SIPDIRA SPASIAL Anda:')
            ->line($this->code)
            ->line('Kode berlaku selama ' . $this->expiresInMinutes . ' menit.')
            ->line('Jika Anda tidak meminta perubahan email, abaikan email ini.');
    }
}
