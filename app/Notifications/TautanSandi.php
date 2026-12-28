<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TautanSandi extends Notification
{
    public function __construct(public string $token, public bool $akunBaru = false) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $menit = config('auth.passwords.users.expire');

        return (new MailMessage)
            ->subject($this->akunBaru ? 'Buat sandi akun Helpdesk' : 'Tautan sandi baru Helpdesk')
            ->greeting("Halo {$notifiable->nama},")
            ->line($this->akunBaru
                ? 'Akun Helpdesk Anda sudah dibuat. Tekan tombol di bawah untuk membuat kata sandi.'
                : 'Kami menerima permintaan sandi baru untuk akun Anda.')
            ->action($this->akunBaru ? 'Buat sandi' : 'Ganti sandi', route('password.reset', ['token' => $this->token, 'email' => $notifiable->email]))
            ->line("Tautan ini berlaku {$menit} menit. Jika sudah lewat, tekan Lupa sandi di halaman masuk.")
            ->line('Abaikan email ini jika Anda tidak memintanya.')
            ->salutation('Helpdesk Kementerian Pekerjaan Umum');
    }
}
