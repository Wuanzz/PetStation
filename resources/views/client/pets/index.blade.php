@extends('layouts.client')

@section('title', 'Hồ sơ thú cưng của tôi - PetStation')

@section('content')
<div class="mx-auto max-w-7xl space-y-8 px-4 py-10 sm:px-6 lg:px-8">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm font-semibold text-orange-600">Góc của các bé</p>
            <h1 class="text-3xl font-extrabold text-gray-900">Hồ sơ thú cưng của tôi</h1>
            <p class="mt-2 text-sm text-gray-600">Quản lý thông tin chăm sóc và chọn một bé đồng hành trên màn hình.</p>
        </div>
        <a href="{{ route('my-pets.create') }}" class="rounded-xl bg-orange-500 px-5 py-2.5 text-center text-sm font-bold text-white shadow-sm hover:bg-orange-600">+ Thêm thú cưng</a>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">{{ session('error') }}</div>
    @endif

    <section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
        <h2 class="font-bold text-gray-900">Thông tin liên hệ nhanh</h2>
        <p class="mt-1 text-xs text-gray-500">Dùng làm thông tin mặc định khi giao hàng và liên hệ chăm sóc.</p>
        <form method="POST" action="{{ route('my-pets.profile') }}" class="mt-4 grid gap-4 md:grid-cols-[1fr_2fr_auto] md:items-start">
            @csrf
            @method('PATCH')
            <div>
                <label for="phone" class="block text-xs font-semibold text-gray-600">Số điện thoại</label>
                <input id="phone" name="phone" value="{{ old('phone', Auth::user()->phone) }}" class="mt-1 w-full rounded-xl border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                @error('phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="address" class="block text-xs font-semibold text-gray-600">Địa chỉ giao hàng mặc định</label>
                <input id="address" name="address" value="{{ old('address', Auth::user()->address) }}" class="mt-1 w-full rounded-xl border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                @error('address') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <button class="mt-5 rounded-xl bg-gray-900 px-5 py-2.5 text-sm font-bold text-white hover:bg-gray-800">Cập nhật</button>
        </form>
    </section>

    @if($pets->isEmpty())
        <div class="rounded-3xl border-2 border-dashed border-orange-200 bg-orange-50/60 px-6 py-14 text-center">
            <div class="text-6xl">🐾</div>
            <h2 class="mt-4 text-xl font-bold text-gray-900">Bạn chưa có hồ sơ thú cưng</h2>
            <p class="mt-2 text-sm text-gray-600">Tạo hồ sơ đầu tiên để mở khóa người bạn đồng hành ảo.</p>
            <a href="{{ route('my-pets.create') }}" class="mt-5 inline-block rounded-xl bg-orange-500 px-5 py-2.5 text-sm font-bold text-white">Tạo hồ sơ ngay</a>
        </div>
    @else
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($pets as $pet)
                @php $type = config('pets.types.' . $pet->virtual_pet_type); @endphp
                <article class="relative overflow-hidden rounded-2xl border {{ $pet->is_active_pet ? 'border-orange-400 ring-2 ring-orange-100' : 'border-gray-100' }} bg-white p-5 shadow-sm">
                    @if($pet->is_active_pet)
                        <span class="absolute right-3 top-3 rounded-full bg-orange-100 px-2.5 py-1 text-[11px] font-bold text-orange-700">⭐ Bé đại diện</span>
                    @endif
                    <div class="flex items-center gap-4">
                        <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-orange-50 text-4xl">{{ $type['emoji'] ?? ($pet->species === 'cat' ? '🐱' : '🐶') }}</div>
                        <div>
                            <h2 class="text-xl font-extrabold text-gray-900">{{ $pet->name }}</h2>
                            <p class="text-sm text-gray-500">{{ $pet->breed ?: ($type['name'] ?? 'Chưa cập nhật giống') }}</p>
                        </div>
                    </div>
                    <dl class="mt-5 grid grid-cols-2 gap-3 rounded-xl bg-gray-50 p-3 text-sm">
                        <div><dt class="text-xs text-gray-500">Tuổi</dt><dd class="font-semibold">{{ $pet->age_months !== null ? $pet->age_months . ' tháng' : 'Chưa cập nhật' }}</dd></div>
                        <div><dt class="text-xs text-gray-500">Cân nặng</dt><dd class="font-semibold">{{ number_format((float) $pet->weight_kg, 2, ',', '.') }} kg</dd></div>
                    </dl>
                    @if($pet->health_note)
                        <p class="mt-3 rounded-lg bg-amber-50 p-2.5 text-xs text-amber-800"><b>Lưu ý:</b> {{ $pet->health_note }}</p>
                    @endif
                    <div class="mt-5 flex flex-wrap gap-2 border-t pt-4">
                        @unless($pet->is_active_pet)
                            <form method="POST" action="{{ route('my-pets.activate', $pet) }}">
                                @csrf @method('PATCH')
                                <button class="rounded-lg bg-orange-500 px-3 py-2 text-xs font-bold text-white hover:bg-orange-600">Chọn làm đại diện</button>
                            </form>
                        @endunless
                        <a href="{{ route('my-pets.edit', $pet) }}" class="rounded-lg border border-gray-300 px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50">Sửa</a>
                        <form method="POST" action="{{ route('my-pets.destroy', $pet) }}" onsubmit="return confirm('Bạn chắc chắn muốn xóa hồ sơ của {{ addslashes($pet->name) }}?')">
                            @csrf @method('DELETE')
                            <button class="rounded-lg px-3 py-2 text-xs font-semibold text-red-600 hover:bg-red-50">Xóa</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
@endsection
