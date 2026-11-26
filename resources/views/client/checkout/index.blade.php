@extends('layouts.client')

@section('title', 'Thanh toán | PetStation')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="mb-7">
        <p class="text-sm font-semibold text-orange-600">Bước cuối cùng</p>
        <h1 class="text-3xl font-black text-gray-900 mt-1">Thông tin thanh toán</h1>
    </div>

    @if($errors->any())
        <div class="mb-5 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc pl-5 space-y-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form action="{{ route('checkout.store') }}" method="POST" class="grid lg:grid-cols-[minmax(0,1fr)_380px] gap-7 items-start">
        @csrf
        <div class="space-y-6">
            <section class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm">
                <h2 class="font-black text-xl">Thông tin nhận hàng</h2>
                <div class="grid sm:grid-cols-2 gap-4 mt-5">
                    <label class="block"><span class="text-sm font-semibold">Người nhận</span><input name="receiver_name" value="{{ old('receiver_name', Auth::user()->name) }}" required class="mt-1 w-full rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500"></label>
                    <label class="block"><span class="text-sm font-semibold">Số điện thoại</span><input name="receiver_phone" value="{{ old('receiver_phone', Auth::user()->phone) }}" required class="mt-1 w-full rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500"></label>
                    <label class="block sm:col-span-2"><span class="text-sm font-semibold">Địa chỉ giao hàng</span><textarea name="shipping_address" rows="3" required class="mt-1 w-full rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500">{{ old('shipping_address', Auth::user()->address) }}</textarea></label>
                    <label class="block sm:col-span-2"><span class="text-sm font-semibold">Ghi chú (không bắt buộc)</span><textarea name="note" rows="2" class="mt-1 w-full rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500">{{ old('note') }}</textarea></label>
                </div>
            </section>

            <section class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm" x-data="{ payment: '{{ old('payment_method', 'cod') }}' }">
                <h2 class="font-black text-xl">Phương thức thanh toán</h2>
                <div class="mt-5 space-y-3">
                    @foreach([
                        'cod' => ['📦', 'Thanh toán khi nhận hàng', 'Thanh toán tiền mặt cho đơn vị giao hàng.'],
                        'vietqr' => ['📱', 'Chuyển khoản VietQR', 'Quét mã QR theo đúng số tiền và nội dung đơn hàng.'],
                        'vnpay' => ['💳', 'Cổng thanh toán VNPay', 'Thanh toán trực tuyến an toàn qua VNPay Sandbox.'],
                    ] as $method => [$icon, $label, $description])
                        <label class="flex gap-3 rounded-xl border p-4 cursor-pointer transition" :class="payment === '{{ $method }}' ? 'border-orange-500 bg-orange-50 ring-1 ring-orange-500' : 'border-gray-200'">
                            <input type="radio" name="payment_method" value="{{ $method }}" x-model="payment" class="mt-1 text-orange-500 focus:ring-orange-500">
                            <span class="text-xl">{{ $icon }}</span>
                            <span><span class="block font-bold">{{ $label }}</span><span class="block text-sm text-gray-500 mt-0.5">{{ $description }}</span></span>
                        </label>
                    @endforeach
                </div>
            </section>
        </div>

        <aside class="bg-white border border-gray-200 rounded-2xl p-5 shadow-sm lg:sticky lg:top-24">
            <h2 class="font-black text-xl">Đơn hàng ({{ $items->sum('quantity') }} sản phẩm)</h2>
            <div class="mt-4 space-y-3 max-h-64 overflow-auto pr-1">
                @foreach($items as $item)
                    <div class="flex justify-between gap-3 text-sm">
                        <div class="min-w-0"><p class="font-semibold truncate">{{ $item->variant->product->name }}</p><p class="text-xs text-gray-500">{{ $item->variant->variant_name }} × {{ $item->quantity }}</p></div>
                        <p class="font-semibold whitespace-nowrap">{{ number_format($item->line_total, 0, ',', '.') }}₫</p>
                    </div>
                @endforeach
            </div>
            <dl class="mt-5 border-t border-gray-200 pt-4 space-y-3 text-sm">
                <div class="flex justify-between"><dt class="text-gray-600">Tạm tính</dt><dd>{{ number_format($subtotal, 0, ',', '.') }}₫</dd></div>
                @if($voucher)<div class="flex justify-between"><dt class="text-gray-600">Mã {{ $voucher->code }}</dt><dd class="text-teal-600">-{{ number_format($discount, 0, ',', '.') }}₫</dd></div>@endif
                <div class="border-t border-gray-200 pt-3 flex justify-between items-end"><dt class="font-black">Tổng thanh toán</dt><dd class="text-2xl font-black text-orange-600">{{ number_format($total, 0, ',', '.') }}₫</dd></div>
            </dl>
            <button type="submit" class="mt-5 w-full rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-black py-3.5">Đặt hàng</button>
            <a href="{{ route('cart.index') }}" class="mt-3 block text-center text-sm text-gray-500 hover:text-orange-600">Quay lại giỏ hàng</a>
        </aside>
    </form>
</div>
@endsection
