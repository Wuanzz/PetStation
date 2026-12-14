<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public function getCanConfirmVietqrAttribute(): bool
    {
        return $this->payment_method === 'vietqr' && $this->payment_status === 'unpaid'
            && ! in_array($this->order_status, ['cancelled', 'completed'], true)
            && (float) $this->total_amount > 0;
    }

    protected $fillable = [
        'order_code',
        'user_id',
        'voucher_id',
        'receiver_name',
        'receiver_phone',
        'shipping_address',
        'note',
        'subtotal',
        'discount_amount',
        'shipping_fee',
        'refund_status', 'refunded_at', 'refund_confirmed_by',
        'total_amount',
        'payment_method',
        'payment_status',
        'payment_claimed_at',
        'payment_expires_at',
        'payment_transaction_ref',
        'order_status',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:0',
            'discount_amount' => 'decimal:0',
            'shipping_fee' => 'decimal:0',
            'total_amount' => 'decimal:0',
            'payment_claimed_at' => 'datetime',
            'payment_expires_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    // Khách hàng đặt đơn
    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    // Mã giảm giá đã áp dụng (nếu có)
    public function voucher()
    {
        return $this->belongsTo(Voucher::class);
    }

    // Danh sách các sản phẩm trong đơn hàng
    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
}
