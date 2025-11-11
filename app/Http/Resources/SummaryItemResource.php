<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SummaryItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'product' => $this->productType->name . ' - ' . $this->productType->product->name . ($this->quantity > 1 ? ' (x' . $this->quantity . ')' : ''),
            'subtotal' => $this->subtotal
        ];
    }
}
