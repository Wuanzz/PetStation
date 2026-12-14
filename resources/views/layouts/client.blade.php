@php
    $decodeSeo = static fn (string $value): string => trim(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $seoTitle = $decodeSeo($__env->yieldContent('title', 'PetStation - Phụ kiện & Spa Thú Cưng'));
    $seoDescription = $decodeSeo($__env->yieldContent('meta_description', 'PetStation - Trạm mua sắm phụ kiện và đặt lịch Spa chăm sóc thú cưng trực tuyến'));
    $seoCanonical = $decodeSeo($__env->yieldContent('canonical_url', url()->current()));
    $seoRobots = $decodeSeo($__env->yieldContent('meta_robots', 'index, follow'));
    $ogType = $decodeSeo($__env->yieldContent('og_type', 'website'));
    $ogTitle = $decodeSeo($__env->yieldContent('og_title', $seoTitle));
    $ogDescription = $decodeSeo($__env->yieldContent('og_description', $seoDescription));
    $ogImage = $decodeSeo($__env->yieldContent('og_image', ''));
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="{{ $seoDescription }}">
    <meta name="robots" content="{{ $seoRobots }}">
    <link rel="canonical" href="{{ $seoCanonical }}">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:site_name" content="PetStation">
    <meta property="og:locale" content="vi_VN">
    <meta property="og:title" content="{{ $ogTitle }}">
    <meta property="og:description" content="{{ $ogDescription }}">
    <meta property="og:url" content="{{ $seoCanonical }}">
    @if($ogImage !== '')
        <meta property="og:image" content="{{ $ogImage }}">
    @endif
    <meta name="twitter:card" content="summary_large_image">
    <title>{{ $seoTitle }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak]{display:none!important}</style>
    @stack('head')
</head>
<body class="flex min-h-screen flex-col bg-stone-50 font-sans text-slate-800 antialiased">
    @php $cartCount = app(\App\Services\CartService::class)->details()['count']; @endphp

    <div class="bg-slate-900 px-4 py-2 text-center text-xs font-semibold tracking-wide text-white sm:text-sm">
        <span class="text-orange-300">Miễn phí vận chuyển</span> cho đơn từ 399.000đ
        <span class="mx-2 text-slate-500">•</span>
        <span class="text-teal-300">Đặt lịch Spa trực tuyến</span> không lo chờ đợi
    </div>

    <header x-data="{ mobileOpen: false, accountOpen: false }" x-on:click.outside="mobileOpen = false; accountOpen = false" x-on:keydown.escape.window="mobileOpen = false; accountOpen = false" class="sticky top-0 z-40 border-b border-white/70 bg-white/85 shadow-sm backdrop-blur-xl">
        <div class="mx-auto flex min-h-20 max-w-7xl items-center gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2" aria-label="PetStation - Trang chủ">
                <span class="grid h-11 w-11 place-items-center rounded-2xl bg-gradient-to-br from-orange-500 to-orange-600 text-xl text-white shadow-lg shadow-orange-200">🐾</span>
                <span class="text-xl font-black tracking-tight text-slate-900">Pet<span class="text-orange-600">Station</span></span>
            </a>

            <form action="{{ route('shop.index') }}" method="GET" class="relative hidden min-w-0 flex-1 md:block lg:max-w-md">
                <label for="header-search" class="sr-only">Tìm kiếm sản phẩm</label>
                <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input id="header-search" type="search" name="q" value="{{ request('q') }}" placeholder="Tìm thức ăn, đồ chơi, sữa tắm..." class="w-full rounded-xl border-stone-200 bg-stone-50 py-2.5 pl-11 pr-16 text-sm focus:border-orange-500 focus:ring-orange-500">
                <button type="submit" class="absolute right-1.5 top-1/2 -translate-y-1/2 rounded-lg bg-orange-500 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-orange-600">Tìm</button>
            </form>

            <nav class="ml-auto hidden items-center gap-1 lg:flex" aria-label="Điều hướng chính">
                <a href="{{ route('home') }}" class="rounded-xl px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('home') ? 'bg-orange-50 text-orange-600' : 'text-slate-600 hover:bg-stone-100 hover:text-orange-600' }}">Trang chủ</a>
                <a href="{{ route('shop.index') }}" class="rounded-xl px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('shop.*') ? 'bg-orange-50 text-orange-600' : 'text-slate-600 hover:bg-stone-100 hover:text-orange-600' }}">Cửa hàng</a>
                <a href="{{ route('spa.index') }}" class="rounded-xl px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('spa.*') ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:bg-teal-50 hover:text-teal-700' }}">Dịch vụ Spa</a>
            </nav>

            <a href="{{ route('cart.index') }}" class="relative inline-flex h-11 shrink-0 items-center gap-2 rounded-xl border border-stone-200 bg-white px-3 text-sm font-bold text-slate-700 transition hover:border-orange-200 hover:bg-orange-50 hover:text-orange-600" aria-label="Giỏ hàng có {{ $cartCount }} sản phẩm">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 3h2l2.2 10.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.6L20.5 7H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>
                <span class="hidden xl:inline">Giỏ hàng</span>
                @if($cartCount > 0)<span class="absolute -right-2 -top-2 grid min-h-5 min-w-5 place-items-center rounded-full bg-orange-600 px-1 text-[10px] font-black text-white ring-2 ring-white">{{ $cartCount > 99 ? '99+' : $cartCount }}</span>@endif
            </a>

            @auth
                <div class="relative hidden sm:block">
                    <button type="button" x-on:click="accountOpen = !accountOpen" x-on:keydown.escape.window="accountOpen = false" class="flex h-11 items-center gap-2 rounded-xl bg-slate-900 px-3 text-sm font-bold text-white transition hover:bg-slate-800" :aria-expanded="accountOpen">
                        <span class="grid h-7 w-7 place-items-center rounded-lg bg-orange-500 text-xs">{{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</span>
                        <span class="hidden max-w-28 truncate xl:block">{{ Auth::user()->name }}</span>
                        <svg class="h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div x-cloak x-show="accountOpen" x-transition.origin.top.right x-on:click.outside="accountOpen = false" class="absolute right-0 mt-3 w-64 overflow-hidden rounded-2xl border border-stone-200 bg-white p-2 shadow-2xl shadow-slate-900/10">
                        <div class="border-b border-stone-100 px-3 py-2.5"><p class="truncate text-sm font-bold text-slate-900">{{ Auth::user()->name }}</p><p class="truncate text-xs text-stone-500">{{ Auth::user()->email }}</p></div>
                        <a href="{{ route('profile.edit') }}" class="mt-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium hover:bg-orange-50 hover:text-orange-700"><span>👤</span> Tài khoản của tôi</a>
                        <a href="{{ route('my-pets.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium hover:bg-orange-50 hover:text-orange-700"><span>🐾</span> Hồ sơ thú cưng</a>
                        <a href="{{ route('my-orders.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium hover:bg-orange-50 hover:text-orange-700"><span>📦</span> Đơn hàng của tôi</a>
                        <a href="{{ route('my-appointments.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium hover:bg-teal-50 hover:text-teal-700"><span>✂️</span> Lịch hẹn Spa</a>
                        @if(in_array(Auth::user()->role, ['admin', 'staff']))<a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-bold text-teal-700 hover:bg-teal-50"><span>⚙️</span> Trang quản trị</a>@endif
                        <form method="POST" action="{{ route('logout') }}" class="mt-1 border-t border-stone-100 pt-1">@csrf<button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-medium text-red-600 hover:bg-red-50"><span>↗</span> Đăng xuất</button></form>
                    </div>
                </div>
            @else
                <div class="hidden items-center gap-2 sm:flex"><a href="{{ route('login') }}" class="rounded-xl px-3 py-2 text-sm font-bold hover:text-orange-600">Đăng nhập</a><a href="{{ route('register') }}" class="rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-bold text-white hover:bg-orange-600">Đăng ký</a></div>
            @endauth

            <button type="button" x-on:click="mobileOpen = !mobileOpen" class="grid h-11 w-11 place-items-center rounded-xl border border-stone-200 text-slate-700 lg:hidden" :aria-expanded="mobileOpen" aria-controls="client-mobile-menu" :aria-label="mobileOpen ? 'Đóng menu' : 'Mở menu'">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path x-show="!mobileOpen" d="M4 7h16M4 12h16M4 17h16"/><path x-cloak x-show="mobileOpen" d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <div id="client-mobile-menu" x-cloak x-show="mobileOpen" x-transition.origin.top class="border-t border-stone-100 bg-white px-4 py-4 shadow-lg lg:hidden">
            <form action="{{ route('shop.index') }}" method="GET" class="flex gap-2 md:hidden"><input type="search" name="q" placeholder="Tìm sản phẩm..." class="min-w-0 flex-1 rounded-xl border-stone-200 text-sm focus:border-orange-500 focus:ring-orange-500"><button class="rounded-xl bg-orange-500 px-4 text-sm font-bold text-white">Tìm</button></form>
            <nav class="mt-3 grid gap-1 text-sm font-semibold" x-on:click="if ($event.target.closest('a')) mobileOpen = false">
                <a href="{{ route('home') }}" class="rounded-xl px-3 py-2.5 hover:bg-orange-50 hover:text-orange-600">Trang chủ</a><a href="{{ route('shop.index') }}" class="rounded-xl px-3 py-2.5 hover:bg-orange-50 hover:text-orange-600">Cửa hàng</a><a href="{{ route('spa.index') }}" class="rounded-xl px-3 py-2.5 hover:bg-teal-50 hover:text-teal-700">Dịch vụ Spa</a>
                @auth
                    <div class="my-2 rounded-xl bg-stone-50 px-3 py-3"><p class="truncate font-black text-slate-900">{{ Auth::user()->name }}</p><p class="mt-0.5 truncate text-xs font-normal text-stone-500">{{ Auth::user()->email }}</p></div>
                    <a href="{{ route('profile.edit') }}" class="rounded-xl px-3 py-2.5 hover:bg-stone-50">Tài khoản của tôi</a><a href="{{ route('my-pets.index') }}" class="rounded-xl px-3 py-2.5 hover:bg-stone-50">Hồ sơ thú cưng</a><a href="{{ route('my-orders.index') }}" class="rounded-xl px-3 py-2.5 hover:bg-stone-50">Đơn hàng của tôi</a><a href="{{ route('my-appointments.index') }}" class="rounded-xl px-3 py-2.5 hover:bg-stone-50">Lịch hẹn Spa</a>
                    @if(in_array(Auth::user()->role, ['admin', 'staff']))<a href="{{ route('admin.dashboard') }}" class="rounded-xl px-3 py-2.5 font-bold text-teal-700 hover:bg-teal-50">Trang quản trị</a>@endif
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="w-full rounded-xl px-3 py-2.5 text-left text-red-600 hover:bg-red-50">Đăng xuất</button></form>
                @else
                    <div class="mt-2 grid grid-cols-2 gap-2"><a href="{{ route('login') }}" class="rounded-xl border border-stone-200 px-4 py-2.5 text-center">Đăng nhập</a><a href="{{ route('register') }}" class="rounded-xl bg-orange-500 px-4 py-2.5 text-center text-white">Đăng ký</a></div>
                @endauth
            </nav>
        </div>
    </header>

    <main class="flex-1">
        <x-flash-alerts class="mx-auto max-w-7xl px-4 pt-5 sm:px-6 lg:px-8" />
        @yield('content')
    </main>

    @php $activePet = Auth::check() ? Auth::user()->activePet : null; @endphp
    <x-virtual-pet :pet="$activePet" />
    <x-chat-widget />

    <footer class="mt-20 bg-slate-900 pb-40 pt-14 text-sm text-slate-300 lg:pb-12">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8">
            <div><a href="{{ route('home') }}" class="flex items-center gap-2 text-xl font-black text-white"><span class="grid h-10 w-10 place-items-center rounded-xl bg-orange-500">🐾</span> Pet<span class="-ml-2 text-orange-400">Station</span></a><p class="mt-4 leading-6 text-slate-400">Hệ sinh thái mua sắm và chăm sóc thú cưng tận tâm, đồng hành cùng mọi gia đình yêu boss.</p><p class="mt-4 font-semibold text-orange-300">Đường dây nóng: 1900 6868</p></div>
            <div><h2 class="font-bold uppercase tracking-wider text-white">Liên kết nhanh</h2><div class="mt-4 grid gap-3"><a href="{{ route('home') }}" class="hover:text-orange-300">Trang chủ</a><a href="{{ route('shop.index') }}" class="hover:text-orange-300">Cửa hàng thú cưng</a><a href="{{ route('spa.index') }}" class="hover:text-teal-300">Dịch vụ Spa & tạo kiểu</a><a href="{{ route('my-pets.index') }}" class="hover:text-orange-300">Hồ sơ thú cưng</a></div></div>
            <div><h2 class="font-bold uppercase tracking-wider text-white">Hỗ trợ khách hàng</h2><div class="mt-4 grid gap-3 text-slate-400"><span>Chính sách giao hàng</span><span>Đổi trả trong 7 ngày</span><span>Hướng dẫn thanh toán</span><span>Bảo mật thông tin</span></div></div>
            <div><h2 class="font-bold uppercase tracking-wider text-white">Spa PetStation</h2><div class="mt-4 space-y-3 text-slate-400"><p>📍 123 Đường Yêu Thú Cưng, TP.HCM</p><p>✉ hello@petstation.vn</p><div class="rounded-xl border border-slate-700 bg-slate-800/70 p-3"><p class="font-bold text-teal-300">Giờ mở cửa</p><p class="mt-1">Thứ 2 – Chủ nhật: 08:00 – 21:00</p></div></div></div>
        </div>
        <div class="mx-auto mt-10 max-w-7xl border-t border-slate-800 px-4 pt-6 text-xs text-slate-500 sm:px-6 lg:px-8"><div class="flex flex-col justify-between gap-2 sm:flex-row"><p>© {{ date('Y') }} PetStation. Tất cả quyền được bảo lưu.</p><p>Thanh toán linh hoạt: COD · VietQR · VNPay</p></div></div>
    </footer>
    @stack('scripts')
</body>
</html>
