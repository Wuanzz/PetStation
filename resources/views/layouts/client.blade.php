<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="@yield('meta_description', 'PetStation - Trạm mua sắm phụ kiện và đặt lịch Spa chăm sóc thú cưng trực tuyến')">
    <title>@yield('title', 'PetStation - Phụ kiện & Spa Thú Cưng')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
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
            <form action="{{ route('home') }}" method="GET" class="hidden md:flex flex-1 max-w-md">
                <input type="text" name="q" placeholder="Tìm thức ăn, sữa tắm, đồ chơi cho bé..."
                       class="w-full rounded-l-full border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                <button type="submit" class="bg-orange-500 hover:bg-orange-600 text-white px-5 rounded-r-full text-sm font-medium">
                    Tìm
                </button>
            </form>

            <!-- Menu & Hành động -->
            <nav class="flex items-center gap-4 text-sm font-medium">
                <a href="{{ route('home') }}" class="hover:text-orange-600">Cửa hàng</a>
                <a href="#spa-services" class="text-teal-600 hover:text-teal-700 font-semibold">Đặt lịch Spa</a>

                @auth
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
        @yield('content')
    </main>

    <!-- LỚP PHỦ THÚ CƯNG ẢO TƯƠNG TÁC (VIRTUAL SCREEN PET) -->
    @auth
        @php $activePet = Auth::user()->activePet; @endphp
        @if($activePet)
        <div x-data="{
                posX: 40,
                dir: 1,
                walking: true,
                showBubble: true,
                message: 'Gâu gâu! Chào {{ Auth::user()->name }}, {{ $activePet->name }} ({{ $activePet->weight_kg }}kg) đang đói bụng nè!',
                init() {
                    setInterval(() => {
                        if (!this.walking) return;
                        this.posX += this.dir * 2;
                        if (this.posX > window.innerWidth - 140) this.dir = -1;
                        if (this.posX < 20) this.dir = 1;
                    }, 50);
                },
                interact() {
                    this.walking = !this.walking;
                    this.showBubble = true;
                    this.message = this.walking
                        ? '{{ $activePet->name }} lại đi tuần tra PetStation đây!'
                        : 'Ủa? {{ $activePet->name }} đang ngồi nghỉ! Nhấn vào để chạy tiếp nhé 🐾';
                }
            }"
            :style="`left: ${posX}px`"
            class="fixed bottom-2 z-50 select-none cursor-pointer transition-transform"
            @click="interact()">

            <!-- Bong bóng thoại -->
            <div x-show="showBubble" x-transition
                 class="mb-1 max-w-[220px] bg-white border-2 border-orange-400 text-gray-800 text-xs p-2.5 rounded-2xl shadow-lg relative">
                <p x-text="message"></p>
                <button @click.stop="showBubble = false" class="absolute -top-2 -right-2 bg-gray-200 rounded-full w-4 h-4 text-[10px] leading-none">✕</button>
            </div>

            <!-- Nhân vật Pet ảo (Có thể thay bằng Sprite Sheet CSS sau) -->
            <div :class="dir === -1 ? 'scale-x-[-1]' : ''" class="flex flex-col items-center">
                <div class="text-4xl drop-shadow-md animate-bounce">
                    {{ $activePet->species === 'cat' ? '🐱' : '🐕' }}
                </div>
                <span class="bg-orange-600 text-white text-[10px] px-2 py-0.5 rounded-full font-bold shadow">
                    {{ $activePet->name }}
                </span>
            </div>
        </div>
        @endif
    @endauth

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

</body>
</html>