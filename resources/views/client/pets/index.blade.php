@extends('layouts.client')

@section('title', 'Hồ sơ thú cưng của tôi | PetStation')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm font-bold text-orange-600">GÓC CỦA CÁC BÉ</p>
            <h1 class="mt-1 text-3xl font-black text-slate-900">Hồ sơ thú cưng của tôi</h1>
            <p class="mt-1 text-sm text-stone-500">Lưu thông tin chăm sóc và chọn một bé đồng hành trên màn hình.</p>
        </div>
        <a href="{{ route('my-pets.create') }}" class="rounded-xl bg-orange-500 px-5 py-3 text-center text-sm font-black text-white shadow-lg shadow-orange-100 transition hover:-translate-y-0.5 hover:bg-orange-600">+ Thêm thú cưng</a>
    </div>

    <section class="mb-8 rounded-2xl border border-stone-200 bg-white p-5 shadow-sm">
        <div class="flex items-center gap-3">
            <span class="grid h-10 w-10 place-items-center rounded-xl bg-teal-50 text-xl">☎</span>
            <div>
                <h2 class="font-black">Thông tin liên hệ nhanh</h2>
                <p class="text-xs text-stone-500">Dùng mặc định khi giao hàng và liên hệ chăm sóc.</p>
            </div>
        </div>
        <form method="POST" action="{{ route('my-pets.profile') }}" class="mt-4 grid gap-4 md:grid-cols-[1fr_2fr_auto] md:items-start">
            @csrf
            @method('PATCH')
            <label>
                <span class="text-xs font-bold text-stone-600">Số điện thoại</span>
                <input name="phone" value="{{ old('phone', Auth::user()->phone) }}" class="mt-1 w-full rounded-xl border-stone-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                @error('phone')
                    <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
                @enderror
            </label>
            <label>
                <span class="text-xs font-bold text-stone-600">Địa chỉ giao hàng mặc định</span>
                <input name="address" value="{{ old('address', Auth::user()->address) }}" class="mt-1 w-full rounded-xl border-stone-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                @error('address')
                    <span class="mt-1 block text-xs text-red-600">{{ $message }}</span>
                @enderror
            </label>
            <button class="mt-5 rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-bold text-white hover:bg-slate-800">Cập nhật</button>
        </form>
    </section>

    @if($pets->isEmpty())
        <div class="rounded-3xl border-2 border-dashed border-orange-200 bg-orange-50/60 px-6 py-16 text-center">
            <div class="text-6xl">🐾</div>
            <h2 class="mt-4 text-xl font-black">Bạn chưa có hồ sơ thú cưng</h2>
            <p class="mt-2 text-sm text-stone-600">Tạo hồ sơ đầu tiên để mở khóa người bạn đồng hành ảo.</p>
            <a href="{{ route('my-pets.create') }}" class="mt-5 inline-flex rounded-xl bg-orange-500 px-5 py-2.5 text-sm font-bold text-white">Tạo hồ sơ ngay</a>
        </div>
    @else
        <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
            @foreach($pets as $pet)
                @php
                    $type = config('pets.types.' . $pet->virtual_pet_type);
                @endphp
                <article class="relative overflow-hidden rounded-3xl border bg-white shadow-sm transition-all hover:-translate-y-1 hover:shadow-lg {{ $pet->is_active_pet ? 'border-orange-400 ring-4 ring-orange-100' : 'border-stone-200' }}" x-data="{ action: 'happy', imageOk: true }">
                    <div class="h-2 bg-gradient-to-r {{ $pet->species === 'cat' ? 'from-amber-400 to-orange-500' : 'from-teal-500 to-orange-500' }}"></div>
                    <div class="relative bg-gradient-to-br from-orange-50 via-white to-teal-50 p-5">
                        <div class="absolute right-4 top-4 rounded-xl bg-white/90 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-stone-500 shadow-sm">
                            PET ID · #{{ str_pad((string) $pet->id, 5, '0', STR_PAD_LEFT) }}
                        </div>
                        <div class="mt-6 flex flex-col items-center gap-4 sm:flex-row sm:items-end">
                            <div class="shrink-0">
                            <div class="grid h-36 w-40 place-items-center overflow-hidden rounded-2xl border-2 border-dashed border-orange-200 bg-amber-50 p-2 shadow-inner" style="background-image: radial-gradient(circle at 20% 25%, rgba(255,255,255,.9) 0 3px, transparent 4px), linear-gradient(to top, rgba(134,239,172,.45) 0 27%, rgba(255,251,235,.94) 27% 100%); background-size: 28px 28px, 100% 100%;">
                                <img x-show="imageOk" :src="`{{ asset('images/pets/'.$pet->virtual_pet_type) }}/${action}.gif`" x-on:load="imageOk = true" x-on:error="imageOk = false" :alt="@js($pet->name) + ' · ' + action" class="h-full w-full object-contain">
                                <div x-show="!imageOk" x-cloak class="text-center">
                                    <span class="text-5xl">{{ $type['emoji'] ?? ($pet->species === 'cat' ? '🐱' : '🐶') }}</span>
                                    <p class="mt-1 text-[10px] font-bold text-orange-700">{{ $type['name'] ?? $pet->name }}</p>
                                </div>
                            </div>
                            <div class="mt-2 grid grid-cols-4 gap-1" aria-label="Thử hành động của {{ $pet->name }}">@foreach(['walking'=>'Đi dạo','idle'=>'Nghỉ','happy'=>'Vui','sleeping'=>'Ngủ'] as $state => $label)<button type="button" x-on:click="action = @js($state); imageOk = true" :aria-pressed="action === @js($state)" class="rounded-md px-1 py-1.5 text-[9px] font-bold transition" :class="action === @js($state) ? 'bg-orange-500 text-white' : 'bg-white/90 text-stone-600 hover:bg-orange-100'">{{ $label }}</button>@endforeach</div>
                            </div>
                            <div class="min-w-0 self-stretch pb-1 text-center sm:self-auto sm:text-left">
                                <span class="rounded-full px-2.5 py-1 text-[10px] font-black uppercase {{ $pet->species === 'cat' ? 'bg-amber-100 text-amber-800' : 'bg-teal-100 text-teal-800' }}">
                                    {{ $pet->species === 'cat' ? 'Mèo' : 'Chó' }}
                                </span>
                                <h2 class="mt-2 truncate text-2xl font-black text-slate-900">{{ $pet->name }}</h2>
                                <p class="mt-1 line-clamp-2 text-sm font-semibold text-stone-500">{{ $pet->breed ?: ($type['name'] ?? 'Chưa cập nhật giống') }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="p-5">
                        @if($pet->is_active_pet)
                            <div class="mb-4 flex items-center gap-2 rounded-xl border border-orange-200 bg-orange-50 p-3 text-xs font-black text-orange-700">
                                <span class="grid h-7 w-7 place-items-center rounded-full bg-orange-500 text-white">★</span> Đang đồng hành trên màn hình
                            </div>
                        @endif
                        <dl class="grid grid-cols-2 gap-3">
                            <div class="rounded-xl bg-stone-50 p-3">
                                <dt class="text-[10px] font-bold uppercase tracking-wider text-stone-400">Tuổi</dt>
                                <dd class="mt-1 text-sm font-black">
                                    @if($pet->age_months === null)
                                        Chưa cập nhật
                                    @elseif($pet->age_months >= 12)
                                        {{ intdiv($pet->age_months, 12) }} tuổi {{ $pet->age_months % 12 ? ($pet->age_months % 12).' tháng' : '' }}
                                    @else
                                        {{ $pet->age_months }} tháng
                                    @endif
                                </dd>
                            </div>
                            <div class="rounded-xl bg-stone-50 p-3">
                                <dt class="text-[10px] font-bold uppercase tracking-wider text-stone-400">Cân nặng</dt>
                                <dd class="mt-1 text-sm font-black">{{ number_format((float) $pet->weight_kg, 2, ',', '.') }} kg</dd>
                            </div>
                        </dl>
                        <div class="mt-3 min-h-16 rounded-xl border border-amber-100 bg-amber-50/70 p-3 text-xs leading-5 text-amber-900">
                            <b>🩺 Ghi chú sức khỏe:</b> {{ $pet->health_note ?: 'Chưa có lưu ý đặc biệt.' }}
                        </div>
                        <div class="mt-5 flex flex-wrap gap-2 border-t border-stone-100 pt-4">
                            @unless($pet->is_active_pet)
                                <form method="POST" action="{{ route('my-pets.activate', $pet) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="rounded-xl bg-orange-500 px-3 py-2 text-xs font-bold text-white hover:bg-orange-600">Chọn đồng hành</button>
                                </form>
                            @endunless
                            <a href="{{ route('my-pets.edit', $pet) }}" class="rounded-xl border border-stone-300 px-3 py-2 text-xs font-bold text-slate-700 hover:bg-stone-50">Chỉnh sửa</a>
                            <form method="POST" action="{{ route('my-pets.destroy', $pet) }}" onsubmit="return confirm('Bạn chắc chắn muốn xóa hồ sơ của {{ addslashes($pet->name) }}?')">
                                @csrf
                                @method('DELETE')
                                <button class="rounded-xl px-3 py-2 text-xs font-bold text-red-600 hover:bg-red-50">Xóa</button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
@endsection
