<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Chỉ quản trị viên mới có quyền xem nhật ký hệ thống.');

        $actionGroups = [
            'user' => 'Tài khoản & phân quyền',
            'order' => 'Đơn hàng',
            'payment' => 'Thanh toán / VietQR',
            'appointment' => 'Lịch hẹn Spa',
            'product' => 'Sản phẩm',
            'category' => 'Danh mục',
            'spa_service' => 'Gói Spa & bảng giá',
            'loyalty' => 'Điểm thành viên',
        ];

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'action_group' => ['nullable', Rule::in(array_keys($actionGroups))],
            'action' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ], [
            'q.max' => 'Từ khóa tìm kiếm không được vượt quá 100 ký tự.',
            'action_group.in' => 'Nhóm hành động không hợp lệ.',
            'date_from.date_format' => 'Ngày bắt đầu không đúng định dạng (YYYY-MM-DD).',
            'date_to.date_format' => 'Ngày kết thúc không đúng định dạng (YYYY-MM-DD).',
            'date_to.after_or_equal' => 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.',
        ]);

        $keyword = trim((string) ($filters['q'] ?? ''));

        $logs = ActivityLog::query()
            ->with('user')
            ->when($keyword !== '', function ($query) use ($keyword): void {
                $query->where(function ($nested) use ($keyword): void {
                    $nested->whereLike('description', "%{$keyword}%")
                        ->orWhereLike('actor_name', "%{$keyword}%")
                        ->orWhereLike('action', "%{$keyword}%")
                        ->orWhereLike('ip_address', "%{$keyword}%");
                });
            })
            ->when($filters['action_group'] ?? null, fn ($query, $group) => $query->where('action', 'like', "{$group}.%"))
            ->when($filters['action'] ?? null, fn ($query, $action) => $query->where('action', $action))
            ->when($filters['date_from'] ?? null, fn ($query, $from) => $query->where('created_at', '>=', Carbon::parse($from)->startOfDay()))
            ->when($filters['date_to'] ?? null, fn ($query, $to) => $query->where('created_at', '<=', Carbon::parse($to)->endOfDay()))
            ->latest('created_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.logs.index', compact('logs', 'actionGroups', 'filters', 'keyword'));
    }
}
