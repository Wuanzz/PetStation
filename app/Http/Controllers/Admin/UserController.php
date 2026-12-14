<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SpaScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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
                    $query->where('name', 'like', "%{$keyword}%")
                        ->orWhere('email', 'like', "%{$keyword}%")
                        ->orWhere('phone', 'like', "%{$keyword}%");
                });
            })
            ->when(in_array($role, ['customer', 'staff', 'admin'], true), fn ($query) => $query->where('role', $role))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'keyword', 'role'));
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        abort_if($user->role === 'admin', 403, 'Không thể thay đổi vai trò của quản trị viên.');

        $validated = $request->validate([
            'role' => ['required', Rule::in(['customer', 'staff'])],
        ], [
            'role.required' => 'Vui lòng chọn vai trò.',
            'role.in' => 'Chỉ có thể chuyển đổi giữa khách hàng và nhân viên.',
        ]);

        DB::transaction(function () use ($user, $validated) {
            app(SpaScheduleService::class)->lockCoordinator();
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($locked->role === 'staff' && $validated['role'] !== 'staff') {
                $this->assertNoLiveAssignments($locked);
            }
            $locked->update($validated);
        });

        return back()->with('success', "Đã cập nhật vai trò của {$user->name}.");
    }

    private function assertNoLiveAssignments(User $user): void
    {
        if ($user->assignedAppointments()->whereNotIn('status', ['completed', 'cancelled'])->exists()) {
            throw ValidationException::withMessages(['staff_id' => 'Cần bàn giao các lịch chưa kết thúc trước.']);
        }
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return back()->with('error', 'Bạn không thể tự khóa tài khoản đang đăng nhập.');
        }

        DB::transaction(function () use ($user) {
            app(SpaScheduleService::class)->lockCoordinator();
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($locked->is_active) {
                $this->assertNoLiveAssignments($locked);
            }
            $locked->update(['is_active' => ! $locked->is_active]);
            $user->refresh();
        });
        $status = $user->is_active ? 'mở khóa' : 'khóa';

        return back()->with('success', "Đã {$status} tài khoản {$user->name}.");
    }
}
