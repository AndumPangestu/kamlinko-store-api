<?php

namespace App\Jobs;

use App\Models\VoucherRedeem;
use Illuminate\Support\Facades\DB;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class DeleteUnusedVoucherRedeem implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;


    protected $voucherRedeemId;
    /**
     * Create a new job instance.
     */
    public function __construct($voucherRedeemId)
    {
        $this->voucherRedeemId = $voucherRedeemId;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $voucherRedeem = VoucherRedeem::with('voucher')->find($this->voucherRedeemId);

        // Jika data tidak ditemukan atau sudah digunakan, keluar dari fungsi
        if (!$voucherRedeem || $voucherRedeem->is_used) {
            return;
        }

        DB::transaction(function () use ($voucherRedeem) {
            $voucher = $voucherRedeem->voucher;

            if ($voucher) {
                $voucher->decrement('used'); // Kurangi nilai 'used' pada voucher
            }

            $voucherRedeem->delete(); // Hapus data voucher redeem
        });
    }
}
