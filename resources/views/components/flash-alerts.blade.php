@php
    $alerts = collect([
        ['type' => 'success', 'message' => session('success')],
        ['type' => 'warning', 'message' => session('warning')],
        ['type' => 'error', 'message' => session('error')],
    ])->filter(fn ($alert) => filled($alert['message']));

    $styles = [
        'success' => ['border-teal-200 bg-teal-50 text-teal-900', 'bg-teal-100 text-teal-700', '✓', 'Thành công'],
        'warning' => ['border-amber-200 bg-amber-50 text-amber-900', 'bg-amber-100 text-amber-800', '!', 'Lưu ý'],
        'error' => ['border-red-200 bg-red-50 text-red-900', 'bg-red-100 text-red-700', '!', 'Có lỗi xảy ra'],
    ];
@endphp

@if($alerts->isNotEmpty() || $errors->any())
    <div {{ $attributes->class(['space-y-3']) }} aria-live="polite" aria-atomic="true">
        @foreach($alerts as $alert)
            @php([$panelClass, $iconClass, $icon, $title] = $styles[$alert['type']])
            <div
                x-data="{ visible: true, timer: null }"
                x-init="@if($alert['type'] === 'success') timer = setTimeout(() => visible = false, 5000) @endif"
                x-show="visible"
                x-transition:leave="transition ease-in duration-500"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 -translate-y-2"
                x-on:keydown.escape.window="visible = false"
                class="flex items-start gap-3 rounded-2xl border px-4 py-3.5 text-sm shadow-sm {{ $panelClass }}"
                role="{{ $alert['type'] === 'error' ? 'alert' : 'status' }}"
            >
                <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full font-black {{ $iconClass }}" aria-hidden="true">{{ $icon }}</span>
                <div class="min-w-0 flex-1">
                    <p class="font-black">{{ $title }}</p>
                    <p class="mt-0.5 break-words leading-5">{{ $alert['message'] }}</p>
                </div>
                <button type="button" x-on:click="visible = false; if (timer) clearTimeout(timer)" class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-xl leading-none opacity-60 transition hover:bg-black/5 hover:opacity-100 focus:outline-none focus:ring-2 focus:ring-current" aria-label="Đóng thông báo">×</button>
            </div>
        @endforeach

        @if($errors->any())
            <div
                x-data="{ visible: true }"
                x-show="visible"
                x-transition:leave="transition ease-in duration-300"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-3.5 text-sm text-red-900 shadow-sm"
                role="alert"
            >
                <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-red-100 font-black text-red-700" aria-hidden="true">!</span>
                <div class="min-w-0 flex-1">
                    <p class="font-black">Vui lòng kiểm tra lại thông tin</p>
                    <ul class="mt-1.5 list-disc space-y-1 pl-5 leading-5">
                        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
                <button type="button" x-on:click="visible = false" class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-xl leading-none opacity-60 transition hover:bg-red-100 hover:opacity-100 focus:outline-none focus:ring-2 focus:ring-red-500" aria-label="Đóng danh sách lỗi">×</button>
            </div>
        @endif
    </div>
@endif
