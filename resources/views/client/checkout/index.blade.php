@extends('layouts.client')

@section('title', 'Thanh toán | PetStation')
@section('meta_robots', 'noindex, nofollow')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
    <nav class="mx-auto mb-10 max-w-2xl" aria-label="Tiến trình thanh toán">
        <div class="grid grid-cols-[auto_1fr_auto_1fr_auto] items-center"><a href="{{ route('cart.index') }}" class="text-center text-orange-600"><span class="mx-auto grid h-9 w-9 place-items-center rounded-full bg-orange-500 font-black text-white">✓</span><span class="mt-2 block text-xs font-bold">Giỏ hàng</span></a><span class="h-1 bg-orange-500"></span><div class="text-center text-orange-600"><span class="mx-auto grid h-9 w-9 place-items-center rounded-full bg-orange-500 font-black text-white ring-4 ring-orange-100">2</span><span class="mt-2 block text-xs font-bold">Thanh toán</span></div><span class="h-1 bg-stone-200"></span><div class="text-center text-stone-400"><span class="mx-auto grid h-9 w-9 place-items-center rounded-full bg-stone-200 font-black">3</span><span class="mt-2 block text-xs font-bold">Hoàn tất</span></div></div>
    </nav>

    <div class="mb-7"><p class="text-sm font-bold text-orange-600">THANH TOÁN AN TOÀN</p><h1 class="mt-1 text-3xl font-black text-slate-900">Hoàn tất đơn hàng</h1><p class="mt-1 text-sm text-stone-500">Kiểm tra thông tin và chọn cách thanh toán phù hợp.</p></div>

    <form action="{{ route('checkout.store') }}" method="POST" class="grid items-start gap-7 lg:grid-cols-[minmax(0,1fr)_380px]" x-data="{ payment: @js(old('payment_method', 'cod')), submitting: false }" x-on:submit="if (submitting) { $event.preventDefault() } else { submitting = true }" :aria-busy="submitting">
        @csrf
        <div class="space-y-6">
            <section class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-center gap-3"><span class="grid h-10 w-10 place-items-center rounded-xl bg-orange-50 text-xl">📍</span><div><p class="text-xs font-bold uppercase tracking-wider text-orange-600">Bước 1</p><h2 class="text-xl font-black">Thông tin nhận hàng</h2></div></div>
                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <label class="block"><span class="text-sm font-bold">Người nhận <b class="text-red-500">*</b></span><input name="receiver_name" value="{{ old('receiver_name', Auth::user()->name) }}" required autocomplete="name" class="mt-1.5 w-full rounded-xl border-stone-300 focus:border-orange-500 focus:ring-orange-500"></label>
                    <label class="block"><span class="text-sm font-bold">Số điện thoại <b class="text-red-500">*</b></span><input name="receiver_phone" value="{{ old('receiver_phone', Auth::user()->phone) }}" required autocomplete="tel" class="mt-1.5 w-full rounded-xl border-stone-300 focus:border-orange-500 focus:ring-orange-500"></label>
                    <label class="block sm:col-span-2"><span class="text-sm font-bold">Địa chỉ giao hàng <b class="text-red-500">*</b></span><textarea name="shipping_address" rows="3" required autocomplete="street-address" class="mt-1.5 w-full rounded-xl border-stone-300 focus:border-orange-500 focus:ring-orange-500">{{ old('shipping_address', Auth::user()->address) }}</textarea></label>
                    <label class="block sm:col-span-2"><span class="text-sm font-bold">Ghi chú <span class="font-normal text-stone-400">(không bắt buộc)</span></span><textarea name="note" rows="2" maxlength="1000" placeholder="Ví dụ: Giao giờ hành chính, gọi trước khi giao..." class="mt-1.5 w-full rounded-xl border-stone-300 focus:border-orange-500 focus:ring-orange-500">{{ old('note') }}</textarea></label>
                </div>
            </section>

            <section class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-center gap-3"><span class="grid h-10 w-10 place-items-center rounded-xl bg-teal-50 text-xl">💳</span><div><p class="text-xs font-bold uppercase tracking-wider text-teal-700">Bước 2</p><h2 class="text-xl font-black">Phương thức thanh toán</h2></div></div>
                <div class="mt-5 grid gap-3">
                    @foreach([
                        'cod' => ['📦', 'Thanh toán khi nhận hàng', 'Trả tiền mặt cho nhân viên giao hàng sau khi kiểm tra kiện hàng.', 'Không cần trả trước'],
                        'vietqr' => ['▦', 'Chuyển khoản VietQR', 'Quét mã QR đúng số tiền; hệ thống tạo sẵn nội dung chuyển khoản.', 'Đối soát nhanh'],
                        'vnpay' => ['💳', 'VNPay Sandbox', 'Thanh toán trực tuyến bằng thẻ ATM, tài khoản ngân hàng hoặc ví VNPay.', 'Môi trường thử nghiệm'],
                    ] as $method => [$icon, $label, $description, $tag])
                        <label class="relative flex cursor-pointer gap-4 rounded-2xl border p-4 transition-all hover:-translate-y-0.5 hover:shadow-sm" :class="payment === '{{ $method }}' ? 'border-orange-500 bg-orange-50/70 ring-2 ring-orange-100' : 'border-stone-200 bg-white hover:border-orange-200'">
                            <input type="radio" name="payment_method" value="{{ $method }}" x-model="payment" class="mt-1 text-orange-500 focus:ring-orange-500">
                            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-white text-2xl shadow-sm ring-1 ring-stone-100">{{ $icon }}</span>
                            <span class="min-w-0 flex-1"><span class="flex flex-wrap items-center gap-2"><b class="text-slate-900">{{ $label }}</b><small class="rounded-full bg-white px-2 py-0.5 font-bold text-teal-700 ring-1 ring-teal-100">{{ $tag }}</small></span><span class="mt-1 block text-sm leading-5 text-stone-500">{{ $description }}</span></span>
                            <span x-show="payment === '{{ $method }}'" class="absolute right-3 top-3 grid h-5 w-5 place-items-center rounded-full bg-orange-500 text-[10px] text-white">✓</span>
                        </label>
                    @endforeach
                </div>
                <div x-show="payment === 'vietqr'" x-transition class="mt-3 rounded-xl border border-teal-200 bg-teal-50 p-3 text-xs text-teal-800">Sau khi đặt hàng, mã VietQR sắc nét và nút sao chép thông tin chuyển khoản sẽ xuất hiện ngay.</div>
                <div x-show="payment === 'vnpay'" x-transition class="mt-3 rounded-xl border border-blue-200 bg-blue-50 p-3 text-xs text-blue-800">Bạn sẽ được chuyển đến cổng VNPay Sandbox và quay lại PetStation sau khi hoàn tất.</div>
            </section>
        </div>

        <aside class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-sm lg:sticky lg:top-28">
            <div class="flex items-center justify-between"><h2 class="text-xl font-black">Đơn hàng</h2><span class="rounded-full bg-orange-50 px-2.5 py-1 text-xs font-bold text-orange-700">{{ $items->sum('quantity') }} món</span></div>
            <div class="mt-4 max-h-72 space-y-3 overflow-auto pr-1">@foreach($items as $item)<div class="flex gap-3"><div class="h-14 w-14 shrink-0 overflow-hidden rounded-xl"><x-pet-image :path="$item->variant->product->thumbnail" :alt="$item->variant->product->name" type="product" class="h-full min-h-0 w-full" /></div><div class="min-w-0 flex-1"><p class="truncate text-sm font-bold">{{ $item->variant->product->name }}</p><p class="text-xs text-stone-500">{{ $item->variant->variant_name }} × {{ $item->quantity }}</p></div><p class="whitespace-nowrap text-sm font-bold">{{ number_format($item->line_total, 0, ',', '.') }}₫</p></div>@endforeach</div>
            <dl class="mt-5 space-y-3 border-t border-stone-200 pt-4 text-sm"><div class="flex justify-between"><dt class="text-stone-500">Tạm tính</dt><dd class="font-bold">{{ number_format($subtotal, 0, ',', '.') }}₫</dd></div><div class="flex justify-between"><dt class="text-stone-500">Phí vận chuyển</dt><dd class="font-bold {{ $shipping_fee === 0 ? 'text-teal-700' : 'text-slate-900' }}">{{ $shipping_fee === 0 ? 'Miễn phí' : number_format($shipping_fee, 0, ',', '.').'₫' }}</dd></div>@if($voucher)<div class="flex justify-between text-teal-700"><dt>Mã ưu đãi {{ $voucher->code }}</dt><dd class="font-bold">−{{ number_format($discount, 0, ',', '.') }}₫</dd></div>@endif<div class="flex items-end justify-between border-t border-stone-200 pt-4"><dt class="font-black">Tổng thanh toán</dt><dd class="text-2xl font-black text-orange-600">{{ number_format($total, 0, ',', '.') }}₫</dd></div></dl>
            <button type="submit" :disabled="submitting" class="mt-5 flex w-full items-center justify-center gap-2 rounded-xl bg-orange-500 py-3.5 font-black text-white shadow-lg shadow-orange-100 transition hover:bg-orange-600 disabled:cursor-wait disabled:opacity-70"><span x-text="submitting ? 'Đang xử lý...' : (payment === 'vnpay' ? 'Thanh toán qua VNPay' : 'Đặt hàng ngay')"></span><span x-show="!submitting">→</span></button>
            <a href="{{ route('cart.index') }}" class="mt-3 block text-center text-sm font-semibold text-stone-500 hover:text-orange-600">← Quay lại giỏ hàng</a><p class="mt-4 text-center text-xs leading-5 text-stone-400">Bằng việc đặt hàng, bạn đồng ý với chính sách mua hàng của PetStation.</p>
        </aside>
    </form>
</div>
@endsection
