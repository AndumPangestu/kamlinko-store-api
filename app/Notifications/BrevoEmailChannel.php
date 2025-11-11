<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BrevoEmailChannel
{
    /**
     * Send the given notification.
     */
    public function send($notifiable, Notification $notification)
    {
        if (!method_exists($notification, 'toBrevoEmail')) {
            return;
        }

        $data = $notification->toBrevoEmail($notifiable);

        try {
            $response = Http::withHeaders([
                'api-key' => config('services.brevo.api_key'),
                'Content-Type' => 'application/json',
            ])->post('https://api.brevo.com/v3/smtp/email', $data);

            if ($response->successful()) {
                Log::info('Email sent successfully via Brevo', [
                    'user_id' => $notifiable->getKey(),
                    'email' => $notifiable->email,
                    'message_id' => $response->json()['messageId'] ?? null,
                    'notification' => get_class($notification)
                ]);

                return $response;
            } else {
                Log::error('Failed to send email via Brevo', [
                    'user_id' => $notifiable->getKey(),
                    'email' => $notifiable->email,
                    'status' => $response->status(),
                    'response' => $response->json(),
                    'notification' => get_class($notification)
                ]);

                // Throw exception untuk retry job
                throw new \Exception('Brevo API Error: ' . $response->body());
            }
        } catch (\Exception $e) {
            Log::error('Exception sending email via Brevo', [
                'user_id' => $notifiable->getKey(),
                'email' => $notifiable->email,
                'error' => $e->getMessage(),
                'notification' => get_class($notification)
            ]);

            // Re-throw untuk memicu retry mechanism
            throw $e;
        }
    }
}
