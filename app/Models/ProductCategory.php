<?php

namespace App\Models;

use Spatie\MediaLibrary\HasMedia;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\InteractsWithMedia;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ProductCategory extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    protected $fillable = [
        'parent_id',
        'category_link',
        'name',
        'description',
        'put_on_highlight',
    ];
    protected function casts(): array
    {
        return [
            'put_on_highlight' => 'boolean',
        ];
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'category_id', 'id');
    }

    public function brands()
    {
        return $this->hasMany(Brand::class, 'category_id', 'id');
    }


    public function children()
    {
        return $this->hasMany(ProductCategory::class, 'parent_id');
    }
}
