<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductCategoryHighlightedResource extends JsonResource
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
            'link' => $this->category_link,
            'name' => $this->name,
            'description' => $this->description,
            'image' => str_replace(env('APP_URL'), env('CMS_URL'), $this->getFirstMediaUrl('category')),


        ];
    }
}
