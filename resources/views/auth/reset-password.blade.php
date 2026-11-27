<x-guest-layout>
    <x-slot name="title">Đặt lại mật khẩu</x-slot>

    <div x-data="{ showPassword: false, showConfirmation: false }">
        <span class="grid h-12 w-12 place-items-center rounded-2xl bg-orange-50 text-2xl" aria-hidden="true">🔒</span>
        <h1 class="mt-4 text-3xl font-black tracking-tight text-gray-900">Tạo mật khẩu mới</h1>
        <p class="mt-2 text-sm leading-6 text-gray-500">Chọn mật khẩu mới dễ nhớ với bạn nhưng khó đoán với người khác.</p>

        <form method="POST" action="{{ route('password.store') }}" class="mt-7 space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $request->route('token') }}">
            <div>
                <label for="email" class="text-sm font-bold text-gray-700">Địa chỉ email</label>
                <input id="email" class="mt-2 block w-full rounded-2xl border-gray-200 px-4 py-3 text-sm focus:border-orange-500 focus:ring-orange-500" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username">
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>
            <div>
                <label for="password" class="text-sm font-bold text-gray-700">Mật khẩu mới</label>
                <div class="relative mt-2">
                    <input id="password" class="block w-full rounded-2xl border-gray-200 px-4 py-3 pr-16 text-sm placeholder:text-gray-400 focus:border-orange-500 focus:ring-orange-500" :type="showPassword ? 'text' : 'password'" name="password" placeholder="Tối thiểu 8 ký tự" required autocomplete="new-password">
                    <button type="button" @click="showPassword = !showPassword" class="absolute inset-y-0 right-0 px-4 text-xs font-bold text-gray-400 hover:text-orange-600" x-text="showPassword ? 'Ẩn' : 'Hiện'" :aria-label="showPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'"></button>
                </div>
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>
            <div>
                <label for="password_confirmation" class="text-sm font-bold text-gray-700">Xác nhận mật khẩu mới</label>
                <div class="relative mt-2">
                    <input id="password_confirmation" class="block w-full rounded-2xl border-gray-200 px-4 py-3 pr-16 text-sm placeholder:text-gray-400 focus:border-orange-500 focus:ring-orange-500" :type="showConfirmation ? 'text' : 'password'" name="password_confirmation" placeholder="Nhập lại mật khẩu mới" required autocomplete="new-password">
                    <button type="button" @click="showConfirmation = !showConfirmation" class="absolute inset-y-0 right-0 px-4 text-xs font-bold text-gray-400 hover:text-orange-600" x-text="showConfirmation ? 'Ẩn' : 'Hiện'" :aria-label="showConfirmation ? 'Ẩn mật khẩu xác nhận' : 'Hiện mật khẩu xác nhận'"></button>
                </div>
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
            </div>
            <button type="submit" class="mt-2 w-full rounded-2xl bg-orange-500 px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-orange-200 transition hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2">Lưu mật khẩu mới</button>
        </form>
    </div>
</x-guest-layout>
