<x-guest-layout>
    <x-slot name="title">Quên mật khẩu</x-slot>

    <div>
        <span class="grid h-12 w-12 place-items-center rounded-2xl bg-orange-50 text-2xl" aria-hidden="true">🔑</span>
        <h1 class="mt-4 text-3xl font-black tracking-tight text-gray-900">Quên mật khẩu?</h1>
        <p class="mt-2 text-sm leading-6 text-gray-500">Nhập email đã đăng ký. PetStation sẽ gửi cho bạn liên kết an toàn để tạo mật khẩu mới.</p>

        @if (session('status'))
            <div class="mt-5 flex gap-3 rounded-2xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm font-medium leading-6 text-teal-800" role="status"><span aria-hidden="true">✓</span><span>{{ session('status') }}</span></div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="mt-7 space-y-5">
            @csrf
            <div>
                <label for="email" class="text-sm font-bold text-gray-700">Địa chỉ email</label>
                <input id="email" class="mt-2 block w-full rounded-2xl border-gray-200 px-4 py-3 text-sm placeholder:text-gray-400 focus:border-orange-500 focus:ring-orange-500" type="email" name="email" value="{{ old('email') }}" placeholder="ban@petstation.vn" required autofocus autocomplete="username">
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>
            <button type="submit" class="w-full rounded-2xl bg-orange-500 px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-orange-200 transition hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2">Gửi liên kết đặt lại mật khẩu</button>
        </form>
        <a href="{{ route('login') }}" class="mx-auto mt-6 flex w-fit items-center gap-2 text-sm font-bold text-gray-500 transition hover:text-orange-600"><span aria-hidden="true">←</span> Quay lại Đăng nhập</a>
    </div>
</x-guest-layout>
