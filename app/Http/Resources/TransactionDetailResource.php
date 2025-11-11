<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionDetailResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'invoice_number' => $this->invoice_number,
            'payment_method' => $this->payment_method,
            'status' => $this->transaction_status,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'transaction_items' => $this->transactionItems ? TransactionItemResource::collection($this->transactionItems) : null,
            'total_weight' => $this->total_weight,
            'delivery_method' => $this->delivery_method,
            'delivery_service' => $this->delivery_service,
            'delivery_fee' => $this->delivery_fee,
            'delivery_date' => $this->delivery_date,
            'tracking_number' => $this->tracking_number,
            'subtotal' => $this->subtotal,
            'delivery_fee' => $this->delivery_fee,
            'total_discount' => $this->total_discount,
            'total' => $this->total,
            'user_address' => $this->userAddress ? UserAddressResource::make($this->userAddress) : null,
            'voucher' => $this->voucher ? VoucherResource::make($this->voucher) : null
        ];
    }
}
