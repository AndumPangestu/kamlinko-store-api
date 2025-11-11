<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VoucherRedeem extends Model
{
    protected $fillable = [
        'user_id',
        'voucher_id',
        'is_used',
        'transaction_id',
        'redeem_date',
    ];

    protected function casts(): array
    {
        return [
            'is_used' => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function voucher()
    {
        return $this->belongsTo(Voucher::class, 'voucher_id', 'id');
    }
}
