<!DOCTYPE html>
<html lang="vi">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="robots" content="noindex, nofollow">
        <title>{{ $title ?? 'Tài khoản' }} | PetStation</title>
        <meta name="description" content="Đăng nhập hoặc tạo tài khoản PetStation để mua sắm, đặt lịch Spa và chăm sóc thú cưng của bạn.">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>[x-cloak]{display:none!important}</style>
    </head>
    <body class="min-h-screen bg-amber-50/40 font-sans text-gray-800 antialiased">
        <main class="min-h-screen lg:grid lg:grid-cols-[minmax(0,0.9fr)_minmax(520px,1.1fr)]">
            <section class="relative hidden overflow-hidden bg-gradient-to-br from-orange-500 via-orange-500 to-orange-600 px-10 py-12 text-white lg:flex lg:flex-col lg:justify-between xl:px-16 xl:py-14">
                <div aria-hidden="true" class="absolute -left-24 -top-24 h-80 w-80 rounded-full bg-white/10"></div>
                <div aria-hidden="true" class="absolute -bottom-28 -right-20 h-96 w-96 rounded-full bg-amber-300/20"></div>
                <div aria-hidden="true" class="absolute right-16 top-28 rotate-12 text-8xl text-white/10">🐾</div>

                <a href="{{ url('/') }}" class="relative inline-flex w-fit items-center gap-3 rounded-2xl focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-orange-500" aria-label="PetStation - Về trang chủ">
                    <span class="grid h-12 w-12 place-items-center rounded-2xl bg-white text-orange-500 shadow-lg shadow-orange-800/10">
                        <svg class="h-7 w-7" viewBox="0 0 64 64" fill="currentColor" aria-hidden="true">
                            <ellipse cx="18" cy="17" rx="8" ry="11" transform="rotate(-25 18 17)"/>
                            <ellipse cx="46" cy="17" rx="8" ry="11" transform="rotate(25 46 17)"/>
                            <ellipse cx="10" cy="35" rx="7" ry="10" transform="rotate(-35 10 35)"/>
                            <ellipse cx="54" cy="35" rx="7" ry="10" transform="rotate(35 54 35)"/>
                            <path d="M32 27c-11 0-21 10-21 21 0 8 6 11 13 8 5-2 11-2 16 0 7 3 13 0 13-8 0-11-10-21-21-21Z"/>
                        </svg>
                    </span>
                    <span class="text-3xl font-black tracking-tight">Pet<span class="text-gray-900">Station</span></span>
                </a>

                <div class="relative max-w-xl py-12">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/15 px-4 py-2 text-sm font-bold backdrop-blur-sm">
                        <span class="h-2 w-2 rounded-full bg-teal-300"></span>
                        Một trạm dừng, trọn vẹn yêu thương
                    </span>
                    <h1 class="mt-6 text-4xl font-black leading-tight tracking-tight xl:text-5xl">Đồng hành cùng bé cưng trong mọi khoảnh khắc.</h1>
                    <p class="mt-5 max-w-lg text-base leading-7 text-orange-50 xl:text-lg">Từ mua sắm phụ kiện, đặt lịch Spa chống trùng giờ đến người bạn thú cưng ảo luôn bên bạn — tất cả trong một hệ sinh thái PetStation.</p>

                    <div class="mt-9 grid gap-3 sm:grid-cols-3">
                        <div class="rounded-2xl border border-white/20 bg-white/10 p-4 backdrop-blur-sm"><span class="text-2xl" aria-hidden="true">🛍️</span><p class="mt-2 text-sm font-bold">Mua sắm tiện lợi</p></div>
                        <div class="rounded-2xl border border-white/20 bg-white/10 p-4 backdrop-blur-sm"><span class="text-2xl" aria-hidden="true">✂️</span><p class="mt-2 text-sm font-bold">Spa đúng hẹn</p></div>
                        <div class="rounded-2xl border border-white/20 bg-white/10 p-4 backdrop-blur-sm"><span class="text-2xl" aria-hidden="true">🐶</span><p class="mt-2 text-sm font-bold">Bạn nhỏ đồng hành</p></div>
                    </div>
                </div>

                <p class="relative text-sm text-orange-100">© {{ date('Y') }} PetStation. Chăm bé bằng cả trái tim.</p>
            </section>

            <section class="flex min-h-screen items-center justify-center px-4 py-8 sm:px-8 lg:px-12 xl:px-20">
                <div class="w-full max-w-xl">
                    <div class="mb-7 flex items-center justify-between lg:hidden">
                        <a href="{{ url('/') }}" class="inline-flex items-center gap-2 text-xl font-black tracking-tight text-orange-600">
                            <span class="grid h-10 w-10 place-items-center rounded-xl bg-orange-500 text-xl text-white shadow-sm">🐾</span>
                            <span>Pet<span class="text-gray-800">Station</span></span>
                        </a>
                        <a href="{{ url('/') }}" class="rounded-full border border-orange-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 transition hover:border-orange-300 hover:text-orange-600">Trang chủ</a>
                    </div>

                    <div class="rounded-3xl border border-orange-100 bg-white p-6 shadow-xl shadow-orange-100/50 sm:p-9">
                        {{ $slot }}
                    </div>

                    <a href="{{ url('/') }}" class="mx-auto mt-6 hidden w-fit items-center gap-2 text-sm font-semibold text-gray-500 transition hover:text-orange-600 lg:flex">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m12.5 15-5-5 5-5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Quay về Trang chủ
                    </a>
                </div>
            </section>
        </main>
    </body>
</html>
