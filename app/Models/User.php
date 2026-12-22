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

    public const TIER_BRONZE = 'bronze';

    public const TIER_SILVER = 'silver';

    public const TIER_GOLD = 'gold';

    public const TIER_SILVER_THRESHOLD = 100;

    public const TIER_GOLD_THRESHOLD = 500;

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

    // Lịch sử biến động điểm thành viên
    public function pointTransactions()
    {
        return $this->hasMany(PointTransaction::class);
    }

    // Danh sách voucher riêng của người dùng (đổi từ điểm thành viên)
    public function vouchers()
    {
        return $this->hasMany(Voucher::class);
    }

    public function loyaltyTierKey(): string
    {
        $points = (int) ($this->loyalty_points ?? 0);

        return match (true) {
            $points >= self::TIER_GOLD_THRESHOLD => self::TIER_GOLD,
            $points >= self::TIER_SILVER_THRESHOLD => self::TIER_SILVER,
            default => self::TIER_BRONZE,
        };
    }

    public function loyaltyTierLabel(): string
    {
        return match ($this->loyaltyTierKey()) {
            self::TIER_GOLD => 'Vàng',
            self::TIER_SILVER => 'Bạc',
            default => 'Đồng',
        };
    }

    public function loyaltyTierBadgeClass(): string
    {
        return match ($this->loyaltyTierKey()) {
            self::TIER_GOLD => 'bg-amber-100 text-amber-800 ring-1 ring-amber-300',
            self::TIER_SILVER => 'bg-slate-200 text-slate-700 ring-1 ring-slate-300',
            default => 'bg-orange-100 text-orange-800 ring-1 ring-orange-200',
        };
    }

    /**
     * @return array{
     *     current_points: int,
     *     tier_key: string,
     *     tier_label: string,
     *     next_tier_label: ?string,
     *     next_tier_points: ?int,
     *     points_to_next: int,
     *     progress_percent: int
     * }
     */
    public function loyaltyTierProgress(): array
    {
        $points = max(0, (int) ($this->loyalty_points ?? 0));
        $tierKey = $this->loyaltyTierKey();
        $tierLabel = $this->loyaltyTierLabel();

        if ($tierKey === self::TIER_GOLD) {
            return [
                'current_points' => $points,
                'tier_key' => $tierKey,
                'tier_label' => $tierLabel,
                'next_tier_label' => null,
                'next_tier_points' => null,
                'points_to_next' => 0,
                'progress_percent' => 100,
            ];
        }

        if ($tierKey === self::TIER_SILVER) {
            $span = self::TIER_GOLD_THRESHOLD - self::TIER_SILVER_THRESHOLD;
            $percent = (int) floor((($points - self::TIER_SILVER_THRESHOLD) / $span) * 100);

            return [
                'current_points' => $points,
                'tier_key' => $tierKey,
                'tier_label' => $tierLabel,
                'next_tier_label' => 'Vàng',
                'next_tier_points' => self::TIER_GOLD_THRESHOLD,
                'points_to_next' => self::TIER_GOLD_THRESHOLD - $points,
                'progress_percent' => max(0, min(100, $percent)),
            ];
        }

        $percent = (int) floor(($points / self::TIER_SILVER_THRESHOLD) * 100);

        return [
            'current_points' => $points,
            'tier_key' => $tierKey,
            'tier_label' => $tierLabel,
            'next_tier_label' => 'Bạc',
            'next_tier_points' => self::TIER_SILVER_THRESHOLD,
            'points_to_next' => self::TIER_SILVER_THRESHOLD - $points,
            'progress_percent' => max(0, min(100, $percent)),
        ];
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
            'loyalty_points' => 'integer',
        ];
    }
}