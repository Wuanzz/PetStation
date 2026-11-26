@extends('layouts.client')

@section('title', 'Giỏ hàng | PetStation')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex items-center justify-between gap-4 mb-7">
        <div>
            <p class="text-sm font-semibold text-orange-600">Mua sắm tại PetStation</p>
            <h1 class="text-3xl font-black text-gray-900 mt-1">Giỏ hàng của bạn</h1>
        </div>
        <a href="{{ route('shop.index') }}" class="text-sm font-semibold text-orange-600 hover:underline">← Tiếp tục mua sắm</a>
    </div>

    @if(session('success'))
        <div class="mb-5 rounded-xl bg-teal-50 border border-teal-200 px-4 py-3 text-sm text-teal-800">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-5 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc pl-5 space-y-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @if($voucherError)
        <div class="mb-5 rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-800">{{ $voucherError }} Mã đã được gỡ khỏi giỏ hàng.</div>
    @endif

    @if($items->isEmpty())
        <div class="bg-white border border-gray-200 rounded-3xl p-12 text-center shadow-sm">
            <div class="text-6xl">🛒</div>
            <h2 class="text-xl font-black mt-5">Giỏ hàng đang trống</h2>
            <p class="text-gray-500 mt-2">Hãy chọn món quà phù hợp cho bé cưng của bạn.</p>
            <a href="{{ route('shop.index') }}" class="inline-flex mt-6 rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold px-6 py-3">Khám phá cửa hàng</a>
        </div>
    @else
        <div class="grid lg:grid-cols-[minmax(0,1fr)_360px] gap-7 items-start">
            <section class="space-y-4">
                @foreach($items as $item)
                    <article class="bg-white border border-gray-200 rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row gap-4 shadow-sm">
                        <a href="{{ route('shop.show', $item->variant->product->slug) }}" class="w-full sm:w-28 h-28 shrink-0 rounded-xl overflow-hidden border border-orange-100">
                            <x-product-image :product="$item->variant->product" class="w-full h-full object-cover" />
                        </a>
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('shop.show', $item->variant->product->slug) }}" class="font-black text-gray-900 hover:text-orange-600">{{ $item->variant->product->name }}</a>
                            <p class="text-sm text-gray-500 mt-1">{{ $item->variant->variant_name }} · SKU: {{ $item->variant->sku }}</p>
                            <p class="text-sm font-bold text-orange-600 mt-2">{{ number_format($item->unit_price, 0, ',', '.') }}₫</p>
                            <p class="text-xs mt-1 {{ $item->variant->stock_quantity >= $item->quantity ? 'text-teal-600' : 'text-red-600' }}">Kho hiện có: {{ $item->variant->stock_quantity }}</p>
                        </div>
                        <div class="sm:w-44 flex sm:flex-col items-end justify-between gap-3">
                            <form action="{{ route('cart.update') }}" method="POST" class="flex items-center gap-2">
                                @csrf @method('PATCH')
                                <input type="hidden" name="product_variant_id" value="{{ $item->variant->id }}">
                                <input type="number" name="quantity" min="1" max="{{ max(1, $item->variant->stock_quantity) }}" value="{{ $item->quantity }}"
                                       class="w-20 rounded-lg border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                                <button class="text-xs font-bold text-orange-600 hover:underline">Cập nhật</button>
                            </form>
                            <p class="font-black text-gray-900">{{ number_format($item->line_total, 0, ',', '.') }}₫</p>
                            <form action="{{ route('cart.remove') }}" method="POST">
                                @csrf @method('DELETE')
                                <input type="hidden" name="product_variant_id" value="{{ $item->variant->id }}">
                                <button class="text-xs text-red-500 hover:underline">Xóa sản phẩm</button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </section>

            <aside class="bg-white border border-gray-200 rounded-2xl p-5 shadow-sm lg:sticky lg:top-24">
                <h2 class="font-black text-xl">Tóm tắt đơn hàng</h2>
                <div class="mt-5">
                    @if($voucher)
                        <div class="rounded-xl bg-teal-50 border border-teal-200 p-3 flex items-center justify-between gap-3">
                            <div><p class="text-xs text-teal-700">Mã đang áp dụng</p><p class="font-black text-teal-800">{{ $voucher->code }}</p></div>
                            <form action="{{ route('cart.voucher.remove') }}" method="POST">
                                @csrf @method('DELETE')
                                <button class="text-xs text-red-500 hover:underline">Gỡ mã</button>
                            </form>
                        </div>
                    @else
                        <form action="{{ route('cart.voucher.apply') }}" method="POST" class="flex gap-2">
                            @csrf
                            <input name="code" value="{{ old('code') }}" placeholder="Nhập mã giảm giá" class="min-w-0 flex-1 rounded-xl border-gray-300 text-sm uppercase focus:border-orange-500 focus:ring-orange-500">
                            <button class="rounded-xl bg-gray-800 text-white text-sm font-bold px-4 hover:bg-gray-700">Áp dụng</button>
                        </form>
                    @endif
                </div>
                <dl class="mt-5 space-y-3 text-sm">
                    <div class="flex justify-between"><dt class="text-gray-600">Tạm tính</dt><dd class="font-semibold">{{ number_format($subtotal, 0, ',', '.') }}₫</dd></div>
                    <div class="flex justify-between"><dt class="text-gray-600">Giảm giá</dt><dd class="font-semibold text-teal-600">-{{ number_format($discount, 0, ',', '.') }}₫</dd></div>
                    <div class="border-t border-gray-200 pt-3 flex justify-between items-end"><dt class="font-black">Tổng cộng</dt><dd class="text-2xl font-black text-orange-600">{{ number_format($total, 0, ',', '.') }}₫</dd></div>
                </dl>
                @auth
                    <a href="{{ route('checkout.index') }}" class="mt-5 flex justify-center rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-black py-3.5">Tiến hành thanh toán</a>
                @else
                    <a href="{{ route('checkout.index') }}" class="mt-5 flex justify-center rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-black py-3.5">Đăng nhập để thanh toán</a>
                    <p class="text-xs text-gray-500 text-center mt-2">Giỏ hàng vẫn được giữ trong phiên đăng nhập.</p>
                @endauth
            </aside>
        </div>
    @endif
</div>
@endsection
