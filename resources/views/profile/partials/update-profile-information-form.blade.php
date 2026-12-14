<section>
    <header>
        <h2 class="text-xl font-black text-slate-900">
            Thông tin cá nhân
        </h2>

        <p class="mt-1 text-sm text-stone-500">
            Cập nhật họ tên, email, số điện thoại và địa chỉ giao hàng mặc định của bạn.
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-5">
        @csrf
        @method('patch')

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="name" class="block text-sm font-bold text-slate-700">Họ và tên <span class="text-red-500">*</span></label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name', $user->name) }}"
                    required
                    autofocus
                    autocomplete="name"
                    oninvalid="this.setCustomValidity('Vui lòng nhập họ và tên.')"
                    oninput="this.setCustomValidity('')"
                    class="mt-1.5 block w-full rounded-xl border-stone-300 text-sm focus:border-orange-500 focus:ring-orange-500"
                >
                <x-input-error class="mt-2" :messages="$errors->get('name')" />
            </div>

            <div>
                <label for="phone" class="block text-sm font-bold text-slate-700">Số điện thoại</label>
                <input
                    id="phone"
                    name="phone"
                    type="tel"
                    value="{{ old('phone', $user->phone) }}"
                    maxlength="20"
                    placeholder="VD: 0901234567"
                    autocomplete="tel"
                    class="mt-1.5 block w-full rounded-xl border-stone-300 text-sm focus:border-orange-500 focus:ring-orange-500"
                >
                <x-input-error class="mt-2" :messages="$errors->get('phone')" />
            </div>
        </div>

        <div>
            <label for="email" class="block text-sm font-bold text-slate-700">Địa chỉ email <span class="text-red-500">*</span></label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email', $user->email) }}"
                required
                autocomplete="username"
                oninvalid="this.setCustomValidity(this.validity.valueMissing ? 'Vui lòng nhập địa chỉ email.' : 'Địa chỉ email không đúng định dạng.')"
                oninput="this.setCustomValidity('')"
                class="mt-1.5 block w-full rounded-xl border-stone-300 text-sm focus:border-orange-500 focus:ring-orange-500"
            >
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-3">
                    <p class="text-sm text-amber-900">
                        Địa chỉ email của bạn chưa được xác thực.

                        <button form="send-verification" class="font-bold text-orange-600 underline hover:text-orange-700 focus:outline-none">
                            Nhấn vào đây để gửi lại email xác thực.
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 text-sm font-semibold text-teal-700">
                            Liên kết xác thực mới đã được gửi đến địa chỉ email của bạn.
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div>
            <label for="address" class="block text-sm font-bold text-slate-700">Địa chỉ giao hàng mặc định</label>
            <textarea
                id="address"
                name="address"
                rows="3"
                maxlength="1000"
                placeholder="Số nhà, tên đường, phường/xã, quận/huyện, tỉnh/thành phố..."
                autocomplete="street-address"
                class="mt-1.5 block w-full rounded-xl border-stone-300 text-sm focus:border-orange-500 focus:ring-orange-500"
            >{{ old('address', $user->address) }}</textarea>
            <x-input-error class="mt-2" :messages="$errors->get('address')" />
        </div>

        <div class="flex flex-wrap items-center gap-4 pt-1">
            <button type="submit" class="rounded-xl bg-orange-500 px-6 py-2.5 text-sm font-black text-white shadow-sm transition hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2">
                Lưu thay đổi
            </button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2500)"
                    class="text-sm font-semibold text-teal-700"
                >✓ Đã lưu thay đổi.</p>
            @endif
        </div>
    </form>
</section>
