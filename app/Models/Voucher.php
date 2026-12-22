<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Voucher extends Model
{
    protected $fillable = [
        'user_id',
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
            'user_id' => 'integer',
            'discount_value' => 'decimal:0',
            'min_order_amount' => 'decimal:0',
            'max_discount' => 'decimal:0',
            'usage_limit' => 'integer',
            'used_count' => 'integer',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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

    public function isAvailableTo(?int $userId): bool
    {
        return $this->user_id === null || ($userId !== null && (int) $this->user_id === $userId);
    }

    public function statusKey(): string
    {
        if ($this->used_count >= $this->usage_limit) {
            return 'used';
        }

        if (! $this->expires_at || ! $this->expires_at->isFuture()) {
            return 'expired';
        }

        if ($this->starts_at && $this->starts_at->isFuture()) {
            return 'upcoming';
        }

        return 'available';
    }

    public function statusLabel(): string
    {
        return match ($this->statusKey()) {
            'used' => 'Đã dùng',
            'expired' => 'Hết hạn',
            'upcoming' => 'Chưa hiệu lực',
            default => 'Chưa dùng',
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->statusKey()) {
            'used' => 'bg-stone-100 text-stone-700',
            'expired' => 'bg-red-100 text-red-700',
            'upcoming' => 'bg-amber-100 text-amber-800',
            default => 'bg-emerald-100 text-emerald-800',
        };
    }
}
