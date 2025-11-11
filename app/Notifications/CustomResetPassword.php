<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;

class CustomResetPassword extends Notification implements ShouldQueue
{
    use Queueable, InteractsWithQueue;


    public $token;
    /**
     * Create a new notification instance.
     */
    public function __construct($token)
    {
        $this->token = $token;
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
     * Get the mail representation of the notification.
     */
    public function toBrevoEmail(object $notifiable): array
    {
        $resetUrl = $this->resetUrl($notifiable);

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
            'subject' => 'Permintaan Reset Password Anda',
            'htmlContent' => $this->buildEmailHtml($resetUrl, $notifiable),
            'textContent' => $this->buildEmailText($resetUrl, $notifiable)
        ];
    }

    protected function resetUrl($notifiable)
    {
        return env('FRONTEND_URL') . '/forgot-password?token=' . $this->token . '&email=' . urlencode($notifiable->getEmailForPasswordReset());
    }

    private function buildEmailHtml($resetUrl, $notifiable)
    {
        $appName = config('app.name', 'BangunanXpress');
        $userName = $notifiable->name ?? 'Pengguna';

        return "
                <!DOCTYPE html>
                <html>
                <head>
                    <meta charset='utf-8'>
                    <meta name='viewport' content='width=device-width, initial-scale=1'>
                    <title>Reset Password</title>
                </head>
                <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; background-color: #f4f4f4;'>
                    <div style='max-width: 600px; margin: 20px auto; background-color: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1);'>
                        <div style='background-color: #032357; padding: 30px; text-align: center;'>
                            <h1 style='color: white; margin: 0; font-size: 24px;'>{$appName}</h1>
                        </div>
                        <div style='padding: 40px 30px;'>
                            <h2 style='color: #2c3e50; margin-top: 0;'>Reset Password</h2>
                            <p style='margin-bottom: 20px;'>Halo <strong>{$userName}</strong>,</p>
                            <p style='margin-bottom: 30px;'>Kami menerima permintaan untuk mengatur ulang password Anda. Klik tombol di bawah ini untuk melanjutkan proses reset password:</p>
                            <div style='text-align: center; margin: 40px 0;'>
                                <a href='{$resetUrl}' 
                                style='display: inline-block; padding: 15px 30px; background-color: #032357; color: white; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 16px;'>
                                    Reset Password
                                </a>
                            </div>
                            <p style='margin-bottom: 20px; font-size: 14px; color: #666;'>Atau salin dan tempel link berikut di browser Anda:</p>
                            <p style='word-break: break-all; background-color: #f8f9fa; padding: 15px; border-radius: 4px; font-family: monospace; font-size: 12px;'>{$resetUrl}</p>
                            <div style='margin-top: 40px; padding-top: 20px; border-top: 1px solid #eee;'>
                                <p style='margin-bottom: 10px; font-size: 14px; color: #666;'>
                                    <strong>Catatan:</strong> Jika Anda tidak meminta reset password, abaikan email ini.
                                </p>
                                <p style='margin-bottom: 0; font-size: 12px; color: #999;'>
                                    Link reset ini hanya berlaku selama 60 menit demi keamanan akun Anda.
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

    private function buildEmailText($resetUrl, $notifiable)
    {
        $appName = config('app.name', 'BangunanXpress');
        $userName = $notifiable->name ?? 'Pengguna';

        return "RESET PASSWORD

                Halo {$userName},

                Kami menerima permintaan reset password untuk akun Anda di {$appName}. 

                Klik link berikut untuk mengatur ulang password Anda:
                {$resetUrl}

                CATATAN: Jika Anda tidak meminta reset password, abaikan email ini.
                Link ini hanya berlaku selama 60 menit.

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
