<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VoucherRedeemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'expiration_date' => $this->redeem_date->addHours(12)->format('Y-m-d H:i:s'),
            'voucher_id' => $this->voucher_id,
            'voucher_value_percentage' => $this->voucher->value_percentage,
            'voucher_max_value' => $this->voucher->value_fixed,
            'minimum_transaction_value' => $this->minimum_transaction_value,
            'voucher_type' => $this->voucher->type,
            'voucher_city_requirements' => $this->voucher_city_requirements->map(function ($requirement) {
                return [
                    'city' => $requirement->city,
                ];
            }),
        ];
    }
}
