@extends('layouts.client')

@section('title', 'Đơn hàng ' . $order->order_code . ' | PetStation')
@section('meta_robots', 'noindex, nofollow')

@section('content')
@php
    $canConfirmVietQr = $order->can_confirm_vietqr ?? (
        $order->payment_method === 'vietqr'
        && $order->payment_status === 'unpaid'
        && ! in_array($order->order_status, ['completed', 'cancelled'], true)
    );
    $isCancelled = $order->order_status === 'cancelled';
    $isPaid = $order->payment_status === 'paid';
    $isRefunded = $order->payment_status === 'refunded';
    $headerHeading = $isCancelled
        ? 'Đơn hàng đã hủy'
        : ($order->payment_method === 'vietqr'
            ? ($canConfirmVietQr ? 'Đơn hàng đã được tạo' : ($isPaid ? 'Đã thanh toán thành công' : 'Trạng thái đơn hàng'))
            : 'Đặt hàng thành công!');
    $isRefundPending = $order->refund_status === 'pending';
    $paymentStatusText = $isRefundPending
        ? '↺ Chờ hoàn tiền'
        : match ($order->payment_status) {
            'paid' => '✓ Đã thanh toán',
            'refunded' => '↺ Đã hoàn tiền',
            default => '● Chưa thanh toán',
        };
    $paymentStatusClass = $isRefundPending
        ? 'text-red-700'
        : match ($order->payment_status) {
            'paid' => 'text-teal-700',
            'refunded' => 'text-blue-700',
            default => 'text-amber-700',
        };
@endphp
<div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8" x-data="{ copied: '', async copy(value, key) { try { if (navigator.clipboard && window.isSecureContext) { await navigator.clipboard.writeText(value) } else { const field = document.createElement('textarea'); field.value = value; field.setAttribute('readonly', ''); field.style.position = 'fixed'; field.style.opacity = '0'; document.body.appendChild(field); field.select(); document.execCommand('copy'); field.remove() } this.copied = key; setTimeout(() => { if (this.copied === key) this.copied = '' }, 1800) } catch (error) { this.copied = 'error'; setTimeout(() => this.copied = '', 2200) } } }">
    <nav class="mx-auto mb-10 max-w-2xl" aria-label="Tiến trình thanh toán"><div class="grid grid-cols-[auto_1fr_auto_1fr_auto] items-center">@foreach(['Giỏ hàng','Thanh toán','Hoàn tất'] as $step)<div class="text-center text-teal-700"><span class="mx-auto grid h-9 w-9 place-items-center rounded-full bg-teal-600 font-black text-white {{ $loop->last ? 'ring-4 ring-teal-100' : '' }}">✓</span><span class="mt-2 block text-xs font-bold">{{ $step }}</span></div>@unless($loop->last)<span class="h-1 bg-teal-600"></span>@endunless @endforeach</div></nav>

    <div class="overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-sm">
        <header class="bg-gradient-to-br {{ $isCancelled ? 'from-slate-700 to-slate-800' : 'from-teal-600 to-teal-700' }} px-6 py-9 text-center text-white"><div class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-white/15 text-4xl ring-8 ring-white/10">{{ $isCancelled ? '✕' : ($canConfirmVietQr ? '▦' : '✓') }}</div><p class="mt-5 text-xs font-bold uppercase tracking-[.2em] text-teal-100">Bước 3 · Hoàn tất</p><h1 class="mt-2 text-3xl font-black">{{ $headerHeading }}</h1><p class="mt-2 text-sm text-teal-50">Mã đơn hàng <b class="rounded-lg bg-white/15 px-2 py-1">{{ $order->order_code }}</b></p></header>

        <div class="p-5 sm:p-8">
            @if($order->payment_method === 'vietqr')
                @if($canConfirmVietQr)
                    <section class="grid items-center gap-8 rounded-2xl border border-orange-200 bg-orange-50/60 p-5 md:grid-cols-[320px_1fr] md:p-7">
                        <div class="mx-auto w-full max-w-[320px] rounded-3xl bg-white p-3 shadow-xl shadow-orange-100 ring-1 ring-stone-200"><div class="rounded-2xl border border-dashed border-orange-300 p-2"><img src="{{ $qrUrl }}" alt="Mã VietQR cho đơn {{ $order->order_code }}" class="aspect-square w-full object-contain" decoding="async"></div><p class="mt-2 text-center text-[11px] font-bold text-stone-400">VietQR · Quét bằng ứng dụng ngân hàng</p></div>
                        <div><span class="rounded-full bg-orange-100 px-3 py-1 text-xs font-bold text-orange-700">{{ $order->payment_claimed_at ? 'Đã báo chuyển khoản · chờ đối soát' : 'Chờ chuyển khoản' }}</span><h2 class="mt-3 text-2xl font-black">Thông tin thanh toán</h2><p class="mt-1 text-sm text-stone-500">Quét mã hoặc sao chép chính xác thông tin bên dưới.</p>
                            <dl class="mt-5 space-y-3 text-sm"><div class="rounded-xl bg-white p-3 ring-1 ring-stone-200"><dt class="text-xs text-stone-500">Ngân hàng · Chủ tài khoản</dt><dd class="mt-1 font-black">{{ config('services.vietqr.bank_id') }} · {{ config('services.vietqr.account_name') }}</dd></div><div class="flex items-center justify-between gap-3 rounded-xl bg-white p-3 ring-1 ring-stone-200"><div><dt class="text-xs text-stone-500">Số tài khoản</dt><dd class="mt-1 text-lg font-black tracking-wider">{{ config('services.vietqr.account_no') }}</dd></div><button type="button" x-on:click="copy(@js((string) config('services.vietqr.account_no')), 'account')" class="rounded-lg bg-stone-100 px-3 py-2 text-xs font-bold text-slate-700 hover:bg-stone-200" x-text="copied === 'account' ? 'Đã sao chép ✓' : 'Sao chép'"></button></div><div class="rounded-xl bg-white p-3 ring-1 ring-stone-200"><dt class="text-xs text-stone-500">Số tiền</dt><dd class="mt-1 text-2xl font-black text-orange-600">{{ number_format((float) $order->total_amount, 0, ',', '.') }}₫</dd></div><div class="flex items-center justify-between gap-3 rounded-xl bg-white p-3 ring-1 ring-stone-200"><div><dt class="text-xs text-stone-500">Nội dung chuyển khoản</dt><dd class="mt-1 font-black text-teal-700">{{ $order->order_code }}</dd></div><button type="button" x-on:click="copy(@js($order->order_code), 'content')" class="rounded-lg bg-teal-50 px-3 py-2 text-xs font-bold text-teal-700 hover:bg-teal-100" x-text="copied === 'content' ? 'Đã sao chép ✓' : 'Sao chép'"></button></div></dl>
                            <p class="sr-only" aria-live="polite" x-text="copied === 'error' ? 'Không thể sao chép tự động. Vui lòng sao chép thủ công.' : (copied ? 'Đã sao chép!' : '')"></p>
                            <p x-show="copied === 'error'" class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-xs font-semibold text-red-700" role="alert">Không thể sao chép tự động. Vui lòng sao chép thủ công.</p>
                            <p class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs leading-5 text-amber-800"><b>Lưu ý:</b> Giữ nguyên nội dung để hệ thống đối soát nhanh và chính xác.</p>
                            <form action="{{ route('checkout.vietqr.confirm', $order->order_code) }}" method="POST" class="mt-4" x-data="{ submitting: false }" @submit="if (submitting) { $event.preventDefault() } else { submitting = true }">@csrf<button type="submit" :disabled="submitting" class="w-full rounded-xl bg-teal-600 py-3 font-black text-white transition hover:bg-teal-700 disabled:cursor-wait disabled:opacity-70" x-text="submitting ? 'Đang xác nhận...' : 'Tôi đã chuyển khoản'"></button></form>
                        </div>
                    </section>
                @elseif($isCancelled)
                    <section class="rounded-2xl border border-red-200 bg-red-50 p-5 text-center">
                        <span class="inline-flex rounded-full bg-red-100 px-3 py-1 text-xs font-bold text-red-700">Đã hủy</span>
                        <h2 class="mt-3 text-xl font-black text-red-900">Đơn hàng đã bị hủy</h2>
                        <p class="mt-1 text-sm text-red-700">{{ $isRefundPending ? 'Đơn hàng đã thanh toán đang chờ quản trị viên xác nhận hoàn tiền cho bạn.' : ($isRefunded ? 'Giao dịch đã được ghi nhận hoàn tiền theo chính sách của PetStation.' : 'Đơn hàng không còn hiệu lực thanh toán, vui lòng không chuyển khoản thêm cho mã đơn này.') }}</p>
                    </section>
                @elseif($isPaid)
                    <section class="rounded-2xl border border-teal-200 bg-teal-50 p-5 text-center">
                        <span class="inline-flex rounded-full bg-teal-100 px-3 py-1 text-xs font-bold text-teal-800">Đã thanh toán</span>
                        <h2 class="mt-3 text-xl font-black text-teal-900">PetStation đã xác nhận thanh toán VietQR</h2>
                        <p class="mt-1 text-sm text-teal-700">Đơn hàng của bạn đã được đối soát thành công và đang được xử lý. Bạn không cần chuyển khoản thêm.</p>
                    </section>
                @else
                    <section class="rounded-2xl border border-stone-200 bg-stone-50 p-5 text-center">
                        <span class="inline-flex rounded-full bg-stone-200 px-3 py-1 text-xs font-bold text-stone-700">{{ $paymentStatusText }}</span>
                        <h2 class="mt-3 text-xl font-black text-slate-900">Đơn hàng không còn chờ xác nhận chuyển khoản</h2>
                        <p class="mt-1 text-sm text-stone-600">Vui lòng kiểm tra trạng thái mới nhất trong trang theo dõi đơn hàng.</p>
                    </section>
                @endif
            @else
                <p class="text-center text-stone-600">{{ $isCancelled ? 'Đơn hàng này đã bị hủy.' : 'PetStation đã tiếp nhận đơn hàng và sẽ sớm liên hệ với bạn để xác nhận.' }}</p>
            @endif

            <div class="mt-7 grid gap-5 md:grid-cols-2"><section class="rounded-2xl border border-stone-200 p-5"><div class="flex items-center gap-2"><span>📍</span><h2 class="font-black">Thông tin nhận hàng</h2></div><p class="mt-3 text-sm font-bold">{{ $order->receiver_name }} · {{ $order->receiver_phone }}</p><p class="mt-1 text-sm leading-6 text-stone-600">{{ $order->shipping_address }}</p></section><section class="rounded-2xl border border-stone-200 p-5"><div class="flex items-center gap-2"><span>🧾</span><h2 class="font-black">Tóm tắt thanh toán</h2></div><p class="mt-3 text-2xl font-black text-orange-600">{{ number_format((float) $order->total_amount, 0, ',', '.') }}₫</p><p class="mt-1 text-xs font-bold {{ $paymentStatusClass }}">{{ $paymentStatusText }}</p></section></div>
            <div class="mt-8 flex flex-wrap justify-center gap-3"><a href="{{ route('my-orders.show', $order->order_code) }}" class="rounded-xl border border-stone-300 px-5 py-3 font-bold text-slate-700 hover:bg-stone-50">Theo dõi đơn hàng</a><a href="{{ route('shop.index') }}" class="rounded-xl bg-slate-900 px-6 py-3 font-bold text-white hover:bg-slate-800">Tiếp tục mua sắm</a></div>
        </div>
    </div>
</div>
@endsection
