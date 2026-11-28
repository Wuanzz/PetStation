<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow"><title>403 - Không có quyền truy cập | PetStation</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gradient-to-br from-amber-50 via-white to-teal-50 text-gray-800 flex items-center justify-center p-5">
    <main class="relative w-full max-w-2xl overflow-hidden rounded-3xl border border-orange-100 bg-white p-8 md:p-12 text-center shadow-xl shadow-orange-100/60">
        <span class="absolute -right-10 -top-10 h-32 w-32 rounded-full bg-teal-100/70"></span><span class="absolute -bottom-12 -left-10 h-36 w-36 rounded-full bg-amber-100/70"></span>
        <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-2xl font-black text-orange-600">🐾 Pet<span class="text-gray-800">Station</span></a>
        <div class="relative mt-8 text-7xl">🐕‍🦺</div><p class="relative mt-5 text-sm font-black tracking-[.3em] text-orange-500">LỖI 403</p>
        <h1 class="mt-2 text-3xl md:text-4xl font-black">Khu vực này không dành cho bạn</h1>
        <p class="mx-auto mt-4 max-w-lg text-gray-600">Tài khoản hiện tại không có quyền truy cập nội dung này. Hãy quay lại trang chủ hoặc đăng nhập bằng tài khoản phù hợp.</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3"><a href="{{ route('home') }}" class="rounded-xl bg-orange-500 px-5 py-3 font-bold text-white hover:bg-orange-600">Về trang chủ</a><button type="button" onclick="history.back()" class="rounded-xl border border-gray-300 px-5 py-3 font-bold hover:bg-gray-50">Quay lại trang trước</button></div>
    </main>
</body>
</html>
