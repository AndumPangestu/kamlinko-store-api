<?php

namespace App\Models;

use App\Traits\UUID;
use Spatie\MediaLibrary\HasMedia;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\InteractsWithMedia;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Voucher extends Model implements HasMedia
{

    use UUID, HasFactory, InteractsWithMedia;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'code',
        'name',
        'value_percentage',
        'value_fixed',
        'quantity',
        'used',
        'start_date',
        'end_date',
        'description',
        'terms',
        'type',
        'category',
        'is_one_time_use',
        'minimum_transaction_value'
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_one_time_use' => 'boolean'
    ];

    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'voucher_id', 'id');
    }

    public function voucherRedeems()
    {
        return $this->hasMany(VoucherRedeem::class, 'voucher_id', 'id');
    }

    public function voucher_city_requirements()
    {
        return $this->hasMany(VoucherCityRequirement::class);
    }
}
