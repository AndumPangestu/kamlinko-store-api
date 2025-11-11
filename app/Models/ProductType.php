<?php

namespace App\Models;

use App\Models\Cart;
use App\Traits\UUID;
use App\Models\Product;
use Spatie\MediaLibrary\HasMedia;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\InteractsWithMedia;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Image\Enums\Fit;

class ProductType extends Model implements HasMedia
{
    use UUID, HasFactory, InteractsWithMedia;



    protected $appends = ['fix_price'];

    protected $keyType = 'string';
    public $incrementing = false;


    protected $fillable = [
        'product_id',
        'name',
        'sku',
        'color',
        'price',
        'discount',
        'is_discount_fixed',
        'weight',
        'description',
        'stock',
        'total_sales',
    ];


    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'id');
    }

    public function carts()
    {
        return $this->hasMany(Cart::class, 'product_type_id', 'id');
    }

    public function transactionItems()
    {
        return $this->hasMany(TransactionItem::class, 'product_type_id', 'id');
    }


    public function Wishlists()
    {
        return $this->hasMany(Wishlist::class, 'product_type_id', 'id');
    }

    // public function registerMediaConversions(?Media $media = null): void
    // {
    //     $this
    //         ->addMediaConversion('preview')
    //         ->fit(Fit::Contain, 600, 600)
    //         ->nonQueued();
    // }

    // Accessor untuk kolom fix_price
    public function getFixPriceAttribute()
    {
        if ($this->discount_percentage > 0) {
            $percentageDiscount = ($this->price * $this->discount_percentage) / 100;
            $fixedDiscount = $this->discount_fixed > 0 ? $this->discount_fixed : $this->price;

            // Kurangi baseAmount dengan nilai minimum antara percentageDiscount dan fixedDiscount
            return $this->price - min($percentageDiscount, $fixedDiscount);
        }

        // Jika tidak ada diskon persentase, gunakan diskon tetap
        return $this->price - ($this->discount_fixed > $this->price ? $this->price : $this->discount_fixed);
    }
}
