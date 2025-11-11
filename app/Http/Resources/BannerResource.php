<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BannerResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description,
            'type' => $this->type,
            'media' => $this->type == 'image'
                ? str_replace(env('APP_URL'), env('CMS_URL'), $this->getFirstMediaUrl('banners'))
                : optional($this->getFirstMedia('banners/yt'))->getCustomProperty('url'),
        ];
    }
}
