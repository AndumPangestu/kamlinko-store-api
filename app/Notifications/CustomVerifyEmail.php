<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;

class CustomVerifyEmail extends Notification implements ShouldQueue
{
    use Queueable, InteractsWithQueue;

    /**
     * Create a new notification instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return [BrevoEmailChannel::class];
    }

    /**
     * Data yang akan dikirim ke channel Brevo
     */
    public function toBrevoEmail(object $notifiable): array
    {
        $verificationUrl = $this->verificationUrl($notifiable);

        return [
            'sender' => [
                'name' => config('app.name', 'BangunanXpress'),
                'email' => config('mail.from.address')
            ],
            'to' => [
                [
                    'email' => $notifiable->email,
                    'name' => $notifiable->name ?? ''
                ]
            ],
            'subject' => 'Verifikasi Email Anda',
            'htmlContent' => $this->buildEmailHtml($verificationUrl, $notifiable),
            'textContent' => $this->buildEmailText($verificationUrl, $notifiable)
        ];
    }

    protected function verificationUrl($notifiable)
    {
        $temporarySignedUrl = URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes(60),
            ['id' => $notifiable->getKey(), 'hash' => sha1($notifiable->getEmailForVerification())]
        );

        return env('FRONTEND_URL') . '/email-verification-success?verification_url=' . urlencode($temporarySignedUrl);
    }

    private function buildEmailHtml($verificationUrl, $notifiable)
    {
        $appName = config('app.name', 'BangunanXpress');
        $userName = $notifiable->name ?? 'Pengguna';

        return "
                <!DOCTYPE html>
                <html>
                <head>
                    <meta charset='utf-8'>
                    <meta name='viewport' content='width=device-width, initial-scale=1'>
                    <title>Verifikasi Email</title>
                </head>
                <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; background-color: #f4f4f4;'>
                    <div style='max-width: 600px; margin: 20px auto; background-color: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1);'>
                        <div style='background-color: #032357; padding: 30px; text-align: center;'>
                            <h1 style='color: white; margin: 0; font-size: 24px;'>{$appName}</h1>
                        </div>
                        <div style='padding: 40px 30px;'>
                            <h2 style='color: #2c3e50; margin-top: 0;'>Verifikasi Email Anda</h2>
                            <p style='margin-bottom: 20px;'>Halo <strong>{$userName}</strong>,</p>
                            <p style='margin-bottom: 30px;'>Terima kasih telah mendaftar! Klik tombol di bawah untuk memverifikasi alamat email Anda dan mengaktifkan akun Anda.</p>
                            <div style='text-align: center; margin: 40px 0;'>
                                <a href='{$verificationUrl}' 
                                style='display: inline-block; padding: 15px 30px; background-color: #032357; color: white; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 16px;'>
                                    Verifikasi Email
                                </a>
                            </div>
                            <p style='margin-bottom: 20px; font-size: 14px; color: #666;'>Atau salin dan tempel link berikut di browser Anda:</p>
                            <p style='word-break: break-all; background-color: #f8f9fa; padding: 15px; border-radius: 4px; font-family: monospace; font-size: 12px;'>{$verificationUrl}</p>
                            <div style='margin-top: 40px; padding-top: 20px; border-top: 1px solid #eee;'>
                                <p style='margin-bottom: 10px; font-size: 14px; color: #666;'>
                                    <strong>Catatan:</strong> Jika Anda tidak membuat akun di {$appName}, abaikan email ini.
                                </p>
                                <p style='margin-bottom: 0; font-size: 12px; color: #999;'>
                                    Link verifikasi ini akan kedaluwarsa dalam 60 menit demi keamanan akun Anda.
                                </p>
                            </div>
                        </div>
                        <div style='background-color: #f8f9fa; padding: 20px 30px; text-align: center; border-top: 1px solid #eee;'>
                            <p style='margin: 0; font-size: 12px; color: #666;'>
                                Email ini dikirim secara otomatis oleh sistem {$appName}. Jangan membalas email ini.
                            </p>
                        </div>
                    </div>
                </body>
                </html>
                ";
    }

    private function buildEmailText($verificationUrl, $notifiable)
    {
        $appName = config('app.name', 'BangunanXpress');
        $userName = $notifiable->name ?? 'Pengguna';

        return "VERIFIKASI EMAIL ANDA

                Halo {$userName},

                Terima kasih telah mendaftar di {$appName}! 

                Klik link di bawah untuk memverifikasi alamat email Anda:
                {$verificationUrl}

                CATATAN: Jika Anda tidak membuat akun di {$appName}, abaikan email ini.
                Link verifikasi ini akan kedaluwarsa dalam 60 menit.

                ---
                Email ini dikirim secara otomatis oleh sistem {$appName}.
                Jangan membalas email ini.";
    }




    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
