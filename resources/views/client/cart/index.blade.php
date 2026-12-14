@extends('layouts.client')

@section('title', 'Giỏ hàng | PetStation')
@section('meta_robots', 'noindex, nofollow')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <nav class="mb-7 flex items-center gap-2 text-xs font-bold text-stone-400" aria-label="Tiến trình mua hàng">
        <span class="flex items-center gap-2 text-orange-600"><span class="grid h-7 w-7 place-items-center rounded-full bg-orange-500 text-white">1</span> Giỏ hàng</span>
        <span class="h-px w-8 bg-stone-200 sm:w-16"></span><span>Thanh toán</span><span class="h-px w-8 bg-stone-200 sm:w-16"></span><span>Hoàn tất</span>
    </nav>

    <div class="mb-7 flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
        <div><p class="text-sm font-bold text-orange-600">MUA SẮM TẠI PETSTATION</p><h1 class="mt-1 text-3xl font-black text-slate-900">Giỏ hàng của bạn</h1><p class="mt-1 text-sm text-stone-500">{{ $items->sum('quantity') }} sản phẩm đang chờ bạn.</p></div>
        <a href="{{ route('shop.index') }}" class="text-sm font-bold text-orange-600 hover:text-orange-700">← Tiếp tục mua sắm</a>
    </div>

    @if($voucherError)<div class="mb-5 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"><b>Mã ưu đãi không còn hợp lệ.</b> {{ $voucherError }} Mã đã được gỡ khỏi giỏ hàng.</div>@endif

    @if($items->isEmpty())
        <x-empty-state icon="🛒" title="Giỏ hàng đang trống" description="Hãy chọn một món quà thật hợp ý cho bé cưng." :href="route('shop.index')" action="Khám phá cửa hàng" class="rounded-3xl border border-stone-200 bg-white shadow-sm" />
    @else
        <div class="grid items-start gap-7 lg:grid-cols-[minmax(0,1fr)_380px]">
            <section class="space-y-4" aria-label="Sản phẩm trong giỏ">
                @foreach($items as $item)
                    <article class="group overflow-hidden rounded-2xl border border-stone-200/80 bg-white p-4 shadow-sm transition hover:border-orange-200 hover:shadow-md sm:p-5" x-data="{ quantity: {{ $item->quantity }}, stock: {{ max(0, $item->variant->stock_quantity) }}, unitPrice: {{ (float) $item->unit_price }}, busy: false, limitMessage: '', money(value) { return new Intl.NumberFormat('vi-VN').format(value || 0) + '₫' }, normalize(value) { const parsed = Number.parseInt(value, 10); const requested = Number.isFinite(parsed) ? parsed : 1; const normalized = Math.min(this.stock, Math.max(1, requested)); this.limitMessage = requested > this.stock ? 'Bạn đã chọn tối đa số lượng còn trong kho.' : (requested < 1 ? 'Số lượng tối thiểu là 1.' : ''); this.quantity = this.stock > 0 ? normalized : 0; return this.quantity }, submit(value) { if (this.busy || this.stock < 1) return; this.normalize(value); this.busy = true; this.$nextTick(() => this.$refs.updateForm.requestSubmit()); } }">
                        <div class="flex flex-col gap-5 sm:flex-row">
                            <a href="{{ route('shop.show', $item->variant->product->slug) }}" class="block aspect-square w-36 shrink-0 self-center overflow-hidden rounded-2xl border border-orange-100 sm:w-32 sm:self-auto"><x-pet-image :path="$item->variant->product->thumbnail" :alt="$item->variant->product->name" type="product" class="h-full min-h-0 w-full" /></a>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-3"><div><p class="text-xs font-bold uppercase tracking-wider text-teal-700">{{ $item->variant->product->category?->name ?? 'Sản phẩm PetStation' }}</p><a href="{{ route('shop.show', $item->variant->product->slug) }}" class="mt-1 block font-black text-slate-900 transition hover:text-orange-600">{{ $item->variant->product->name }}</a><p class="mt-1 text-sm text-stone-500">{{ $item->variant->variant_name }} · SKU {{ $item->variant->sku }}</p></div><form action="{{ route('cart.remove') }}" method="POST">@csrf @method('DELETE')<input type="hidden" name="product_variant_id" value="{{ $item->variant->id }}"><button type="submit" class="grid h-9 w-9 place-items-center rounded-full text-stone-400 transition hover:bg-red-50 hover:text-red-600" aria-label="Xóa {{ $item->variant->product->name }}">✕</button></form></div>
                                <div class="mt-5 flex flex-wrap items-end justify-between gap-4">
                                    <div><p class="text-xs font-semibold {{ $item->variant->stock_quantity > 0 && $item->variant->stock_quantity >= $item->quantity ? 'text-teal-700' : 'text-red-600' }}">{{ $item->variant->stock_quantity > 0 ? 'Còn '.$item->variant->stock_quantity.' sản phẩm' : 'Sản phẩm tạm hết hàng' }}</p><p class="mt-1 font-black text-orange-600">{{ number_format($item->unit_price, 0, ',', '.') }}₫</p></div>
                                    <div class="text-right"><form x-ref="updateForm" action="{{ route('cart.update') }}" method="POST" class="inline-flex items-center rounded-xl border border-stone-200 bg-stone-50 p-1">@csrf @method('PATCH')<input type="hidden" name="product_variant_id" value="{{ $item->variant->id }}"><button type="button" x-on:click="submit(quantity - 1)" :disabled="quantity <= 1 || stock < 1 || busy" class="grid h-9 w-9 place-items-center rounded-lg text-lg font-black text-slate-700 transition hover:bg-white disabled:cursor-not-allowed disabled:opacity-30" aria-label="Giảm số lượng">−</button><input name="quantity" x-model.number="quantity" x-on:input="normalize(quantity)" x-on:change="submit(quantity)" type="number" min="1" :max="stock" :disabled="stock < 1" :readonly="busy" inputmode="numeric" class="h-9 w-12 border-0 bg-transparent p-0 text-center text-sm font-black focus:ring-0 disabled:opacity-50"><button type="button" x-on:click="submit(quantity + 1)" :disabled="quantity >= stock || stock < 1 || busy" class="grid h-9 w-9 place-items-center rounded-lg text-lg font-black text-slate-700 transition hover:bg-white disabled:cursor-not-allowed disabled:opacity-30" aria-label="Tăng số lượng">+</button></form><p class="mt-2 text-sm text-stone-500">Thành tiền <b class="text-slate-900" x-text="money(unitPrice * quantity)"></b></p><p x-show="limitMessage" x-text="limitMessage" class="mt-1 max-w-56 text-xs font-semibold text-amber-700" role="status"></p><p x-show="busy" class="mt-1 text-xs font-semibold text-teal-700" role="status">Đang cập nhật giỏ hàng...</p></div>
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </section>

            <aside class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-sm lg:sticky lg:top-28">
                <div class="flex items-center justify-between"><h2 class="text-xl font-black text-slate-900">Tóm tắt đơn hàng</h2><span class="rounded-full bg-orange-50 px-2.5 py-1 text-xs font-bold text-orange-700">{{ $items->sum('quantity') }} món</span></div>
                <div class="mt-5 rounded-2xl border p-4 {{ $voucher ? 'border-teal-200 bg-teal-50' : ($errors->has('code') ? 'border-red-300 bg-red-50' : 'border-stone-200 bg-stone-50') }}">
                    <div class="mb-3 flex items-center gap-2"><span class="grid h-8 w-8 place-items-center rounded-lg {{ $voucher ? 'bg-teal-600 text-white' : 'bg-white text-orange-600' }}">%</span><div><p class="text-sm font-black">Mã ưu đãi</p><p class="text-xs {{ $voucher ? 'text-teal-700' : 'text-stone-500' }}">{{ $voucher ? 'Đã áp dụng thành công' : 'Nhập mã ưu đãi của bạn' }}</p></div></div>
                    @if($voucher)
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-teal-200 bg-white p-3"><div><p class="font-black tracking-wider text-teal-700">{{ $voucher->code }}</p><p class="text-xs text-teal-600">Tiết kiệm {{ number_format($discount, 0, ',', '.') }}₫</p></div><form action="{{ route('cart.voucher.remove') }}" method="POST">@csrf @method('DELETE')<button type="submit" class="text-xs font-bold text-red-600 hover:underline">Gỡ mã</button></form></div>
                    @else
                        <form action="{{ route('cart.voucher.apply') }}" method="POST" class="flex gap-2">@csrf<label class="sr-only" for="voucher-code">Mã giảm giá</label><input id="voucher-code" name="code" value="{{ old('code') }}" placeholder="VD: PETWELCOME" autocomplete="off" class="min-w-0 flex-1 rounded-xl text-sm font-bold uppercase {{ $errors->has('code') ? 'border-red-300 focus:border-red-500 focus:ring-red-500' : 'border-stone-300 focus:border-orange-500 focus:ring-orange-500' }}"><button type="submit" class="rounded-xl bg-slate-900 px-4 text-sm font-bold text-white transition hover:bg-slate-800">Áp dụng</button></form>
                        @error('code')<p class="mt-2 flex items-center gap-1 text-xs font-semibold text-red-600"><span>✕</span> {{ $message }}</p>@enderror
                    @endif
                </div>
                <dl class="mt-5 space-y-3 text-sm"><div class="flex justify-between"><dt class="text-stone-500">Tạm tính</dt><dd class="font-bold">{{ number_format($subtotal, 0, ',', '.') }}₫</dd></div><div class="flex justify-between"><dt class="text-stone-500">Phí giao hàng</dt><dd class="font-bold {{ $shipping_fee === 0 ? 'text-teal-700' : 'text-slate-900' }}">{{ $shipping_fee === 0 ? 'Miễn phí' : number_format($shipping_fee, 0, ',', '.').'₫' }}</dd></div>@if($remaining_for_free_shipping > 0)<p class="rounded-xl bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800">Mua thêm <b>{{ number_format($remaining_for_free_shipping, 0, ',', '.') }}₫</b> để được miễn phí vận chuyển (từ {{ number_format($free_shipping_threshold, 0, ',', '.') }}₫).</p>@else<p class="rounded-xl bg-teal-50 px-3 py-2 text-xs font-semibold text-teal-700">✓ Đơn hàng của bạn được miễn phí vận chuyển.</p>@endif<div class="flex justify-between"><dt class="text-stone-500">Giảm giá</dt><dd class="font-bold text-teal-700">−{{ number_format($discount, 0, ',', '.') }}₫</dd></div><div class="flex items-end justify-between border-t border-stone-200 pt-4"><dt class="font-black">Tổng cộng</dt><dd class="text-2xl font-black text-orange-600">{{ number_format($total, 0, ',', '.') }}₫</dd></div></dl>
                <a href="{{ route('checkout.index') }}" class="mt-5 flex w-full items-center justify-center gap-2 rounded-xl bg-orange-500 py-3.5 font-black text-white shadow-lg shadow-orange-100 transition hover:-translate-y-0.5 hover:bg-orange-600">{{ Auth::check() ? 'Tiến hành thanh toán' : 'Đăng nhập để thanh toán' }} <span>→</span></a>
                <div class="mt-4 flex items-center justify-center gap-2 text-xs text-stone-500"><span>🔒</span> Giao dịch được bảo mật an toàn</div>
            </aside>
        </div>
    @endif
</div>
@endsection
