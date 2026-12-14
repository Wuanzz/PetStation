<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pet extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'species',
        'breed',
        'age_months',
        'weight_kg',
        'health_note',
        'virtual_pet_type',
        'is_active_pet',
    ];

    protected function casts(): array
    {
        return [
            'age_months' => 'integer',
            'weight_kg' => 'decimal:2',
            'is_active_pet' => 'boolean',
        ];
    }

    // Chủ sở hữu thú cưng
    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    // Các lịch hẹn Spa của thú cưng này
    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }
}
