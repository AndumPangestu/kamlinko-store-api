<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserAddressResource extends JsonResource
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
            'receiver_name' => $this->receiver_name,
            'address' => $this->address,
            'subdistrict' => $this->subdistrict,
            'subdistrict_id' => $this->whenNotNull($this->subdistrictId),
            'city' => $this->city,
            'city_id' => $this->whenNotNull($this->cityId),
            'province' => $this->province,
            'province_id' => $this->whenNotNull($this->provinceId),
            'zip' => $this->zip,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
        ];
    }
}
