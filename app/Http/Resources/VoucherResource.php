<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VoucherResource extends JsonResource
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
            'code' => $this->code,
            'quantity' => $this->quantity,
            'used' => $this->used,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'minimum_transaction_value' => $this->minimum_transaction_value,
            'description' => $this->description,
            'image' => str_replace(env('APP_URL'), env('CMS_URL'), $this->getFirstMediaUrl('voucher')),
            'voucher_city_requirements' => $this->voucher_city_requirements->map(function ($requirement) {
                return [
                    'city' => $requirement->city,
                ];
            }),
        ];
    }
}
