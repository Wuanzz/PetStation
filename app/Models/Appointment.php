<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    public function getCanConfirmVietqrAttribute(): bool
    {
        return $this->payment_method === 'vietqr' && $this->payment_status === 'unpaid'
            && ! in_array($this->status, ['cancelled', 'completed'], true)
            && (float) $this->deposit_amount > 0;
    }

    protected static function booted(): void
    {
        static::creating(function (Appointment $appointment) {
            $appointment->duration_minutes ??= SpaService::findOrFail($appointment->spa_service_id)->duration_minutes;
        });
    }

    protected $fillable = [
        'booking_code',
        'user_id',
        'pet_id',
        'spa_service_id',
        'staff_id',
        'appointment_date',
        'time_slot',
        'duration_minutes',
        'total_price',
        'deposit_amount',
        'payment_method',
        'payment_status',
        'payment_claimed_at',
        'refund_status',
        'refund_note',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'appointment_date' => 'date',
            'duration_minutes' => 'integer',
            'total_price' => 'decimal:0',
            'deposit_amount' => 'decimal:0',
            'payment_claimed_at' => 'datetime',
        ];
    }

    // Khách hàng đặt lịch
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Thú cưng sử dụng dịch vụ
    public function pet()
    {
        return $this->belongsTo(Pet::class)->withTrashed();
    }

    // Gói dịch vụ Spa
    public function spaService()
    {
        return $this->belongsTo(SpaService::class);
    }

    // Nhân viên chăm sóc phụ trách
    public function staff()
    {
        return $this->belongsTo(User::class, 'staff_id')->withTrashed();
    }

    public function paymentEvents()
    {
        return $this->hasMany(AppointmentPaymentEvent::class);
    }
}
