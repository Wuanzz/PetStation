<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_CUSTOMER = 'customer';

    public const ROLE_STAFF = 'staff';

    public const ROLE_ADMIN = 'admin';

    public const DEPARTMENT_SPA = 'spa';

    public const DEPARTMENT_WAREHOUSE = 'warehouse';

    public const DEPARTMENTS = [
        self::DEPARTMENT_SPA,
        self::DEPARTMENT_WAREHOUSE,
    ];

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
        'staff_department',
        'is_active',
    ];

    public function scopeSpaStaff(Builder $query): Builder
    {
        return $query->where('role', self::ROLE_STAFF)
            ->where('staff_department', self::DEPARTMENT_SPA);
    }

    public function scopeWarehouseStaff(Builder $query): Builder
    {
        return $query->where('role', self::ROLE_STAFF)
            ->where('staff_department', self::DEPARTMENT_WAREHOUSE);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isStaff(): bool
    {
        return $this->role === self::ROLE_STAFF;
    }

    public function isSpaStaff(): bool
    {
        return $this->isStaff() && $this->staff_department === self::DEPARTMENT_SPA;
    }

    public function isWarehouseStaff(): bool
    {
        return $this->isStaff() && $this->staff_department === self::DEPARTMENT_WAREHOUSE;
    }

    public function canAccessOrders(): bool
    {
        return $this->isAdmin() || $this->isWarehouseStaff();
    }

    public function canAccessSpaAppointments(): bool
    {
        return $this->isAdmin() || $this->isSpaStaff();
    }

    public function canAccessPets(): bool
    {
        return $this->isAdmin() || $this->isSpaStaff();
    }

    public function roleLabel(): string
    {
        return match (true) {
            $this->isAdmin() => 'Quản trị viên',
            $this->isSpaStaff() => 'Nhân viên Spa',
            $this->isWarehouseStaff() => 'Nhân viên Kho',
            $this->isStaff() => 'Nhân viên (chưa phân bộ phận)',
            default => 'Khách hàng',
        };
    }

    public function accountRoleKey(): string
    {
        if ($this->isAdmin()) {
            return self::ROLE_ADMIN;
        }

        if ($this->isSpaStaff()) {
            return 'staff_spa';
        }

        if ($this->isWarehouseStaff()) {
            return 'staff_warehouse';
        }

        if ($this->isStaff()) {
            return self::ROLE_STAFF;
        }

        return self::ROLE_CUSTOMER;
    }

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

    // Thông báo nội bộ cho khách hàng
    public function userNotifications()
    {
        return $this->hasMany(UserNotification::class);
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