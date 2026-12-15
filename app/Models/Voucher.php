<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    protected $fillable = [
        'code',
        'discount_type',
        'discount_value',
        'min_order_amount',
        'max_discount',
        'usage_limit',
        'used_count',
        'starts_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:0',
            'min_order_amount' => 'decimal:0',
            'max_discount' => 'decimal:0',
            'usage_limit' => 'integer',
            'used_count' => 'integer',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    // Các đơn hàng đã sử dụng mã giảm giá này
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    // Kiểm tra mã giảm giá còn hiệu lực và còn lượt sử dụng hay không
    public function isValid(): bool
    {
        return (! $this->starts_at || ! $this->starts_at->isFuture())
            && $this->used_count < $this->usage_limit
            && $this->expires_at->isFuture();
    }
}
