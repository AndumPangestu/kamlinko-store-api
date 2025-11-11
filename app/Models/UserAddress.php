<?php

namespace App\Models;

use App\Traits\UUID;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserAddress extends Model
{
    use UUID, HasFactory;

    protected $table = 'user_addresses';

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'customer_id',
        'receiver_name',
        'address',
        'city',
        'province',
        'zip',
        'subdistrict',
        'latitude',
        'longitude',
        'is_default',
    ];


    // Relasi One-to-One dengan User
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
