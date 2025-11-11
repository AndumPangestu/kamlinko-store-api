<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class TransactionStatusUpdateAdminNotification extends Notification implements ShouldQueue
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
        return ['database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->line('The introduction to the notification.')
            ->action('Notification Action', url('/'))
            ->line('Thank you for using our application!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $message = match ($this->transaction->transaction_status) {
            'Waiting Payment' => 'Transaction #' . $this->transaction->invoice_number . ' has been created and is waiting for payment.',
            'Payment Received' => 'Payment for transaction #' . $this->transaction->invoice_number . ' has been received.',
            'Cancelled' => 'Transaction #' . $this->transaction->invoice_number . ' has been cancelled.',
            'Completed' => 'Transaction #' . $this->transaction->invoice_number . ' has been completed.',
            default   => ''
        };

        return [
            'type' => 'transaction',
            'transaction_id' => $this->transaction->transaction_id,
            'transaction_status' => $this->transaction->transaction_status,
            'updated_at' => now(),
            'message' => $message,
        ];
    }
}
