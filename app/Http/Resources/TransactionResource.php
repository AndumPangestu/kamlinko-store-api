<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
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
            'transaction_items' => $this->transactionItems ? TransactionItemResource::collection($this->transactionItems) : null,
            'total' => $this->total,
            'status' => $this->transaction_status,
            'delivery_method' => $this->delivery_method,
            'tracking_number' => $this->tracking_number,
            'tracking_url' => $this->delivery_method == "JNE" ? "https://jne.co.id/tracking-package" : ($this->delivery_method == "TIKI" ? "https://tiki.id/id/track" : null),
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
        ];
    }
}
