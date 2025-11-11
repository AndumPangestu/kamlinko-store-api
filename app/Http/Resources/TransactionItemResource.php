<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionItemResource extends JsonResource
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
            'product_type_name' => $this->productType->name . ' - ' . $this->productType->product->name,
            'product_type_image' => str_replace(env('APP_URL'), env('CMS_URL'), $this->productType->getFirstMediaUrl('product-types')),
            'quantity' => $this->quantity,
            'subtotal' => $this->subtotal
        ];
    }
}
