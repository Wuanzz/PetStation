<!DOCTYPE html>
<html lang="vi">
@php
    $seoTitle = trim($__env->yieldContent('title')) ?: e('PetStation - Phụ kiện & Spa Thú Cưng');
    $seoDescription = trim($__env->yieldContent('meta_description')) ?: e('PetStation - Trạm mua sắm phụ kiện chính hãng và đặt lịch Spa chăm sóc thú cưng trực tuyến.');
    $seoCanonical = trim($__env->yieldContent('canonical')) ?: (trim($__env->yieldContent('canonical_url')) ?: e(url()->current()));
    $seoRobots = trim($__env->yieldContent('robots')) ?: (trim($__env->yieldContent('meta_robots')) ?: 'index, follow');
    $seoOgType = trim($__env->yieldContent('og_type')) ?: 'website';
    $seoOgImage = trim($__env->yieldContent('og_image')) ?: e(asset('images/pets/corgi/happy.gif'));
    $seoOgTitle = trim($__env->yieldContent('og_title')) ?: $seoTitle;
    $seoOgDescription = trim($__env->yieldContent('og_description')) ?: $seoDescription;
    $seoOgUrl = trim($__env->yieldContent('og_url')) ?: $seoCanonical;
    $seoTwitterCard = trim($__env->yieldContent('twitter_card')) ?: 'summary_large_image';
    $seoTwitterTitle = trim($__env->yieldContent('twitter_title')) ?: $seoOgTitle;
    $seoTwitterDescription = trim($__env->yieldContent('twitter_description')) ?: $seoOgDescription;
    $seoTwitterImage = trim($__env->yieldContent('twitter_image')) ?: $seoOgImage;
@endphp
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{!! $seoTitle !!}</title>
    <meta name="description" content="{!! $seoDescription !!}">
    <meta name="robots" content="{!! $seoRobots !!}">
    <link rel="canonical" href="{!! $seoCanonical !!}">
    <meta property="og:locale" content="vi_VN">
    <meta property="og:site_name" content="PetStation">
    <meta property="og:type" content="{!! $seoOgType !!}">
    <meta property="og:title" content="{!! $seoOgTitle !!}">
    <meta property="og:description" content="{!! $seoOgDescription !!}">
    <meta property="og:url" content="{!! $seoOgUrl !!}">
    <meta property="og:image" content="{!! $seoOgImage !!}">
    <meta name="twitter:card" content="{!! $seoTwitterCard !!}">
    <meta name="twitter:title" content="{!! $seoTwitterTitle !!}">
    <meta name="twitter:description" content="{!! $seoTwitterDescription !!}">
    <meta name="twitter:image" content="{!! $seoTwitterImage !!}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak]{display:none!important}</style>
    @stack('head')
</head>
<body class="flex min-h-screen flex-col bg-stone-50 font-sans text-slate-800 antialiased">
    @php
        $cartCount = app(\App\Services\CartService::class)->details()['count'];
        $unreadNotificationsCount = Auth::check()
            ? \App\Models\UserNotification::where('user_id', Auth::id())->unread()->count()
            : 0;
        $headerNotifications = Auth::check()
            ? \App\Models\UserNotification::where('user_id', Auth::id())->latest('created_at')->latest('id')->take(5)->get()
            : collect();
    @endphp

    <header x-data="{ mobileOpen: false, accountOpen: false, notifOpen: false }" x-on:click.outside="mobileOpen = false; accountOpen = false; notifOpen = false" x-on:keydown.escape.window="mobileOpen = false; accountOpen = false; notifOpen = false" class="sticky top-0 z-40 border-b border-white/70 bg-white/85 shadow-sm backdrop-blur-xl">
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
                <div class="relative">
                    <button type="button" x-on:click="notifOpen = !notifOpen; accountOpen = false" class="relative inline-flex h-11 w-11 items-center justify-center rounded-xl border border-stone-200 bg-white text-slate-700 transition hover:border-teal-200 hover:bg-teal-50 hover:text-teal-700" :aria-expanded="notifOpen" aria-label="Thông báo nhắc lịch ({{ $unreadNotificationsCount }} chưa đọc)">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        @if($unreadNotificationsCount > 0)
                            <span class="absolute -right-2 -top-2 grid min-h-5 min-w-5 place-items-center rounded-full bg-teal-600 px-1 text-[10px] font-black text-white ring-2 ring-white">{{ $unreadNotificationsCount > 99 ? '99+' : $unreadNotificationsCount }}</span>
                        @endif
                    </button>

                    <div x-cloak x-show="notifOpen" x-transition.origin.top.right x-on:click.outside="notifOpen = false" class="absolute right-0 mt-3 w-80 overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-2xl shadow-slate-900/10 sm:w-96">
                        <div class="flex items-center justify-between border-b border-stone-100 px-4 py-3">
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-black text-slate-900">Thông báo nhắc lịch</span>
                                @if($unreadNotificationsCount > 0)
                                    <span class="rounded-full bg-teal-100 px-2 py-0.5 text-[11px] font-black text-teal-800">{{ $unreadNotificationsCount }} mới</span>
                                @endif
                            </div>
                            @if($unreadNotificationsCount > 0)
                                <form method="POST" action="{{ route('my-notifications.read-all') }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-xs font-bold text-teal-700 hover:text-teal-800">Đọc tất cả</button>
                                </form>
                            @endif
                        </div>

                        <div class="max-h-80 divide-y divide-stone-100 overflow-y-auto">
                            @forelse($headerNotifications as $notification)
                                <div class="px-4 py-3 {{ $notification->isRead() ? 'bg-white' : 'bg-teal-50/50' }}">
                                    <div class="flex items-start justify-between gap-2">
                                        <p class="text-xs font-black text-slate-900">{{ $notification->title }}</p>
                                        @if(! $notification->isRead())
                                            <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-teal-600" aria-hidden="true"></span>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-xs leading-relaxed text-slate-600">{{ $notification->message }}</p>
                                    <div class="mt-2 flex items-center justify-between gap-2">
                                        <span class="text-[11px] text-stone-400">{{ $notification->created_at?->diffForHumans() }}</span>
                                        @if(! $notification->isRead())
                                            <form method="POST" action="{{ route('my-notifications.read', $notification) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="rounded-lg bg-slate-900 px-2.5 py-1 text-[11px] font-bold text-white transition hover:bg-teal-700">Đánh dấu đã đọc</button>
                                            </form>
                                        @else
                                            <span class="text-[11px] font-semibold text-stone-400">Đã đọc</span>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="px-4 py-6 text-center text-xs text-stone-500">Chưa có thông báo nhắc lịch Spa nào.</div>
                            @endforelse
                        </div>

                        <a href="{{ route('my-appointments.index') }}" class="block border-t border-stone-100 bg-stone-50 px-4 py-2.5 text-center text-xs font-black text-teal-700 transition hover:bg-teal-50">Xem tất cả lịch hẹn Spa →</a>
                    </div>
                </div>

                <div class="relative hidden sm:block">
                    <button type="button" x-on:click="accountOpen = !accountOpen; notifOpen = false" x-on:keydown.escape.window="accountOpen = false" class="flex h-11 items-center gap-2 rounded-xl bg-slate-900 px-3 text-sm font-bold text-white transition hover:bg-slate-800" :aria-expanded="accountOpen">
                        <span class="grid h-7 w-7 place-items-center rounded-lg bg-orange-500 text-xs">{{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</span>
                        <span class="hidden max-w-28 truncate xl:block">{{ Auth::user()->name }}</span>
                        <svg class="h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div x-cloak x-show="accountOpen" x-transition.origin.top.right x-on:click.outside="accountOpen = false" class="absolute right-0 mt-3 w-64 overflow-hidden rounded-2xl border border-stone-200 bg-white p-2 shadow-2xl shadow-slate-900/10">
                        <div class="border-b border-stone-100 px-3 py-2.5"><p class="truncate text-sm font-bold text-slate-900">{{ Auth::user()->name }}</p><p class="truncate text-xs text-stone-500">{{ Auth::user()->email }}</p></div>
                        <a href="{{ route('my-pets.index') }}" class="mt-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium hover:bg-orange-50 hover:text-orange-700"><span>🐾</span> Hồ sơ thú cưng</a>
                        <a href="{{ route('my-orders.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium hover:bg-orange-50 hover:text-orange-700"><span>📦</span> Đơn hàng của tôi</a>
                        <a href="{{ route('my-appointments.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium hover:bg-teal-50 hover:text-teal-700"><span>✂️</span> Lịch hẹn Spa</a>
                        <a href="{{ route('my-points.index') }}" class="flex items-center justify-between gap-2 rounded-xl px-3 py-2.5 text-sm font-medium hover:bg-amber-50 hover:text-amber-700"><span class="flex items-center gap-3"><span>⭐</span> Điểm thành viên</span><span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-black text-amber-800">{{ number_format((int) Auth::user()->loyalty_points) }} đ</span></a>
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
                    <a href="{{ route('my-pets.index') }}" class="rounded-xl px-3 py-2.5 hover:bg-stone-50">Hồ sơ thú cưng</a><a href="{{ route('my-orders.index') }}" class="rounded-xl px-3 py-2.5 hover:bg-stone-50">Đơn hàng của tôi</a><a href="{{ route('my-appointments.index') }}" class="flex items-center justify-between rounded-xl px-3 py-2.5 hover:bg-stone-50"><span>Lịch hẹn Spa</span>@if($unreadNotificationsCount > 0)<span class="rounded-full bg-teal-600 px-2 py-0.5 text-[11px] font-black text-white">{{ $unreadNotificationsCount }} mới</span>@endif</a><a href="{{ route('my-points.index') }}" class="flex items-center justify-between rounded-xl px-3 py-2.5 hover:bg-amber-50"><span>Điểm thành viên</span><span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-black text-amber-800">{{ number_format((int) Auth::user()->loyalty_points) }} điểm</span></a>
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

    <footer class="mt-20 border-t border-slate-800/80 bg-slate-950 text-slate-400">
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 lg:py-16">
            <div class="grid grid-cols-1 gap-10 sm:grid-cols-2 lg:grid-cols-12">
                <div class="lg:col-span-4">
                    <a href="{{ route('home') }}" class="inline-block text-lg font-semibold tracking-tight text-slate-100 transition-colors hover:text-white">PetStation</a>
                    <p class="mt-4 max-w-sm text-sm leading-6 text-slate-400">Hệ thống cung cấp sản phẩm chăm sóc thú cưng chính hãng và dịch vụ Spa chuẩn quy trình tại TP. Hồ Chí Minh.</p>
                    <p class="mt-4 text-xs leading-5 text-slate-500">Hỗ trợ thanh toán: Tiền mặt (COD) • Chuyển khoản VietQR • Cổng VNPay</p>
                </div>

                <div class="lg:col-span-2">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-300">Khám phá</h2>
                    <ul class="mt-4 space-y-3">
                        <li><a href="{{ route('home') }}" class="text-sm text-slate-400 transition-colors hover:text-white">Trang chủ</a></li>
                        <li><a href="{{ route('shop.index') }}" class="text-sm text-slate-400 transition-colors hover:text-white">Cửa hàng sản phẩm</a></li>
                        <li><a href="{{ route('spa.index') }}" class="text-sm text-slate-400 transition-colors hover:text-white">Dịch vụ Spa</a></li>
                        <li><a href="{{ route('cart.index') }}" class="text-sm text-slate-400 transition-colors hover:text-white">Giỏ hàng</a></li>
                    </ul>
                </div>

                <div class="lg:col-span-3">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-300">Tài khoản &amp; Tiện ích</h2>
                    <ul class="mt-4 space-y-3">
                        <li><a href="{{ route('my-pets.index') }}" class="text-sm text-slate-400 transition-colors hover:text-white">Hồ sơ thú cưng</a></li>
                        <li><a href="{{ route('my-orders.index') }}" class="text-sm text-slate-400 transition-colors hover:text-white">Lịch sử đơn hàng</a></li>
                        <li><a href="{{ route('my-appointments.index') }}" class="text-sm text-slate-400 transition-colors hover:text-white">Lịch hẹn Spa của tôi</a></li>
                        <li><a href="{{ route('my-points.index') }}" class="text-sm text-slate-400 transition-colors hover:text-white">Điểm thành viên</a></li>
                    </ul>
                </div>

                <div class="lg:col-span-3">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-300">Thông tin &amp; Hỗ trợ</h2>
                    <ul class="mt-4 space-y-3 text-sm leading-6 text-slate-400">
                        <li><span class="font-medium text-slate-300">Địa chỉ:</span> TP. Hồ Chí Minh, Việt Nam</li>
                        <li><span class="font-medium text-slate-300">Giờ mở cửa:</span> 08:30 – 20:30 (Thứ 2 – Chủ nhật)</li>
                        <li><span class="font-medium text-slate-300">Hỗ trợ:</span> Tư vấn trực tuyến 24/7 qua Trợ lý AI ngay trên website.</li>
                    </ul>
                </div>
            </div>

            <div class="mt-12 flex flex-col items-center justify-between gap-4 border-t border-slate-800/80 pt-6 text-xs text-slate-500 sm:flex-row">
                <p>© {{ date('Y') }} PetStation. Bảo lưu mọi quyền.</p>
                <p>Chăm sóc tận tâm • Minh bạch &amp; An toàn</p>
            </div>
        </div>
    </footer>
    @stack('scripts')
</body>
</html>
