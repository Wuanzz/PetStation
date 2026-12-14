<?php

namespace App\Models;

use Database\Factories\UserFactory;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'address',
        'role',
        'is_active',
    ];

    // Danh sách thú cưng của khách hàng
    public function pets()
    {
        return $this->hasMany(Pet::class);
    }

    // Thú cưng đang được chọn hiển thị ảo trên màn hình
    public function activePet()
    {
        return $this->hasOne(Pet::class)->where('is_active_pet', true);
    }

    // Danh sách đơn hàng đã mua
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    // Danh sách lịch hẹn Spa khách hàng đã đặt
    public function appointments()
    {
        return $this->hasMany(Appointment::class, 'user_id');
    }

    // Danh sách lịch hẹn Spa nhân viên (Staff) được phân công
    public function assignedAppointments()
    {
        return $this->hasMany(Appointment::class, 'staff_id');
    }

    // Các đánh giá sản phẩm đã viết
    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }
}
