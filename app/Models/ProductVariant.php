<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductVariant extends Model
{
    protected $fillable = [
        'product_id',
        'sku',
        'variant_name',
        'price',
        'sale_price',
        'stock_quantity',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:0',
            'sale_price' => 'decimal:0',
            'stock_quantity' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    // Thuộc về sản phẩm chính nào
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    // Các dòng chi tiết đơn hàng đã mua biến thể này
    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
}
