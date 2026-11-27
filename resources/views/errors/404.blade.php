<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow"><title>404 - Không tìm thấy trang | PetStation</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gradient-to-br from-teal-50 via-amber-50/40 to-orange-50 text-gray-800 flex items-center justify-center p-5">
    <main class="relative w-full max-w-2xl overflow-hidden rounded-3xl border border-teal-100 bg-white p-8 md:p-12 text-center shadow-xl shadow-teal-100/60">
        <span class="absolute -right-10 -top-10 h-32 w-32 rounded-full bg-orange-100/70"></span><span class="absolute -bottom-12 -left-10 h-36 w-36 rounded-full bg-teal-100/70"></span>
        <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-2xl font-black text-orange-600">🐾 Pet<span class="text-gray-800">Station</span></a>
        <div class="relative mt-8 text-7xl">🐾🔎</div><p class="relative mt-5 text-sm font-black tracking-[.3em] text-teal-600">LỖI 404</p>
        <h1 class="mt-2 text-3xl md:text-4xl font-black">Không tìm thấy trang bạn cần</h1>
        <p class="mx-auto mt-4 max-w-lg text-gray-600">Đường dẫn có thể đã thay đổi hoặc nội dung không còn tồn tại. Bạn có thể tiếp tục mua sắm hoặc đặt lịch Spa cho bé.</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3"><a href="{{ route('home') }}" class="rounded-xl bg-orange-500 px-5 py-3 font-bold text-white hover:bg-orange-600">Về trang chủ</a><a href="{{ route('shop.index') }}" class="rounded-xl border border-orange-300 px-5 py-3 font-bold text-orange-700 hover:bg-orange-50">Đến cửa hàng</a><a href="{{ route('spa.index') }}" class="rounded-xl border border-teal-300 px-5 py-3 font-bold text-teal-700 hover:bg-teal-50">Đặt lịch Spa</a></div>
    </main>
</body>
</html>
