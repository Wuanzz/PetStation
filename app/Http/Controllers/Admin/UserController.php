<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $keyword = trim((string) $request->input('q'));
        $role = $request->input('role');

        $users = User::query()
            ->withCount('pets')
            ->when($keyword !== '', function ($query) use ($keyword): void {
                $query->where(function ($query) use ($keyword): void {
                    $query->whereLike('name', "%{$keyword}%")
                        ->orWhereLike('email', "%{$keyword}%")
                        ->orWhereLike('phone', "%{$keyword}%");
                });
            })
            ->when(in_array($role, ['customer', 'staff', 'admin', 'staff_spa', 'staff_warehouse'], true), function ($query) use ($role): void {
                match ($role) {
                    'staff_spa' => $query->spaStaff(),
                    'staff_warehouse' => $query->warehouseStaff(),
                    default => $query->where('role', $role),
                };
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'keyword', 'role'));
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        abort_if($user->isAdmin(), 403, 'Không thể thay đổi vai trò của quản trị viên.');

        $validated = $request->validate([
            'role' => ['required', Rule::in(['customer', 'staff', 'staff_spa', 'staff_warehouse'])],
            'staff_department' => [
                Rule::requiredIf($request->input('role') === User::ROLE_STAFF),
                'nullable',
                Rule::in(User::DEPARTMENTS),
            ],
        ], [
            'role.required' => 'Vui lòng chọn vai trò.',
            'role.in' => 'Vai trò được chọn không hợp lệ.',
            'staff_department.required' => 'Vui lòng chọn bộ phận nghiệp vụ cho nhân viên.',
            'staff_department.in' => 'Bộ phận nhân viên không hợp lệ.',
        ]);

        $payload = match ($validated['role']) {
            'staff_spa' => ['role' => User::ROLE_STAFF, 'staff_department' => User::DEPARTMENT_SPA],
            'staff_warehouse' => ['role' => User::ROLE_STAFF, 'staff_department' => User::DEPARTMENT_WAREHOUSE],
            User::ROLE_STAFF => ['role' => User::ROLE_STAFF, 'staff_department' => $validated['staff_department']],
            default => ['role' => User::ROLE_CUSTOMER, 'staff_department' => null],
        };

        $oldRole = $user->role;
        $oldDepartment = $user->staff_department;
        $oldRoleLabel = $user->roleLabel();

        $user->update($payload);

        if ($oldRole !== $user->role || $oldDepartment !== $user->staff_department) {
            $newRoleLabel = $user->roleLabel();

            ActivityLogger::log(
                action: 'user.role_updated',
                description: "Cập nhật vai trò tài khoản {$user->name} ({$user->email}): {$oldRoleLabel} -> {$newRoleLabel}",
                subject: $user,
                properties: [
                    'old' => [
                        'role' => $oldRole,
                        'staff_department' => $oldDepartment,
                        'label' => $oldRoleLabel,
                    ],
                    'new' => [
                        'role' => $user->role,
                        'staff_department' => $user->staff_department,
                        'label' => $newRoleLabel,
                    ],
                ],
                actor: $request->user(),
            );
        }

        return back()->with('success', "Đã cập nhật vai trò của {$user->name}.");
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return back()->with('error', 'Bạn không thể tự khóa tài khoản đang đăng nhập.');
        }

        $oldActive = (bool) $user->is_active;
        $user->update(['is_active' => ! $user->is_active]);
        $status = $user->is_active ? 'mở khóa' : 'khóa';

        ActivityLogger::log(
            action: 'user.status_toggled',
            description: ($user->is_active ? 'Mở khóa' : 'Khóa')." tài khoản {$user->name} ({$user->email})",
            subject: $user,
            properties: [
                'old' => ['is_active' => $oldActive],
                'new' => ['is_active' => (bool) $user->is_active],
            ],
            actor: $request->user(),
        );

        return back()->with('success', "Đã {$status} tài khoản {$user->name}.");
    }
}
