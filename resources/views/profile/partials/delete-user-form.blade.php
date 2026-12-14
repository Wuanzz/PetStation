<section class="space-y-5">
    <header>
        <h2 class="text-xl font-black text-red-700">
            Xóa tài khoản
        </h2>

        <p class="mt-1 text-sm text-stone-500">
            Sau khi xóa tài khoản, toàn bộ dữ liệu hồ sơ thú cưng và thông tin liên quan sẽ bị xóa vĩnh viễn và không thể khôi phục.
        </p>
    </header>

    @if ($errors->userDeletion->has('account'))
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700" role="alert">
            {{ $errors->userDeletion->first('account') }}
        </div>
    @endif

    <button
        type="button"
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
        class="rounded-xl bg-red-600 px-5 py-2.5 text-sm font-black text-white shadow-sm transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2"
    >Xóa tài khoản</button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-lg font-black text-slate-900">
                Bạn chắc chắn muốn xóa tài khoản này?
            </h2>

            <p class="mt-2 text-sm text-stone-600">
                Thao tác này không thể hoàn tác. Vui lòng nhập mật khẩu hiện tại để xác nhận xóa vĩnh viễn tài khoản của bạn.
            </p>

            <x-input-error :messages="$errors->userDeletion->get('account')" class="mt-3" />

            <div class="mt-5">
                <label for="delete_account_password" class="sr-only">Mật khẩu xác nhận</label>

                <input
                    id="delete_account_password"
                    name="password"
                    type="password"
                    required
                    placeholder="Nhập mật khẩu để xác nhận"
                    oninvalid="this.setCustomValidity('Vui lòng nhập mật khẩu để xác nhận xóa tài khoản.')"
                    oninput="this.setCustomValidity('')"
                    class="mt-1 block w-full rounded-xl border-stone-300 text-sm focus:border-red-500 focus:ring-red-500 sm:w-3/4"
                >

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex flex-wrap justify-end gap-3">
                <button
                    type="button"
                    x-on:click="$dispatch('close')"
                    class="rounded-xl border border-stone-300 bg-white px-4 py-2 text-sm font-bold text-slate-700 transition hover:bg-stone-50"
                >
                    Hủy
                </button>

                <button
                    type="submit"
                    class="rounded-xl bg-red-600 px-5 py-2 text-sm font-black text-white transition hover:bg-red-700"
                >
                    Xác nhận xóa tài khoản
                </button>
            </div>
        </form>
    </x-modal>
</section>
