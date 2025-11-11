<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ProductTag extends Model
{
    use HasFactory;


    protected $fillable = [
        'name',
        'description'
    ];


    public function products()
    {
        return $this->hasMany(Product::class, 'tag_id', 'id');
    }
}
