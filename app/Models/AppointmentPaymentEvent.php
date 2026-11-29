<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppointmentPaymentEvent extends Model
{
    protected $fillable = [
        'appointment_id',
        'actor_id',
        'event_type',
        'from_status',
        'to_status',
        'note',
    ];

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
