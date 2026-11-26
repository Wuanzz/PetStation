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
<body class="bg-gray-100 text-gray-800 flex min-h-screen font-sans">

    <!-- SIDEBAR TRÁI (PHÂN QUYỀN THEO ROLE) -->
    <aside class="w-64 bg-slate-900 text-slate-200 flex flex-col shrink-0">
        <div class="h-16 flex items-center px-6 border-b border-slate-800 font-extrabold text-xl text-orange-400">
            🐾 PetStation <span class="ml-2 text-xs bg-slate-700 text-white px-2 py-0.5 rounded uppercase">{{ Auth::user()->role }}</span>
        </div>

        <nav class="flex-1 px-4 py-6 space-y-1.5 text-sm">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('admin.dashboard') ? 'bg-orange-500/10 text-orange-400 font-semibold' : 'hover:bg-slate-800' }}">
                📊 Tổng quan vận hành
            </a>

            <!-- Nhóm nghiệp vụ chung cho cả STAFF và ADMIN -->
            <p class="px-3 pt-4 pb-1 text-xs font-semibold text-slate-500 uppercase">Vận hành cửa hàng</p>
            <a href="{{ route('admin.orders.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('admin.orders.*') ? 'bg-orange-500/10 text-orange-400 font-semibold' : 'hover:bg-slate-800' }}">📦 Quản lý Đơn hàng</a>
            <a href="{{ route('admin.appointments.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('admin.appointments.*') ? 'bg-orange-500/10 text-orange-400 font-semibold' : 'hover:bg-slate-800' }}">✂️ Lịch hẹn Spa</a>
            <a href="{{ route('admin.pets.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('admin.pets.*') ? 'bg-orange-500/10 text-orange-400 font-semibold' : 'hover:bg-slate-800' }}">🐶 Hồ sơ Thú cưng</a>

            <!-- Nhóm chức năng KHÓA với Staff, CHỈ ADMIN mới thấy -->
            @if(Auth::user()->role === 'admin')
                <p class="px-3 pt-4 pb-1 text-xs font-semibold text-slate-500 uppercase">Quản trị hệ thống (Admin)</p>
                <a href="{{ route('admin.categories.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('admin.categories.*') ? 'bg-orange-500/10 text-orange-400 font-semibold' : 'hover:bg-slate-800' }}">🏷️ Quản lý Danh mục</a>
                <a href="{{ route('admin.products.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('admin.products.*') ? 'bg-orange-500/10 text-orange-400 font-semibold' : 'hover:bg-slate-800' }}">🛍️ Quản lý Sản phẩm</a>
                <a href="{{ route('admin.spa-services.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('admin.spa-services.*') ? 'bg-orange-500/10 text-orange-400 font-semibold' : 'hover:bg-slate-800' }}">🛁 Gói dịch vụ & Bảng giá</a>
                <a href="{{ route('admin.vouchers.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('admin.vouchers.*') ? 'bg-orange-500/10 text-orange-400 font-semibold' : 'hover:bg-slate-800' }}">🎟️ Mã giảm giá (Voucher)</a>
                <a href="{{ route('admin.reviews.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('admin.reviews.*') ? 'bg-orange-500/10 text-orange-400 font-semibold' : 'hover:bg-slate-800' }}">⭐ Kiểm duyệt Đánh giá</a>
                <a href="{{ route('admin.users.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('admin.users.*') ? 'bg-orange-500/10 text-orange-400 font-semibold' : 'hover:bg-slate-800' }}">👥 Phân quyền Tài khoản</a>
            @endif
        </nav>

        <div class="p-4 border-t border-slate-800">
            <a href="{{ route('home') }}" class="block text-center text-xs bg-slate-800 hover:bg-slate-700 py-2 rounded-lg text-slate-300">
                ← Về trang Khách hàng
            </a>
        </div>
    </aside>

    <!-- KHU VỰC LÀM VIỆC CHÍNH -->
    <div class="flex-1 flex flex-col">
        <header class="h-16 bg-white shadow-sm px-6 flex items-center justify-between">
            <h1 class="font-bold text-lg text-gray-800">@yield('header_title', 'Bảng điều khiển')</h1>
            <div class="flex items-center gap-4 text-sm">
                <span>Xin chào, <b>{{ Auth::user()->name }}</b></span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-red-600 hover:underline font-medium">Đăng xuất</button>
                </form>
            </div>
        </header>

        <main class="p-6 flex-1">
            @if(session('success'))
                <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-800 text-sm">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-800 text-sm">{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-800 text-sm"><p class="font-bold">Vui lòng kiểm tra lại:</p><ul class="mt-1 list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif
            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>
</html>
