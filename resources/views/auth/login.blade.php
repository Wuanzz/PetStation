<x-guest-layout>
    <x-slot name="title">Đăng nhập</x-slot>

    <div x-data="{ showPassword: false }">
        <div>
            <span class="inline-flex rounded-full bg-orange-50 px-3 py-1 text-xs font-bold uppercase tracking-wider text-orange-600">Chào mừng trở lại</span>
            <h1 class="mt-3 text-3xl font-black tracking-tight text-gray-900">Đăng nhập PetStation</h1>
            <p class="mt-2 text-sm leading-6 text-gray-500">Tiếp tục chăm sóc và lưu giữ những điều tốt nhất cho bé cưng.</p>
        </div>

        @if (session('status'))
            <div class="mt-5 flex gap-3 rounded-2xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm font-medium text-teal-800" role="status">
                <span aria-hidden="true">✓</span><span>{{ session('status') }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="mt-7 space-y-5">
            @csrf

            <div>
                <label for="email" class="text-sm font-bold text-gray-700">Địa chỉ email</label>
                <div class="relative mt-2">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-gray-400" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 6h16v12H4z" stroke-linejoin="round"/><path d="m4 7 8 6 8-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                    <input id="email" x-ref="email" class="block w-full rounded-2xl border-gray-200 py-3 pl-12 pr-4 text-sm placeholder:text-gray-400 focus:border-orange-500 focus:ring-orange-500" type="email" name="email" value="{{ old('email') }}" placeholder="ban@petstation.vn" required autofocus autocomplete="username">
                </div>
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>

            <div>
                <div class="flex items-center justify-between gap-4">
                    <label for="password" class="text-sm font-bold text-gray-700">Mật khẩu</label>
                    @if (Route::has('password.request'))
                        <a class="text-sm font-semibold text-orange-600 transition hover:text-orange-700" href="{{ route('password.request') }}">Quên mật khẩu?</a>
                    @endif
                </div>
                <div class="relative mt-2">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-gray-400" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3" stroke-linecap="round"/></svg>
                    </span>
                    <input id="password" x-ref="password" class="block w-full rounded-2xl border-gray-200 py-3 pl-12 pr-12 text-sm placeholder:text-gray-400 focus:border-orange-500 focus:ring-orange-500" :type="showPassword ? 'text' : 'password'" name="password" placeholder="Nhập mật khẩu" required autocomplete="current-password">
                    <button type="button" @click="showPassword = !showPassword" class="absolute inset-y-0 right-0 flex items-center px-4 text-gray-400 transition hover:text-orange-600 focus:outline-none" :aria-label="showPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'">
                        <svg x-show="!showPassword" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                        <svg x-cloak x-show="showPassword" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m4 4 16 16M10.5 6.2A9.8 9.8 0 0 1 12 6c6 0 9.5 6 9.5 6a17 17 0 0 1-2.1 2.8M6.2 6.2C3.8 8 2.5 12 2.5 12s3.5 6 9.5 6a9 9 0 0 0 3-.5" stroke-linecap="round"/><path d="M9.8 9.8a3 3 0 0 0 4.4 4.4"/></svg>
                    </button>
                </div>
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            <label for="remember_me" class="flex w-fit cursor-pointer items-center gap-3 text-sm text-gray-600">
                <input id="remember_me" type="checkbox" class="h-4 w-4 rounded border-gray-300 text-orange-500 focus:ring-orange-500" name="remember" {{ old('remember') ? 'checked' : '' }}>
                <span>Ghi nhớ đăng nhập</span>
            </label>

            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-2xl bg-orange-500 px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-orange-200 transition hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2">
                Đăng nhập
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="m7.5 5 5 5-5 5" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-gray-500">
            Chưa có tài khoản?
            <a href="{{ route('register') }}" class="font-bold text-orange-600 hover:text-orange-700">Đăng ký miễn phí</a>
        </p>

        @if (app()->environment('local'))
            <div class="mt-6 rounded-2xl border border-dashed border-teal-300 bg-teal-50/70 p-4">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs font-bold uppercase tracking-wider text-teal-800">Tài khoản dùng thử</p>
                    <span class="rounded-full bg-white px-2 py-1 text-[10px] font-bold text-teal-700">Chỉ môi trường local</span>
                </div>
                <div class="mt-3 grid grid-cols-3 gap-2 text-xs">
                    @foreach ([['Khách hàng', 'customer@petstation.vn'], ['Nhân viên', 'staff1@petstation.vn'], ['Quản trị', 'admin@petstation.vn']] as [$role, $email])
                        <button type="button" @click="$refs.email.value = '{{ $email }}'; $refs.password.value = '12345678'" class="rounded-xl border border-teal-100 bg-white px-2 py-2.5 font-semibold text-gray-700 transition hover:border-teal-400 hover:text-teal-700" title="Điền {{ $email }}">{{ $role }}</button>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-guest-layout>
