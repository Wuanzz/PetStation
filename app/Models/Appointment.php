<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    protected $fillable = [
        'booking_code',
        'user_id',
        'pet_id',
        'spa_service_id',
        'staff_id',
        'appointment_date',
        'time_slot',
        'total_price',
        'deposit_amount',
        'payment_method',
        'payment_status',
        'payment_claimed_at',
        'payment_transaction_ref',
        'refund_status',
        'refund_note',
        'status',
        'reminder_sent_at',
        'reminder_2h_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'appointment_date' => 'date',
            'total_price' => 'decimal:0',
            'deposit_amount' => 'decimal:0',
            'payment_claimed_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'reminder_2h_sent_at' => 'datetime',
        ];
    }

    // Khách hàng đặt lịch
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Thú cưng sử dụng dịch vụ (giữ thông tin kể cả khi hồ sơ đã được xóa mềm để bảo toàn lịch sử)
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
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function paymentEvents()
    {
        return $this->hasMany(AppointmentPaymentEvent::class);
    }

    public function userNotifications()
    {
        return $this->hasMany(UserNotification::class);
    }

    public function appointmentAt(): Carbon
    {
        return Carbon::parse($this->appointment_date->format('Y-m-d').' '.trim((string) $this->time_slot));
    }
}
