<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpaService extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'duration_minutes',
        'related_care_tag',
        'image',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    // Các mức giá theo cân nặng của gói dịch vụ này
    public function prices()
    {
        return $this->hasMany(SpaServicePrice::class);
    }

    // Các lịch hẹn đã đặt gói dịch vụ này
    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }
}