<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use App\Http\Resources\ProductTypeResource;
use Illuminate\Http\Resources\Json\JsonResource;

class CartResource extends JsonResource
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
            'quantity' => $this->quantity,
            'stock' => $this->productType->stock,
            'product_type_id' => $this->product_type_id,
            'product_name' => $this->productType->product->name . ' - ' . $this->productType->name,
            'product_fix_price' => $this->productType->fix_price,
            'image' => str_replace(env('APP_URL'), env('CMS_URL'), $this->productType->getFirstMediaUrl('product-types'),)

        ];
    }
}
