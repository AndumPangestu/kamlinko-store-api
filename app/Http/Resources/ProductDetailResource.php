<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductDetailResource extends JsonResource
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
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'long_description' => $this->long_description,
            'put_on_highlight' => $this->put_on_highlight,
            'category' => $this->category ? new ProductCategoryResource($this->category) : null,
            'tag' => $this->tag ? new ProductTagResource($this->tag) : null,
            'brand' => $this->brand ? new BrandResource($this->brand) : null,
            'types' => $this->types ? ProductTypeResource::collection($this->types) : null
        ];
    }
}
