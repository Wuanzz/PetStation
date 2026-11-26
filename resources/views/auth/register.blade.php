<x-guest-layout>
    <x-slot name="title">Đăng ký tài khoản</x-slot>

    <div x-data="{ showPassword: false, showConfirmation: false }">
        <span class="inline-flex rounded-full bg-orange-50 px-3 py-1 text-xs font-bold uppercase tracking-wider text-orange-600">Thành viên mới</span>
        <h1 class="mt-3 text-3xl font-black tracking-tight text-gray-900">Tạo tài khoản PetStation</h1>
        <p class="mt-2 text-sm leading-6 text-gray-500">Chỉ vài bước để bắt đầu hành trình chăm sóc bé cưng tiện lợi hơn.</p>

        <form method="POST" action="{{ route('register') }}" class="mt-7 space-y-4">
            @csrf
            <div>
                <label for="name" class="text-sm font-bold text-gray-700">Họ và tên</label>
                <input id="name" class="mt-2 block w-full rounded-2xl border-gray-200 px-4 py-3 text-sm placeholder:text-gray-400 focus:border-orange-500 focus:ring-orange-500" type="text" name="name" value="{{ old('name') }}" placeholder="Nguyễn Minh Anh" required autofocus autocomplete="name">
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>
            <div>
                <label for="email" class="text-sm font-bold text-gray-700">Địa chỉ email</label>
                <input id="email" class="mt-2 block w-full rounded-2xl border-gray-200 px-4 py-3 text-sm placeholder:text-gray-400 focus:border-orange-500 focus:ring-orange-500" type="email" name="email" value="{{ old('email') }}" placeholder="ban@petstation.vn" required autocomplete="username">
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>
            <div>
                <label for="password" class="text-sm font-bold text-gray-700">Mật khẩu</label>
                <div class="relative mt-2">
                    <input id="password" class="block w-full rounded-2xl border-gray-200 px-4 py-3 pr-16 text-sm placeholder:text-gray-400 focus:border-orange-500 focus:ring-orange-500" :type="showPassword ? 'text' : 'password'" name="password" placeholder="Tối thiểu 8 ký tự" required autocomplete="new-password">
                    <button type="button" @click="showPassword = !showPassword" class="absolute inset-y-0 right-0 px-4 text-xs font-bold text-gray-400 hover:text-orange-600 focus:outline-none" x-text="showPassword ? 'Ẩn' : 'Hiện'" :aria-label="showPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'"></button>
                </div>
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>
            <div>
                <label for="password_confirmation" class="text-sm font-bold text-gray-700">Xác nhận mật khẩu</label>
                <div class="relative mt-2">
                    <input id="password_confirmation" class="block w-full rounded-2xl border-gray-200 px-4 py-3 pr-16 text-sm placeholder:text-gray-400 focus:border-orange-500 focus:ring-orange-500" :type="showConfirmation ? 'text' : 'password'" name="password_confirmation" placeholder="Nhập lại mật khẩu" required autocomplete="new-password">
                    <button type="button" @click="showConfirmation = !showConfirmation" class="absolute inset-y-0 right-0 px-4 text-xs font-bold text-gray-400 hover:text-orange-600 focus:outline-none" x-text="showConfirmation ? 'Ẩn' : 'Hiện'" :aria-label="showConfirmation ? 'Ẩn mật khẩu xác nhận' : 'Hiện mật khẩu xác nhận'"></button>
                </div>
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
            </div>
            <p class="text-xs leading-5 text-gray-400">Bằng việc đăng ký, bạn đồng ý sử dụng PetStation một cách an toàn và có trách nhiệm.</p>
            <button type="submit" class="w-full rounded-2xl bg-orange-500 px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-orange-200 transition hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2">Tạo tài khoản</button>
        </form>
        <p class="mt-6 text-center text-sm text-gray-500">Đã có tài khoản? <a href="{{ route('login') }}" class="font-bold text-orange-600 hover:text-orange-700">Đăng nhập ngay</a></p>
    </div>
</x-guest-layout>
