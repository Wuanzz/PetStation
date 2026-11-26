<x-guest-layout>
    <x-slot name="title">Xác nhận mật khẩu</x-slot>

    <div x-data="{ showPassword: false }">
        <span class="grid h-12 w-12 place-items-center rounded-2xl bg-orange-50 text-2xl" aria-hidden="true">🛡️</span>
        <h1 class="mt-4 text-3xl font-black tracking-tight text-gray-900">Xác nhận mật khẩu</h1>
        <p class="mt-2 text-sm leading-6 text-gray-500">Đây là khu vực bảo mật. Vui lòng nhập lại mật khẩu trước khi tiếp tục.</p>

        <form method="POST" action="{{ route('password.confirm') }}" class="mt-7 space-y-5">
            @csrf
            <div>
                <label for="password" class="text-sm font-bold text-gray-700">Mật khẩu</label>
                <div class="relative mt-2">
                    <input id="password" class="block w-full rounded-2xl border-gray-200 px-4 py-3 pr-16 text-sm placeholder:text-gray-400 focus:border-orange-500 focus:ring-orange-500" :type="showPassword ? 'text' : 'password'" name="password" placeholder="Nhập mật khẩu hiện tại" required autocomplete="current-password">
                    <button type="button" @click="showPassword = !showPassword" class="absolute inset-y-0 right-0 px-4 text-xs font-bold text-gray-400 hover:text-orange-600" x-text="showPassword ? 'Ẩn' : 'Hiện'" :aria-label="showPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'"></button>
                </div>
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>
            <button type="submit" class="w-full rounded-2xl bg-orange-500 px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-orange-200 transition hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2">Xác nhận và tiếp tục</button>
        </form>
    </div>
</x-guest-layout>
