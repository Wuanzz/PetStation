<?php

namespace App\Models;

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
        'payment_status',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'appointment_date' => 'date',
            'total_price' => 'decimal:0',
            'deposit_amount' => 'decimal:0',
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
        return $this->belongsTo(Pet::class);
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
}