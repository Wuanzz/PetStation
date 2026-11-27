<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Quản trị hệ thống - PetStation')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak]{display:none!important}</style>
    @stack('head')
</head>
<body x-data="{ sidebarOpen: false }" class="min-h-screen bg-stone-100 font-sans text-slate-800 antialiased">
    @php
        $pendingOrdersCount = \App\Models\Order::where('order_status', 'pending')->count();
        $todayAppointmentsCount = \App\Models\Appointment::whereDate('appointment_date', today())->where('status', '!=', 'cancelled')->count();
        $navClass = 'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition';
        $activeClass = 'bg-orange-500 text-white shadow-lg shadow-orange-950/30';
        $idleClass = 'text-slate-300 hover:bg-slate-800 hover:text-white';
    @endphp

    <div x-cloak x-show="sidebarOpen" x-transition.opacity x-on:click="sidebarOpen = false" class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-sm lg:hidden"></div>

    <aside class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col bg-slate-900 text-slate-200 shadow-2xl transition-transform duration-300 lg:translate-x-0" :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">
        <div class="flex h-20 items-center justify-between border-b border-slate-800 px-5">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3"><span class="grid h-11 w-11 place-items-center rounded-2xl bg-orange-500 text-xl shadow-lg shadow-orange-950/40">🐾</span><span><span class="block text-lg font-black text-white">Pet<span class="text-orange-400">Station</span></span><span class="text-[10px] font-bold uppercase tracking-[0.18em] text-slate-500">Trung tâm vận hành</span></span></a>
            <button type="button" x-on:click="sidebarOpen = false" class="grid h-9 w-9 place-items-center rounded-xl text-slate-400 hover:bg-slate-800 lg:hidden" aria-label="Đóng menu">✕</button>
        </div>

        <nav class="flex-1 overflow-y-auto px-4 py-5">
            <a href="{{ route('admin.dashboard') }}" class="{{ $navClass }} {{ request()->routeIs('admin.dashboard') ? $activeClass : $idleClass }}"><span class="grid h-8 w-8 place-items-center rounded-lg bg-white/10">▦</span><span>Tổng quan vận hành</span></a>

            <p class="px-3 pb-2 pt-7 text-[10px] font-black uppercase tracking-[0.2em] text-slate-500">Vận hành hằng ngày</p>
            <div class="space-y-1">
                <a href="{{ route('admin.orders.index') }}" class="{{ $navClass }} {{ request()->routeIs('admin.orders.*') ? $activeClass : $idleClass }}"><span class="grid h-8 w-8 place-items-center rounded-lg bg-white/10">📦</span><span class="min-w-0 flex-1">Đơn hàng</span>@if($pendingOrdersCount > 0)<span class="min-w-6 rounded-full bg-white px-1.5 py-0.5 text-center text-[10px] font-black text-orange-600">{{ $pendingOrdersCount > 99 ? '99+' : $pendingOrdersCount }}</span>@endif</a>
                <a href="{{ route('admin.appointments.index') }}" class="{{ $navClass }} {{ request()->routeIs('admin.appointments.*') ? 'bg-teal-600 text-white shadow-lg shadow-teal-950/30' : $idleClass }}"><span class="grid h-8 w-8 place-items-center rounded-lg bg-white/10">✂️</span><span class="min-w-0 flex-1">Lịch hẹn Spa</span>@if($todayAppointmentsCount > 0)<span class="min-w-6 rounded-full bg-teal-100 px-1.5 py-0.5 text-center text-[10px] font-black text-teal-800">{{ $todayAppointmentsCount }}</span>@endif</a>
                <a href="{{ route('admin.pets.index') }}" class="{{ $navClass }} {{ request()->routeIs('admin.pets.*') ? $activeClass : $idleClass }}"><span class="grid h-8 w-8 place-items-center rounded-lg bg-white/10">🐶</span><span>Hồ sơ thú cưng</span></a>
            </div>

            @if(Auth::user()->role === 'admin')
                <p class="px-3 pb-2 pt-7 text-[10px] font-black uppercase tracking-[0.2em] text-slate-500">Quản trị hệ thống</p>
                <div class="space-y-1">
                    <a href="{{ route('admin.categories.index') }}" class="{{ $navClass }} {{ request()->routeIs('admin.categories.*') ? $activeClass : $idleClass }}"><span class="grid h-8 w-8 place-items-center rounded-lg bg-white/10">🏷️</span><span>Danh mục</span></a>
                    <a href="{{ route('admin.products.index') }}" class="{{ $navClass }} {{ request()->routeIs('admin.products.*') ? $activeClass : $idleClass }}"><span class="grid h-8 w-8 place-items-center rounded-lg bg-white/10">🛍️</span><span>Sản phẩm</span></a>
                    <a href="{{ route('admin.spa-services.index') }}" class="{{ $navClass }} {{ request()->routeIs('admin.spa-services.*') ? 'bg-teal-600 text-white shadow-lg shadow-teal-950/30' : $idleClass }}"><span class="grid h-8 w-8 place-items-center rounded-lg bg-white/10">🛁</span><span>Gói Spa & bảng giá</span></a>
                    <a href="{{ route('admin.vouchers.index') }}" class="{{ $navClass }} {{ request()->routeIs('admin.vouchers.*') ? $activeClass : $idleClass }}"><span class="grid h-8 w-8 place-items-center rounded-lg bg-white/10">🎟️</span><span>Mã giảm giá</span></a>
                    <a href="{{ route('admin.reviews.index') }}" class="{{ $navClass }} {{ request()->routeIs('admin.reviews.*') ? $activeClass : $idleClass }}"><span class="grid h-8 w-8 place-items-center rounded-lg bg-white/10">⭐</span><span>Kiểm duyệt đánh giá</span></a>
                    <a href="{{ route('admin.users.index') }}" class="{{ $navClass }} {{ request()->routeIs('admin.users.*') ? $activeClass : $idleClass }}"><span class="grid h-8 w-8 place-items-center rounded-lg bg-white/10">👥</span><span>Tài khoản & phân quyền</span></a>
                </div>
            @endif
        </nav>

        <div class="border-t border-slate-800 p-4"><div class="flex items-center gap-3 rounded-2xl bg-slate-800/80 p-3"><span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-teal-600 font-black text-white">{{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</span><div class="min-w-0"><p class="truncate text-sm font-bold text-white">{{ Auth::user()->name }}</p><p class="text-[10px] font-bold uppercase tracking-wider text-teal-300">{{ Auth::user()->role === 'admin' ? 'Quản trị viên' : 'Nhân viên' }}</p></div></div></div>
    </aside>

    <div class="min-h-screen lg:pl-72">
        <header class="sticky top-0 z-30 flex min-h-20 items-center justify-between border-b border-stone-200/80 bg-white/90 px-4 shadow-sm backdrop-blur-xl sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-3"><button type="button" x-on:click="sidebarOpen = true" class="grid h-11 w-11 shrink-0 place-items-center rounded-xl border border-stone-200 text-slate-700 lg:hidden" aria-label="Mở menu">☰</button><div class="min-w-0"><p class="text-[10px] font-black uppercase tracking-[0.18em] text-orange-600">PetStation Admin</p><h1 class="truncate text-lg font-black text-slate-900 sm:text-xl">@yield('header_title', 'Bảng điều khiển')</h1></div></div>
            <div class="flex items-center gap-2 sm:gap-3"><a href="{{ route('home') }}" target="_blank" class="hidden items-center gap-2 rounded-xl border border-stone-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 transition hover:border-teal-200 hover:bg-teal-50 hover:text-teal-700 sm:inline-flex"><span>↗</span> Xem trang khách hàng</a><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="rounded-xl bg-slate-900 px-3 py-2.5 text-xs font-bold text-white transition hover:bg-red-600 sm:px-4 sm:text-sm">Đăng xuất</button></form></div>
        </header>

        <main class="p-4 sm:p-6 lg:p-8">
            @if(session('success'))<div class="mb-5 rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm font-medium text-teal-800">{{ session('success') }}</div>@endif
            @if(session('error'))<div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">{{ session('error') }}</div>@endif
            @if($errors->any())<div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><p class="font-black">Vui lòng kiểm tra lại:</p><ul class="mt-1 list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            @yield('content')
        </main>
    </div>
    @stack('scripts')
</body>
</html>
