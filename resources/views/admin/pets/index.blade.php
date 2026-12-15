@extends('layouts.admin')

@section('title', 'Tra cứu hồ sơ thú cưng - PetStation')
@section('header_title', 'Tra cứu hồ sơ thú cưng')

@section('content')
<div class="space-y-5">
    <form method="GET" action="{{ route('admin.pets.index') }}" class="flex flex-col gap-3 rounded-2xl border bg-white p-4 shadow-sm sm:flex-row">
        <input name="q" value="{{ $keyword }}" placeholder="Tìm tên bé, giống, tên hoặc SĐT chủ..."
               class="flex-1 rounded-xl border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
        <button class="rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-bold text-white hover:bg-slate-800">Tìm kiếm</button>
        @if($keyword !== '')
            <a href="{{ route('admin.pets.index') }}" class="rounded-xl border border-gray-300 px-5 py-2.5 text-center text-sm font-semibold">Xóa lọc</a>
        @endif
    </form>

    <div class="overflow-hidden rounded-2xl border bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-5 py-3">Thú cưng</th>
                        <th class="px-5 py-3">Chủ sở hữu</th>
                        <th class="px-5 py-3">Tuổi / Cân nặng</th>
                        <th class="px-5 py-3">Nhân vật ảo</th>
                        <th class="px-5 py-3">Lưu ý sức khỏe</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($pets as $pet)
                        <tr class="hover:bg-gray-50">
                            <td class="px-5 py-4">
                                <div class="font-bold text-gray-900">{{ $pet->species === 'cat' ? '🐱' : '🐶' }} {{ $pet->name }}</div>
                                <div class="mt-1 text-xs text-gray-500">{{ $pet->breed ?: 'Chưa cập nhật giống' }} @if($pet->is_active_pet) · <span class="font-semibold text-orange-600">Đại diện</span> @endif</div>
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-semibold">{{ $pet->user->name }}</div>
                                <div class="text-xs text-gray-500">{{ $pet->user->phone ?: 'Chưa có SĐT' }} · {{ $pet->user->email }}</div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-gray-600">
                                {{ $pet->age_months !== null ? $pet->age_months . ' tháng' : '—' }} / {{ number_format((float) $pet->weight_kg, 2, ',', '.') }} kg
                            </td>
                            <td class="px-5 py-4 text-xs text-gray-600">{{ config('pets.types.' . $pet->resolvedVirtualPetType() . '.name', $pet->virtual_pet_type) }}</td>
                            <td class="max-w-sm px-5 py-4">
                                @if($pet->health_note)
                                    <div class="rounded-lg border border-red-200 bg-red-50 p-2.5 font-semibold text-red-700">⚠ {{ $pet->health_note }}</div>
                                @else
                                    <span class="text-gray-400">Không có lưu ý</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-empty-state title="Không tìm thấy hồ sơ thú cưng" description="Thử một từ khóa khác hoặc xóa bộ lọc tìm kiếm hiện tại." :href="route('admin.pets.index')" action="Xóa bộ lọc" compact /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($pets->hasPages())
            <div class="border-t px-5 py-4">{{ $pets->links() }}</div>
        @endif
    </div>
</div>
@endsection
