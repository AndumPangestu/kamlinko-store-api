<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class TransactionStatusUpdateNotification extends Notification  implements ShouldQueue
{
    use Queueable, InteractsWithQueue;

    private $transaction;

    /**
     * Create a new notification instance.
     */
    public function __construct($transaction)
    {
        $this->transaction = $transaction;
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
        $appName = config('app.name', 'BangunanXpress');
        $userName = $notifiable->name ?? 'Pengguna';

        return [
            'sender' => [
                'name' => $appName,
                'email' => config('mail.from.address')
            ],
            'to' => [
                [
                    'email' => $notifiable->email,
                    'name' => $userName
                ]
            ],
            'subject' => 'Status Transaksi Anda Telah Diperbarui!',
            'htmlContent' => $this->buildEmailHtml($notifiable),
            'textContent' => $this->buildEmailText($notifiable)
        ];
    }

    private function buildEmailHtml($notifiable)
    {
        $appName = config('app.name', 'BangunanXpress');
        $userName = $notifiable->name ?? 'Pengguna';
        $invoice = $this->transaction->invoice_number;
        $status = $this->transaction->transaction_status;

        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='utf-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1'>
            <title>Status Transaksi</title>
        </head>
        <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; background-color: #f4f4f4;'>
            <div style='max-width: 600px; margin: 20px auto; background-color: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1);'>
                <div style='background-color: #032357; padding: 30px; text-align: center;'>
                    <h1 style='color: white; margin: 0; font-size: 24px;'>{$appName}</h1>
                </div>
                <div style='padding: 40px 30px;'>
                    <h2 style='color: #2c3e50; margin-top: 0;'>Status Transaksi Diperbarui</h2>
                    <p style='margin-bottom: 20px;'>Halo <strong>{$userName}</strong>,</p>
                    <p style='margin-bottom: 10px;'>Kami ingin memberi tahu bahwa status transaksi Anda telah diperbarui.</p>
                    <ul style='margin-bottom: 30px;'>
                        <li><strong>Nomor Invoice:</strong> {$invoice}</li>
                        <li><strong>Status Baru:</strong> {$status}</li>
                    </ul>
                    <p style='margin-bottom: 20px;'>Jika Anda memiliki pertanyaan atau memerlukan bantuan lebih lanjut, silakan hubungi kami melalui WhatsApp.</p>
                    <div style='margin-top: 40px; padding-top: 20px; border-top: 1px solid #eee;'>
                        <p style='font-size: 12px; color: #999;'>Email ini dikirim secara otomatis oleh sistem {$appName}. Jangan membalas email ini.</p>
                    </div>
                </div>
                <div style='background-color: #f8f9fa; padding: 20px 30px; text-align: center; border-top: 1px solid #eee;'>
                    <p style='margin: 0; font-size: 12px; color: #666;'>Terima kasih telah menggunakan {$appName}.</p>
                </div>
            </div>
        </body>
        </html>
    ";
    }

    private function buildEmailText($notifiable)
    {
        $appName = config('app.name', 'BangunanXpress');
        $userName = $notifiable->name ?? 'Pengguna';
        $invoice = $this->transaction->invoice_number;
        $status = $this->transaction->transaction_status;

        return "STATUS TRANSAKSI DIPERBARUI

                Halo {$userName},

                Kami ingin memberi tahu bahwa status transaksi Anda telah diperbarui.

                Nomor Invoice: {$invoice}
                Status Baru: {$status}

                Jika Anda memiliki pertanyaan atau memerlukan bantuan, silakan hubungi kami melalui WhatsApp.

                Terima kasih telah menggunakan {$appName}.

                ---
                Email ini dikirim secara otomatis oleh sistem {$appName}. Jangan membalas email ini.";
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray($notifiable) {}
}
