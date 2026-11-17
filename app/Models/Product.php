<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'thumbnail',
        'target_species',
        'target_age',
        'care_tag',
        'is_featured',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    // Thuộc về danh mục nào
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    // Danh sách biến thể sản phẩm (size, trọng lượng, hương vị...)
    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    // Danh sách đánh giá của khách hàng
    public function reviews()
    {
        return $this->hasMany(Review::class);
    }
}