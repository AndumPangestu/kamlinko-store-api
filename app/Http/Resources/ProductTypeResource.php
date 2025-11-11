<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductTypeResource extends JsonResource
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
            'image' => $this->getMedia('product-types') ? ImageResource::collection($this->getMedia('product-types')) : null,
            'name' => $this->name,
            'sku' => $this->sku,
            'color' => $this->color,
            'price' => $this->price,
            'discount_percentage' => 100 - (($this->fix_price / $this->price) * 100),
            'fix_price' => $this->fix_price,
            'discount_fixed' => $this->discount_fixed,
            'weight' => $this->weight,
            'description' => $this->description,
            'stock' => $this->stock,
            'total_sales' => $this->total_sales,
        ];
    }
}
