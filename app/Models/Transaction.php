<?php

namespace App\Models;

use App\Traits\UUID;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\InteractsWithMedia;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Transaction extends Model implements HasMedia
{
    use UUID, HasFactory, InteractsWithMedia;
    public $incrementing = false;

    protected $fillable = [
        'invoice_number',
        'user_id',
        'user_address_id',
        'voucher_id',
        'transaction_status',
        'payment_method',
        'payment_date',
        'branch_store',
        'delivery_method',
        'delivery_service',
        'delivery_date',
        'delivery_fee',
        'tracking_number',
        'total_discount',
        'subtotal',
        'tax',
        'total',
        'total_weight',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
    public function voucher()
    {
        return $this->belongsTo(Voucher::class, 'voucher_id', 'id');
    }

    public function transactionItems()
    {
        return $this->hasMany(TransactionItem::class, 'transaction_id', 'id');
    }


    public function userAddress()
    {
        return $this->belongsTo(UserAddress::class, 'user_address_id', 'id');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this
            ->addMediaConversion('preview')
            ->fit(Fit::Contain, 1920, 1080)
            ->nonQueued();
    }
}
