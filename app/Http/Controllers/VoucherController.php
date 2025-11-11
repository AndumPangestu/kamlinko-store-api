<?php

namespace App\Http\Controllers;

use App\Models\Voucher;
use App\Models\Transaction;
use Illuminate\Http\Request;
use App\Models\VoucherRedeem;
use App\Models\TransactionItem;
use App\Http\Resources\VoucherResource;
use App\Jobs\DeleteUnusedVoucherRedeem;
use App\Http\Requests\VoucherFilterRequest;
use App\Http\Requests\VoucherRedeemRequest;
use App\Http\Resources\VoucherDetailResource;
use App\Http\Resources\VoucherRedeemResource;

class VoucherController extends Controller
{
    public function index(VoucherFilterRequest $request)
    {

        $query = Voucher::select("*");


        if ($request->has('type') && $request->type) {
            $query->where('type', $request->type);
        }

        if ($request->has('is_active') && $request->is_active) {
            $query->where('start_date', '<=', now()->toDateTimeString())->where('end_date', '>=', now()->toDateTimeString());
            $query->where('quantity', '>', 'used');
        }


        if ($request->has('is_random') && $request->is_random) {
            $query->inRandomOrder();
        }


        if ($request->has('limit') && $request->limit) {
            $vouchers = $query->limit($request->limit)->get();
        } else {
            $vouchers = $query->get();
        }


        if ($vouchers->isEmpty()) {
            return $this->sendSuccess(200, null, "Vouchers not found");
        }

        return $this->sendSuccess(200,  VoucherResource::collection($vouchers), "Vouchers retrieved successfully");
    }



    public function get($slug)
    {

        $voucher = Voucher::where('slug', $slug)->first();

        if (!$voucher) {
            return $this->sendError(404, null, "Voucher not found");
        }


        return $this->sendSuccess(200, new VoucherDetailResource($voucher), "Voucher retrieved successfully");
    }




    public function redeemVoucher(VoucherRedeemRequest $request)
    {
        $voucher = Voucher::where('code', $request->code)->with('voucher_city_requirements')->first();

        if (!$voucher) {
            return $this->sendError(404, null, "Voucher not found");
        }

        // Validate voucher conditions
        if ($voucher->end_date < now()) {
            return $this->sendError(400, null, "This voucher has expired.");
        }

        if ($voucher->start_date > now()) {
            return $this->sendError(400, null, "This voucher is not yet valid.");
        }

        if ($voucher->used >= $voucher->quantity) {
            return $this->sendError(400, null, "This voucher has reached its usage limit.");
        }

        $transaction = Transaction::where('id', $request->transaction_id)->first();

        if (!$transaction) {
            return $this->sendError(404, null, "Transaction not found.");
        }

        if (!$transaction->user_address_id || !$transaction->userAddress) {
            return $this->sendError(400, null, "User address cannot be found.");
        }


        $userCity = strtolower($transaction->userAddress->city);


        $allowedCityNames = $voucher->voucher_city_requirements
            ->pluck('city')
            ->map(function ($city) {
                return strtolower($city);
            })
            ->toArray();


        if (!in_array($userCity, $allowedCityNames)) {
            return $this->sendError(400, null, "This voucher is not available in your city.");
        }


        // Check if voucher is already redeemed by user
        $voucherRedeem = VoucherRedeem::where('user_id', $request->user()->id)
            ->where('voucher_id', $voucher->id)
            ->first();

        if ($voucherRedeem) {

            if ($voucher->is_one_time_use && $voucherRedeem->is_used) {
                return $this->sendError(400, null, "This voucher has already been redeemed.");
            }

            if (!$voucherRedeem->is_used) {

                $voucherRedeem->update([
                    'redeem_date' => now(),
                ]);
                return $this->sendSuccess(200, new VoucherRedeemResource($voucherRedeem), "Voucher redeemed successfully.");
            }
        }




        // Redeem voucher
        $voucherRedeem = VoucherRedeem::create([
            'user_id' => $request->user()->id,
            'voucher_id' => $voucher->id,
            'transaction_id' => $request->transaction_id,
            'redeem_date' => now(),
        ]);

        $voucher->increment('used');


        DeleteUnusedVoucherRedeem::dispatch($voucherRedeem->id)->delay(now()->addHour(12));

        return $this->sendSuccess(200, new VoucherRedeemResource($voucherRedeem), "Voucher redeemed successfully.");
    }
}
