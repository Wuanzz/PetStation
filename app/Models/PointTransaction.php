<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointTransaction extends Model
{
    public const UPDATED_AT = null;

    public const TYPE_EARN = 'earn';

    public const TYPE_REDEEM = 'redeem';

    public const TYPE_ADJUST = 'adjust';

    public const REF_ORDER = 'Order';

    public const REF_APPOINTMENT = 'Appointment';

    public const REF_VOUCHER = 'Voucher';

    protected $fillable = [
        'user_id',
        'type',
        'points',
        'balance_after',
        'description',
        'reference_type',
        'reference_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'points' => 'integer',
            'balance_after' => 'integer',
            'reference_id' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_EARN => 'Tích điểm',
            self::TYPE_REDEEM => 'Đổi điểm',
            self::TYPE_ADJUST => 'Điều chỉnh',
            default => (string) $this->type,
        };
    }

    public function typeBadgeClass(): string
    {
        return match ($this->type) {
            self::TYPE_EARN => 'bg-emerald-100 text-emerald-800',
            self::TYPE_REDEEM => 'bg-orange-100 text-orange-800',
            self::TYPE_ADJUST => 'bg-blue-100 text-blue-800',
            default => 'bg-stone-100 text-stone-700',
        };
    }

    public function referenceLabel(): string
    {
        return match ($this->reference_type) {
            self::REF_ORDER => 'Đơn hàng',
            self::REF_APPOINTMENT => 'Lịch hẹn Spa',
            self::REF_VOUCHER => 'Voucher đổi điểm',
            default => 'Hệ thống',
        };
    }
}
