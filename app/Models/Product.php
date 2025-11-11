<?php

namespace App\Models;

use App\Traits\UUID;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Product extends Model
{

    use UUID, HasFactory;


    protected $keyType = 'string';
    public $incrementing = false;


    protected $fillable = [
        'product_id',
        'name',
        'slug',
        'color',
        'sku',
        'price',
        'discount_fixed',
        'discount_percentage',
        'weight',
        'description',
        'stock',
        'total_sales',
        'views',
    ];


    protected function casts(): array
    {
        return [
            'put_on_highlight' => 'boolean',
        ];
    }



    public function types()
    {
        return $this->hasMany(ProductType::class, 'product_id', 'id');
    }


    public function category()
    {
        return $this->belongsTo(ProductCategory::class, 'category_id', 'id');
    }


    public function tag()
    {
        return $this->belongsTo(ProductTag::class, 'tag_id', 'id');
    }


    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id', 'id');
    }
}
