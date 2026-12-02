<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Notifikasi reset kata sandi berbahasa Indonesia. URL tombol tetap dibentuk
 * oleh ResetPassword::createUrlUsing() sehingga mengarah ke halaman SPA.
 */
class ResetPasswordNotification extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $expire = (int) config(
            'auth.passwords.'.config('auth.defaults.passwords').'.expire',
            60,
        );

        return (new MailMessage)
            ->subject('Atur Ulang Kata Sandi Management Scholarship')
            ->greeting('Halo, '.($notifiable->name ?? 'Pengguna').'!')
            ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akun Management Scholarship Anda.')
            ->action('Atur Ulang Kata Sandi', $this->resetUrl($notifiable))
            ->line('Tautan ini hanya berlaku selama '.$expire.' menit dan hanya dapat digunakan satu kali.')
            ->line('Jika Anda tidak meminta pengaturan ulang kata sandi, abaikan email ini. Kata sandi Anda tidak akan berubah.')
            ->salutation('Salam, Management Scholarship');
    }

    public function toArray($notifiable): array
    {
        return [
            'message' => 'Permintaan reset kata sandi diterima.',
        ];
    }
}
