<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordResetCodeNotification extends Notification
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
            ->subject('Kode Verifikasi Reset Password SIPDIRA SPASIAL')
            ->greeting('Permintaan reset password')
            ->line('Gunakan kode berikut untuk mengatur ulang password akun SIPDIRA SPASIAL Anda:')
            ->line($this->code)
            ->line('Kode berlaku selama ' . $this->expiresInMinutes . ' menit dan hanya dapat digunakan satu kali.')
            ->line('Jika Anda tidak meminta reset password, abaikan email ini.');
    }
}
