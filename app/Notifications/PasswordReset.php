<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use App\Models\User;

class PasswordReset extends Notification
{
    public function __construct(
        public string $token
    ) {}

    public function via(User $user): array
    {
        return ['mail'];
    }

    public function toMail(User $user): MailMessage
    {
        $url = \url('/akun/lupa-password/' . $this->token);

        return (new MailMessage)
            ->subject('Reset Password - Wardani Tour & Travel')
            ->greeting('Halo ' . $user->name . ',')
            ->line('Kamu menerima email ini karena ada permintaan reset password untuk akunmu.')
            ->line('Klik tombol di bawah untuk membuat password baru:')
            ->action('Reset Password', $url)
            ->line('Link ini berlaku selama 60 menit.')
            ->line('Jika kamu tidak meminta reset password, abaikan email ini.')
            ->salutation('Wardani Tour & Travel');
    }

    public function toArray(User $user): array
    {
        return [];
    }
}
