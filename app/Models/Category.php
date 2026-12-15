<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'image',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Đếm số sản phẩm đang kinh doanh thuộc danh mục hoặc các danh mục con đang hoạt động,
     * khớp với logic lọc sản phẩm hiển thị ngoài cửa hàng.
     */
    public function scopeWithActiveProductsCount(Builder $query): Builder
    {
        if (is_null($query->getQuery()->columns)) {
            $query->select($query->qualifyColumn('*'));
        }

        $activeProductsSubquery = Product::query()
            ->selectRaw('COUNT(*)')
            ->join('categories as product_categories', 'product_categories.id', '=', 'products.category_id')
            ->where('products.is_active', true)
            ->where('product_categories.is_active', true)
            ->where('categories.is_active', true)
            ->where(function (Builder $nested): void {
                $nested->whereColumn('product_categories.id', 'categories.id')
                    ->orWhereColumn('product_categories.parent_id', 'categories.id');
            });

        return $query->selectSub($activeProductsSubquery, 'products_count');
    }

    // Danh mục cha
    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    // Các danh mục con
    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    // Danh sách sản phẩm trong danh mục
    public function products()
    {
        return $this->hasMany(Product::class);
    }
}