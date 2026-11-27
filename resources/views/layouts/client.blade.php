<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="@yield('meta_description', 'PetStation - Trạm mua sắm phụ kiện và đặt lịch Spa chăm sóc thú cưng trực tuyến')">
    <meta name="robots" content="@yield('meta_robots', 'index, follow')">
    <link rel="canonical" href="@yield('canonical_url', url()->current())">
    <title>@yield('title', 'PetStation - Phụ kiện & Spa Thú Cưng')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak]{display:none!important}</style>
    @stack('head')
</head>
<body class="bg-amber-50/30 text-gray-800 flex flex-col min-h-screen font-sans">

    <!-- HEADER KHÁCH HÀNG -->
    <header class="bg-white shadow-sm sticky top-0 z-40 border-b border-orange-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <!-- Logo -->
            <a href="{{ route('home') }}" class="flex items-center gap-2 font-extrabold text-2xl text-orange-600 tracking-tight">
                <span>🐾</span> <span>Pet<span class="text-gray-800">Station</span></span>
            </a>

            <!-- Thanh tìm kiếm -->
            <form action="{{ route('shop.index') }}" method="GET" class="hidden md:flex flex-1 max-w-md">
                <input type="text" name="q" placeholder="Tìm thức ăn, sữa tắm, đồ chơi cho bé..."
                       class="w-full rounded-l-full border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                <button type="submit" class="bg-orange-500 hover:bg-orange-600 text-white px-5 rounded-r-full text-sm font-medium">
                    Tìm
                </button>
            </form>

            <!-- Menu & Hành động -->
            <nav class="flex items-center gap-4 text-sm font-medium">
                <a href="{{ route('shop.index') }}" class="{{ request()->routeIs('shop.*') ? 'text-orange-600' : 'hover:text-orange-600' }}">Cửa hàng</a>
                <a href="{{ route('spa.index') }}" class="{{ request()->routeIs('spa.*') ? 'text-teal-700' : 'text-teal-600 hover:text-teal-700' }} font-semibold">Đặt lịch Spa</a>
                @php
                    $cartCount = collect(session('cart', []))->sum(fn ($item) => max(0, (int) ($item['quantity'] ?? 0)));
                @endphp
                <a href="{{ route('cart.index') }}" class="relative inline-flex items-center gap-1 {{ request()->routeIs('cart.*', 'checkout.*') ? 'text-orange-600' : 'hover:text-orange-600' }}" aria-label="Giỏ hàng có {{ $cartCount }} sản phẩm">
                    <span class="text-lg">🛒</span><span class="hidden sm:inline">Giỏ hàng</span>
                    @if($cartCount > 0)
                        <span class="absolute -top-2 -right-3 min-w-5 h-5 px-1 rounded-full bg-orange-500 text-white text-[10px] font-black flex items-center justify-center">{{ $cartCount > 99 ? '99+' : $cartCount }}</span>
                    @endif
                </a>

                @auth
                    <a href="{{ route('my-orders.index') }}" class="{{ request()->routeIs('my-orders.*') ? 'text-orange-600' : 'hover:text-orange-600' }}">Đơn hàng</a>
                    <a href="{{ route('my-appointments.index') }}" class="{{ request()->routeIs('my-appointments.*') ? 'text-teal-700' : 'hover:text-teal-700' }}">Lịch Spa</a>
                    <a href="{{ route('my-pets.index') }}" class="{{ request()->routeIs('my-pets.*') ? 'text-orange-600' : 'hover:text-orange-600' }}">Thú cưng của tôi</a>
                    @if(in_array(Auth::user()->role, ['admin', 'staff']))
                        <a href="{{ route('admin.dashboard') }}" class="bg-gray-800 text-white px-3 py-1.5 rounded-lg text-xs">
                            Trang Quản Trị
                        </a>
                    @endif
                    <span class="text-gray-600 hidden sm:inline">Chào, <b>{{ Auth::user()->name }}</b></span>
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="text-red-500 hover:underline text-xs">Đăng xuất</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="text-gray-700 hover:text-orange-600">Đăng nhập</a>
                    <a href="{{ route('register') }}" class="bg-orange-500 hover:bg-orange-600 text-white px-4 py-2 rounded-full">Đăng ký</a>
                @endauth
            </nav>
        </div>
    </header>

    <!-- NỘI DUNG CHÍNH -->
    <main class="flex-1">
        @if(session('error'))<div class="max-w-7xl mx-auto px-4 pt-5"><div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-700 text-sm">{{ session('error') }}</div></div>@endif
        @yield('content')
    </main>

    <!-- LỚP PHỦ THÚ CƯNG ẢO TƯƠNG TÁC (VIRTUAL SCREEN PET) -->
    @php $activePet = Auth::check() ? Auth::user()->activePet : null; @endphp
    <x-virtual-pet :pet="$activePet" />

    <!-- FOOTER -->
    <footer class="bg-gray-900 text-gray-300 mt-16 py-8 text-sm">
        <div class="max-w-7xl mx-auto px-4 flex flex-col md:flex-row justify-between items-center gap-4">
            <div>
                <p class="font-bold text-white text-lg">🐾 PetStation</p>
                <p class="text-gray-400 text-xs mt-1">Hệ thống cung cấp phụ kiện & đặt lịch Spa thú cưng chuẩn 5 sao.</p>
            </div>
            <p class="text-xs text-gray-500">© 2026 PetStation E-Commerce Project.</p>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
