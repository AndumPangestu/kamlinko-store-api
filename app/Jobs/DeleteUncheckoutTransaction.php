<?php

namespace App\Jobs;

use App\Models\User;
use App\Models\ProductType;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Notification;
use App\Notifications\TransactionStatusUpdateNotification;
use App\Notifications\TransactionStatusUpdateAdminNotification;

class DeleteUncheckoutTransaction implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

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
        // Cari transaksi
        $transaction = Transaction::with('transactionItems')->find($this->transactionId);

        // Jika transaksi tidak ditemukan atau status tidak sesuai, keluar dari fungsi
        if (!$transaction || $transaction->transaction_status !== 'Initiating Order') {
            return;
        }

        DB::transaction(function () use ($transaction) {
            // Kembalikan stok produk
            foreach ($transaction->transactionItems as $item) {
                $product = ProductType::lockForUpdate()->findOrFail($item['product_type_id']);
                $product->stock += $item['quantity'];
                $product->save();
            }

            // Kirim notifikasi ke pengguna terkait
            $user = User::find($transaction->user_id);
            if ($user) {
                $user->notify(new TransactionStatusUpdateNotification($transaction));
            }

            // Kirim notifikasi ke admin dan superadmin
            $admins = User::whereIn('role', ['admin', 'superadmin'])->get();
            Notification::send($admins, new TransactionStatusUpdateAdminNotification($transaction));

            // Hapus transaksi
            $transaction->delete();
        });
    }
}
