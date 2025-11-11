<?php

namespace App\Http\Controllers;

use Exception;
use App\Models\Cart;
use App\Models\User;
use App\Models\Voucher;
use App\Models\ProductType;
use App\Models\Transaction;
use App\Models\UserAddress;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Models\VoucherRedeem;
use App\Jobs\SendPaymentReminder;
use App\Services\ShippingService;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\TransactionRequest;
use App\Jobs\AutoCancelUnpaidTransaction;
use App\Jobs\DeleteUncheckoutTransaction;
use App\Http\Resources\SummaryItemResource;
use App\Http\Resources\TransactionResource;
use App\Http\Resources\UserAddressResource;
use App\Http\Requests\TransactionPayRequest;
use Illuminate\Support\Facades\Notification;
use App\Http\Requests\TransactionFilterRequest;
use App\Http\Resources\TransactionItemResource;
use App\Http\Requests\TransactionInitiateRequest;
use App\Http\Resources\TransactionDetailResource;
use App\Http\Requests\TransactionInitiateCreateRequest;
use App\Notifications\TransactionStatusUpdateNotification;
use App\Notifications\TransactionStatusUpdateAdminNotification;

class TransactionController extends Controller
{


    public function index(TransactionFilterRequest $request)
    {
        $query = Transaction::where('user_id', $request->user()->id);

        if ($request->has('status') && $request->status) {
            $query->where('transaction_status', $request->status);
        }


        $pagination = null;

        if ($request->has('paginate') && $request->paginate) {

            $perPage = $request->input('per_page', 5);
            $transactions = $query->paginate($perPage);

            $pagination = [
                'total' => $transactions->total(),
                'current_page' => $transactions->currentPage(),
                'last_page' => $transactions->lastPage(),
                'per_page' => $transactions->perPage(),
                'from' => $transactions->firstItem(),
                'to' => $transactions->lastItem(),
            ];
        } else {

            if ($request->has('limit') && $request->limit) {
                $transactions = $query->limit($request->limit)->get();
            } else {
                $transactions = $query->get();
            }
        }

        return $this->SendSuccess(200, TransactionResource::collection($transactions), "Transactions retrieved successfully", $pagination);
    }


    public function create(TransactionRequest $request, ShippingService $shippingService)
    {
        $userAddress = $request->user()->address;

        if (!$userAddress) {
            return $this->SendError(400, null, "User address not found");
        }

        try {

            $userId = $request->user()->id;

            DB::beginTransaction();

            $transaction = Transaction::findOrFail($request->transaction_id);

            if ($transaction->user_id != $userId) {
                return $this->SendError(400, null, "Transaction not found");
            }

            if ($transaction->transaction_status !== "Initiating Order") {
                return $this->SendError(400, null, "Transaction is cancelled or completed");
            }

            $transaction->update([
                'user_address_id' => $userAddress->id,
                'voucher_id' => $request['voucher_id'] ?? null,
                'payment_method' => $request['payment_method'],
                'delivery_method' => $request['delivery_method'],
                'delivery_service' => $request['delivery_service'],
                'transaction_status' => "Waiting Payment",
                'branch_store' => $request['branch_store'],
            ]);


            $subTotalPriceTransaction = 0;
            $weighTotal = 0;

            foreach ($transaction->transactionItems as $item) {

                $product = ProductType::find($item['product_type_id']);

                if (!$product) {
                    throw new \Exception("Product not found", 400);
                }


                $subtotal = $product->fix_price * $item['quantity'];

                $weighTotal  += $product->weight * $item['quantity'];
                $subTotalPriceTransaction += $subtotal;
            }

            $shippingParams = [
                'delivery_method' => $request['delivery_method'],
                'delivery_service' => $request['delivery_service'],
                'branch_store' => $request['branch_store'],
                'weight' => $weighTotal,
            ];


            $shippingCost = $shippingService->getShippingCost($shippingParams);


            $total = $subTotalPriceTransaction + $shippingCost;
            $totalDiscount = 0;

            if ($request->has('voucher_id') && $request->voucher_id) {

                $voucher = Voucher::where('id', $request['voucher_id'])->where('start_date', '<=', now())->where('end_date', '>=', now())->exists();
                $vourcherRedeem = VoucherRedeem::where(['user_id' => $userId, 'voucher_id' => $request['voucher_id'], 'transaction_id' => $request->transaction_id, 'is_used' => false])->first();

                if ($voucher && $vourcherRedeem) {

                    $vourcherRedeem->update([
                        'is_used' => true,
                        'transaction_id' => $transaction->id
                    ]);

                    if ($vourcherRedeem->voucher->type === "transaction_item") {
                        $totalDiscount = $this->calculateDiscount(
                            $vourcherRedeem->voucher->value_percentage,
                            $vourcherRedeem->voucher->value_fixed,
                            $subTotalPriceTransaction
                        );
                    } else if ($vourcherRedeem->voucher->type === "ongkir" && $shippingCost > 0) {
                        $totalDiscount = $this->calculateDiscount(
                            $vourcherRedeem->voucher->value_percentage,
                            $vourcherRedeem->voucher->value_fixed,
                            $shippingCost
                        );
                    }
                };
            }

            $total -= $totalDiscount;

            // Update total harga transaksi
            $transaction->update([
                'delivery_fee' => $shippingCost,
                'subtotal' => $subTotalPriceTransaction,
                'total_discount' => $totalDiscount,
                'tax' => 0,
                'total' => $total
            ]);

            DB::commit();

            AutoCancelUnpaidTransaction::dispatch($transaction->id)->delay(now()->addDay());
            SendPaymentReminder::dispatch($transaction->invoice_number)->delay(now()->addHour(12));
            $request->user()->notify(new TransactionStatusUpdateNotification($transaction));


            $users = User::whereIn('role', ['admin', 'superadmin'])->get();

            // Kirim notifikasi ke semua pengguna yang dipilih
            Notification::send($users, new TransactionStatusUpdateAdminNotification($transaction));

            return $this->SendSuccess(200, new TransactionDetailResource($transaction), "Transaction created successfully");
        } catch (\Exception $e) {

            DB::rollBack();

            if ($e->getCode() && $e->getCode() !== 500) {
                return $this->sendError($e->getCode(), null, $e->getMessage());
            }

            return $this->sendError(500, $e->getMessage(), "Internal server error");
        }
    }

    function calculateDiscount($valuePercentage, $valueFixed, $baseAmount)
    {
        if ($valuePercentage > 0) {
            return min(($baseAmount * $valuePercentage) / 100, $valueFixed > 0 ? $valueFixed : $baseAmount);
        }
        return $valueFixed > $baseAmount ? $baseAmount : $valueFixed;
    }

    function generateInvoiceNumber()
    {


        do {
            // Generate 5 karakter random
            $randomPart = strtoupper(Str::random(5));

            // Gabungkan brandCode dan randomPart
            $invoiceNumber = "INV" . $randomPart;
        } while (Transaction::where('invoice_number', $invoiceNumber)->exists());

        return $invoiceNumber;
    }


    public function initiate(TransactionInitiateCreateRequest $request)
    {
        try {


            $data = DB::transaction(function () use ($request) {

                $transaction = Transaction::create([

                    'user_id' => $request->user()->id,
                    'transaction_status' => "Initiating Order",
                    'invoice_number' => $this->generateInvoiceNumber(),

                ]);



                $subTotal = 0;
                $weighTotal = 0;


                foreach ($request['transaction_items'] as $item) {

                    $product = ProductType::lockForUpdate()->findOrFail($item['product_type_id']);


                    if ($product->stock < $item['quantity']) {
                        throw new Exception("Product stock not enough", 400);
                    }

                    $product->stock -= $item['quantity'];
                    $product->save();


                    $transaction->transactionItems()->create([
                        'product_type_id' => $item['product_type_id'],
                        'quantity' => $item['quantity'],
                        'subtotal' => $product->fix_price * $item['quantity'],
                    ]);

                    $weighTotal  += $product->weight * $item['quantity'];
                    $subTotal += $item['quantity'] * $product->fix_price;


                    Cart::where('user_id', $request->user()->id)->where('product_type_id', $item['product_type_id'])->delete();
                }


                $transaction->total_weight = $weighTotal;
                $transaction->subtotal = $subTotal;
                $transaction->save();

                $data = [
                    'transaction_id' => $transaction->id,
                    'transaction_items' => TransactionItemResource::collection($transaction->transactionItems),
                    'weight' => $weighTotal,
                    'total' => $subTotal,
                    'transaction_expired_at' => $transaction->created_at->addHour(1),
                ];




                return $data;
            });

            DeleteUncheckoutTransaction::dispatch($data['transaction_id'])->delay(now()->addHour(1));
            return $this->SendSuccess(200, $data, "Transaction initiate successfully");
        } catch (\Exception $e) {

            if ($e->getCode() && $e->getCode() !== 500) {
                return $this->sendError($e->getCode(), null, $e->getMessage());
            }

            return $this->sendError(500, $e->getMessage(), "Internal server error");
        }
    }


    public function getInitiate(TransactionInitiateRequest $request, ShippingService $shippingService)
    {

        $transaction = Transaction::findOrFail($request->transaction_id);

        if ($transaction->transaction_status !== "Initiating Order") {
            return $this->sendError(400, null, "Transaction is cancelled or completed");
        }

        $subtotal = $transaction->subtotal;
        $weighTotal = $transaction->total_weight;

        $userAddress = $request->user()->address;


        $shippingCost = null;


        if ($userAddress && $request->filled('branch_store') && $request->filled('delivery_method') && $request->filled('delivery_service')) {

            $shippingParams = [
                'delivery_method' => $request['delivery_method'],
                'delivery_service' => $request['delivery_service'],
                'branch_store' => $request['branch_store'],
                'weight' => $weighTotal,
            ];


            $shippingCost = $shippingService->getShippingCost($shippingParams);
        }


        $totalDiscount = 0;

        if ($request->has('voucher_id') && $request->voucher_id) {


            $voucher = Voucher::where('id', $request['voucher_id'])->where('start_date', '<=', now())->where('end_date', '>=', now())->exists();
            $vourcherRedeem = VoucherRedeem::where(['user_id' => $request->user()->id, 'voucher_id' => $request['voucher_id'], 'transaction_id' => $request->transaction_id, 'is_used' => false])->first();

            if ($voucher && $vourcherRedeem) {

                if ($vourcherRedeem->voucher->type === "transaction_item") {
                    $totalDiscount = $this->calculateDiscount(
                        $vourcherRedeem->voucher->value_percentage,
                        $vourcherRedeem->voucher->value_fixed,
                        $subtotal
                    );
                } else if ($vourcherRedeem->voucher->type === "ongkir" && $shippingCost > 0) {

                    $totalDiscount = $this->calculateDiscount(
                        $vourcherRedeem->voucher->value_percentage,
                        $vourcherRedeem->voucher->value_fixed,
                        $shippingCost
                    );
                }
            };
        }

        $total = $subtotal + $shippingCost - $totalDiscount;


        $summary = [
            'items' => SummaryItemResource::collection($transaction->transactionItems),
            'shipping_cost' => $shippingCost,
            'total_discount' => $totalDiscount,
            'subtotal' => $subtotal,
            'total' => $total
        ];


        $data = [
            'transaction_id' => $transaction->id,
            'transaction_expired_at' => $transaction->created_at->addHour(1),
            'vocher_id' => $request->filled('voucher_id') ? $request['voucher_id'] : null,
            'payment_method' => $request->filled('payment_method') ? $request['payment_method'] : null,
            'shipping_method' => $request->filled('delivery_method') ? $request['delivery_method'] : null,
            'shipping_service' => $request->filled('delivery_service') ? $request['delivery_service'] : null,
            'total_weight' => $weighTotal,
            'transaction_items' => TransactionItemResource::collection($transaction->transactionItems),
            'branch_store' => $request->filled('branch_store') ? $request['branch_store'] : null,
            'user_address' => $userAddress ? new UserAddressResource($userAddress) : null,
            'summary' => $summary
        ];

        return $this->SendSuccess(200, $data, "Transaction initiate successfully");
    }


    public function cancel(Request $request, $id)
    {

        $transaction = Transaction::where('id', $id)->where('user_id', $request->user()->id)->first();

        if (!$transaction) {
            return $this->SendError(404, null, "Transaction not found");
        }

        $transaction->update([
            'transaction_status' => 'Cancelled',
        ]);

        $request->user()->notify(new TransactionStatusUpdateNotification($transaction));
        $users = User::whereIn('role', ['admin', 'superadmin'])->get();
        // Kirim notifikasi ke semua pengguna yang dipilih
        Notification::send($users, new TransactionStatusUpdateAdminNotification($transaction));
        return $this->SendSuccess(200, true, "Transaction canceled successfully");
    }


    public function pay(TransactionPayRequest $request, $id)
    {

        $transaction = Transaction::where('id', $id)->where('user_id', $request->user()->id)->where('transaction_status', 'Waiting Payment')->first();

        if (!$transaction) {
            return $this->SendError(404, null, "Transaction not found");
        }

        $transaction->update([
            'transaction_status' => 'Payment Received',
            'payment_date' => $request->date
        ]);

        $transaction->addMedia($request->image)->toMediaCollection('transaction');


        $request->user()->notify(new TransactionStatusUpdateNotification($transaction));
        $users = User::whereIn('role', ['admin', 'superadmin'])->get();

        // Kirim notifikasi ke semua pengguna yang dipilih
        Notification::send($users, new TransactionStatusUpdateAdminNotification($transaction));
        return $this->SendSuccess(200, true, "Transaction canceled successfully");
    }

    public function complete(Request $request, $id)
    {

        $transaction = Transaction::where('id', $id)->where('user_id', $request->user()->id)->first();

        if (!$transaction) {
            return $this->SendError(404, null, "Transaction not found");
        }

        $transaction->update([
            'transaction_status' => 'Completed',
        ]);

        $request->user()->notify(new TransactionStatusUpdateNotification($transaction));
        $users = User::whereIn('role', ['admin', 'superadmin'])->get();
        // Kirim notifikasi ke semua pengguna yang dipilih
        Notification::send($users, new TransactionStatusUpdateAdminNotification($transaction));
        return $this->SendSuccess(200, true, "Transaction canceled successfully");
    }

    public function get(Request $request, $id)
    {
        $transaction = Transaction::where('id', $id)->where('user_id', $request->user()->id)->first();

        if (!$transaction) {
            return $this->SendError(404, null, "Transaction not found");
        }

        return $this->SendSuccess(200, new TransactionDetailResource($transaction), "Transaction found successfully");
    }
}
