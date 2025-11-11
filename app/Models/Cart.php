<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cart extends Model
{
    protected $fillable = [
        'user_id',
        'product_type_id',
        'quantity',
    ];


    // Relasi ke User
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    // Relasi ke Product
    public function productType()
    {
        return $this->belongsTo(ProductType::class, 'product_type_id', 'id');
    }
}
