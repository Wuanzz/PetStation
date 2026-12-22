<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'actor_name',
        'actor_role',
        'action',
        'subject_type',
        'subject_id',
        'description',
        'properties',
        'ip_address',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actorRoleLabel(): string
    {
        return match ($this->actor_role) {
            'admin' => 'Quản trị viên',
            'staff_spa' => 'Nhân viên Spa',
            'staff_warehouse' => 'Nhân viên Kho',
            'staff' => 'Nhân viên',
            'customer' => 'Khách hàng',
            'system' => 'Hệ thống',
            default => $this->actor_role ?: 'Không xác định',
        };
    }

    public function actorRoleBadgeClass(): string
    {
        return match ($this->actor_role) {
            'admin' => 'bg-purple-100 text-purple-700',
            'staff_spa' => 'bg-teal-100 text-teal-700',
            'staff_warehouse' => 'bg-amber-100 text-amber-800',
            'staff' => 'bg-blue-100 text-blue-700',
            'system' => 'bg-slate-800 text-white',
            default => 'bg-stone-100 text-stone-700',
        };
    }

    public function actionGroup(): string
    {
        return explode('.', (string) $this->action)[0] ?: 'system';
    }

    public function actionLabel(): string
    {
        return match ($this->action) {
            'user.role_updated' => 'Phân quyền tài khoản',
            'user.status_toggled' => 'Khóa / mở khóa tài khoản',
            'order.status_updated' => 'Cập nhật trạng thái đơn',
            'payment.vietqr_reconciled' => 'Đối soát VietQR thủ công',
            'payment.vietqr_webhook_reconciled' => 'Đối soát VietQR tự động',
            'payment.vietqr_deposit_reconciled' => 'Đối soát cọc Spa VietQR',
            'appointment.staff_assigned' => 'Phân công nhân viên Spa',
            'appointment.status_updated' => 'Cập nhật trạng thái lịch Spa',
            'appointment.reminders_sent' => 'Gửi nhắc lịch Spa',
            'product.created' => 'Thêm sản phẩm',
            'product.updated' => 'Cập nhật sản phẩm',
            'product.archived' => 'Ngừng kinh doanh sản phẩm',
            'product.deleted' => 'Xóa sản phẩm',
            'category.created' => 'Thêm danh mục',
            'category.updated' => 'Cập nhật danh mục',
            'category.deleted' => 'Xóa danh mục',
            'spa_service.created' => 'Thêm gói Spa',
            'spa_service.updated' => 'Cập nhật gói Spa',
            'spa_service.archived' => 'Ngừng hoạt động gói Spa',
            'spa_service.deleted' => 'Xóa gói Spa',
            'loyalty.points_earned' => 'Cộng điểm thành viên',
            'loyalty.points_redeemed' => 'Đổi điểm lấy Voucher',
            default => $this->action,
        };
    }

    public function actionBadgeClass(): string
    {
        return match ($this->actionGroup()) {
            'user' => 'bg-purple-50 text-purple-700 ring-purple-200/70',
            'order' => 'bg-orange-50 text-orange-700 ring-orange-200/70',
            'payment' => 'bg-emerald-50 text-emerald-700 ring-emerald-200/70',
            'appointment' => 'bg-teal-50 text-teal-700 ring-teal-200/70',
            'product' => 'bg-blue-50 text-blue-700 ring-blue-200/70',
            'category' => 'bg-indigo-50 text-indigo-700 ring-indigo-200/70',
            'spa_service' => 'bg-cyan-50 text-cyan-700 ring-cyan-200/70',
            'loyalty' => 'bg-amber-50 text-amber-700 ring-amber-200/70',
            default => 'bg-stone-100 text-stone-700 ring-stone-200/70',
        };
    }

    public function subjectLabel(): string
    {
        if (! $this->subject_type) {
            return '—';
        }

        $typeLabel = match ($this->subject_type) {
            User::class => 'Tài khoản',
            Order::class => 'Đơn hàng',
            Appointment::class => 'Lịch hẹn Spa',
            Product::class => 'Sản phẩm',
            Category::class => 'Danh mục',
            SpaService::class => 'Gói Spa',
            Voucher::class => 'Mã giảm giá',
            default => class_basename($this->subject_type),
        };

        return $this->subject_id !== null ? "{$typeLabel} #{$this->subject_id}" : $typeLabel;
    }
}
