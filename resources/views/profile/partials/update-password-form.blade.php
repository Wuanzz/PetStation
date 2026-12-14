<section>
    <header>
        <h2 class="text-xl font-black text-slate-900">
            Đổi mật khẩu
        </h2>

        <p class="mt-1 text-sm text-stone-500">
            Sử dụng mật khẩu mạnh, dài tối thiểu 8 ký tự để bảo vệ tài khoản PetStation của bạn.
        </p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-6 space-y-5">
        @csrf
        @method('put')

        <div>
            <label for="update_password_current_password" class="block text-sm font-bold text-slate-700">Mật khẩu hiện tại</label>
            <input
                id="update_password_current_password"
                name="current_password"
                type="password"
                autocomplete="current-password"
                required
                oninvalid="this.setCustomValidity('Vui lòng nhập mật khẩu hiện tại.')"
                oninput="this.setCustomValidity('')"
                class="mt-1.5 block w-full rounded-xl border-stone-300 text-sm focus:border-orange-500 focus:ring-orange-500"
            >
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
        </div>

        <div>
            <label for="update_password_password" class="block text-sm font-bold text-slate-700">Mật khẩu mới</label>
            <input
                id="update_password_password"
                name="password"
                type="password"
                autocomplete="new-password"
                required
                oninvalid="this.setCustomValidity('Vui lòng nhập mật khẩu mới.')"
                oninput="this.setCustomValidity('')"
                class="mt-1.5 block w-full rounded-xl border-stone-300 text-sm focus:border-orange-500 focus:ring-orange-500"
            >
            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
        </div>

        <div>
            <label for="update_password_password_confirmation" class="block text-sm font-bold text-slate-700">Xác nhận mật khẩu mới</label>
            <input
                id="update_password_password_confirmation"
                name="password_confirmation"
                type="password"
                autocomplete="new-password"
                required
                oninvalid="this.setCustomValidity('Vui lòng nhập lại mật khẩu mới.')"
                oninput="this.setCustomValidity('')"
                class="mt-1.5 block w-full rounded-xl border-stone-300 text-sm focus:border-orange-500 focus:ring-orange-500"
            >
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex flex-wrap items-center gap-4 pt-1">
            <button type="submit" class="rounded-xl bg-slate-900 px-6 py-2.5 text-sm font-black text-white shadow-sm transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900 focus:ring-offset-2">
                Cập nhật mật khẩu
            </button>

            @if (session('status') === 'password-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2500)"
                    class="text-sm font-semibold text-teal-700"
                >✓ Đã cập nhật mật khẩu.</p>
            @endif
        </div>
    </form>
</section>
