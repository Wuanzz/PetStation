@extends('layouts.admin')

@section('title', 'Quản lý tài khoản - PetStation')
@section('header_title', 'Phân quyền tài khoản')

@section('content')
<div class="space-y-5">
    <form method="GET" action="{{ route('admin.users.index') }}" class="grid gap-3 rounded-2xl border bg-white p-4 shadow-sm sm:grid-cols-[1fr_220px_auto]">
        <input name="q" value="{{ $keyword }}" placeholder="Tìm tên, email hoặc số điện thoại..."
               class="rounded-xl border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
        <select name="role" class="rounded-xl border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
            <option value="">Tất cả vai trò</option>
            <option value="customer" @selected($role === 'customer')>Khách hàng</option>
            <option value="staff_spa" @selected($role === 'staff_spa')>Nhân viên Spa</option>
            <option value="staff_warehouse" @selected($role === 'staff_warehouse')>Nhân viên Kho</option>
            <option value="staff" @selected($role === 'staff')>Tất cả nhân viên</option>
            <option value="admin" @selected($role === 'admin')>Quản trị viên</option>
        </select>
        <button class="rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-bold text-white hover:bg-slate-800">Lọc tài khoản</button>
    </form>

    <div class="overflow-hidden rounded-2xl border bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-5 py-3">Tài khoản</th>
                        <th class="px-5 py-3">Liên hệ</th>
                        <th class="px-5 py-3">Thú cưng</th>
                        <th class="px-5 py-3">Điểm / Hạng</th>
                        <th class="px-5 py-3">Vai trò</th>
                        <th class="px-5 py-3">Trạng thái</th>
                        <th class="px-5 py-3 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($users as $user)
                        <tr class="hover:bg-gray-50">
                            <td class="px-5 py-4"><div class="font-bold text-gray-900">{{ $user->name }}</div><div class="text-xs text-gray-500">{{ $user->email }}</div></td>
                            <td class="px-5 py-4 text-gray-600">{{ $user->phone ?: 'Chưa cập nhật' }}</td>
                            <td class="px-5 py-4 font-semibold">{{ $user->pets_count }}</td>
                            <td class="px-5 py-4">
                                <div class="font-bold text-slate-900">{{ number_format((int) $user->loyalty_points) }} điểm</div>
                                <span class="mt-1 inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $user->loyaltyTierBadgeClass() }}">
                                    {{ $user->loyaltyTierLabel() }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                @if($user->role === 'admin')
                                    <span class="rounded-full bg-purple-100 px-2.5 py-1 text-xs font-bold text-purple-700">Quản trị viên</span>
                                @else
                                    <form method="POST" action="{{ route('admin.users.role', $user) }}" class="flex items-center gap-2">
                                        @csrf @method('PATCH')
                                        @php
                                            $roleKey = $user->accountRoleKey();
                                        @endphp
                                        <select name="role" class="rounded-lg border-gray-300 py-1.5 text-xs">
                                            <option value="customer" @selected($roleKey === 'customer')>Khách hàng</option>
                                            <option value="staff_spa" @selected($roleKey === 'staff_spa')>Nhân viên Spa</option>
                                            <option value="staff_warehouse" @selected($roleKey === 'staff_warehouse')>Nhân viên Kho</option>
                                        </select>
                                        <button class="text-xs font-bold text-blue-600 hover:underline">Lưu</button>
                                    </form>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $user->is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                                    {{ $user->is_active ? 'Đang hoạt động' : 'Đã khóa' }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right">
                                @if(Auth::id() === $user->id)
                                    <span class="text-xs text-gray-400">Tài khoản hiện tại</span>
                                @else
                                    <form method="POST" action="{{ route('admin.users.active', $user) }}" onsubmit="return confirm('{{ $user->is_active ? 'Khóa' : 'Mở khóa' }} tài khoản {{ addslashes($user->name) }}?')">
                                        @csrf @method('PATCH')
                                        <button class="rounded-lg px-3 py-2 text-xs font-bold {{ $user->is_active ? 'bg-red-50 text-red-700 hover:bg-red-100' : 'bg-green-50 text-green-700 hover:bg-green-100' }}">
                                            {{ $user->is_active ? 'Khóa tài khoản' : 'Mở khóa' }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><x-empty-state icon="👥" title="Không tìm thấy tài khoản" description="Thử từ khóa hoặc vai trò khác để tìm đúng tài khoản." :href="route('admin.users.index')" action="Đặt lại bộ lọc" compact /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($users->hasPages())
            <div class="border-t px-5 py-4">{{ $users->links() }}</div>
        @endif
    </div>
</div>
@endsection
