<x-guest-layout>
    <x-slot name="title">Xác minh email</x-slot>

    <div>
        <span class="grid h-12 w-12 place-items-center rounded-2xl bg-teal-50 text-2xl" aria-hidden="true">✉️</span>
        <h1 class="mt-4 text-3xl font-black tracking-tight text-gray-900">Xác minh email của bạn</h1>
        <p class="mt-2 text-sm leading-6 text-gray-500">PetStation vừa gửi một liên kết xác minh đến email bạn đã đăng ký. Hãy mở email và bấm vào liên kết để hoàn tất.</p>

        @if (session('status') == 'verification-link-sent')
            <div class="mt-5 flex gap-3 rounded-2xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm font-medium leading-6 text-teal-800" role="status">
                <span aria-hidden="true">✓</span><span>Liên kết xác minh mới đã được gửi đến địa chỉ email của bạn.</span>
            </div>
        @endif

        <div class="mt-7 space-y-3">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" class="w-full rounded-2xl bg-orange-500 px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-orange-200 transition hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2">Gửi lại email xác minh</button>
            </form>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full rounded-2xl border border-gray-200 bg-white px-5 py-3 text-sm font-bold text-gray-600 transition hover:border-orange-200 hover:text-orange-600">Đăng xuất</button>
            </form>
        </div>
        <p class="mt-5 text-center text-xs leading-5 text-gray-400">Chưa thấy email? Hãy kiểm tra thư mục Spam hoặc Thư rác.</p>
    </div>
</x-guest-layout>
