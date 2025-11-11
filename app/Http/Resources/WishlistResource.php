<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WishlistResource extends JsonResource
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
            'product_id' => $this->productType->product->id,
            'product_type_id' => $this->product_type_id,
            'product_name' => $this->productType->product->name . ' - ' . $this->productType->name,
            'product_price' => $this->productType->price,
            'product_fix_price' => $this->productType->fix_price,
            'product_discount_percentage' => 100 - (($this->productType->fix_price / $this->productType->price) * 100),
            'product_stock' => $this->productType->stock,
            'image' => str_replace(env('APP_URL'), env('CMS_URL'), $this->productType->getFirstMediaUrl('product-types')),
        ];
    }
}
