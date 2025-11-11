<?php

namespace App\Jobs;


use App\Models\Transaction;
use App\Mail\PaymentReminder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;


class SendPaymentReminder implements ShouldQueue
{
    use Queueable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $transactionId;
    /**
     * Create a new job instance.
     */
    public function __construct($transactionId)
    {
        $this->transactionId = $transactionId;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $transaction = Transaction::with('user')->find($this->transactionId);
        if ($transaction && $transaction->transaction_status == 'Waiting Payment') {
            // Kirim email
            Mail::to($transaction->user->email)
                ->send(new PaymentReminder($transaction));

            // Jadwalkan ulang job ini dengan delay 24 jam
            self::dispatch($transaction->id)->delay(now()->addHour(12));
        }
    }
}
