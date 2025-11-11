<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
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
            'product_type_id' => $this->type_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'price' => $this->price,
            'fix_price' => $this->fix_price,
            'discount_percentage' => 100 - (($this->fix_price / $this->price) * 100),
            'discount_fixed' => $this->discount_fixed,
            'stock' => $this->stock,
            'total_sales' => $this->total_sales,
            'image' => str_replace(
                env('APP_URL'),
                env('CMS_URL'),
                $this->types->where('id', $this->type_id)->first()->getFirstMediaUrl('product-types')
            ),
        ];
    }
}
