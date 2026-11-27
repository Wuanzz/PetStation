@extends('layouts.client')

@section('title', 'Đơn hàng ' . $order->order_code . ' | PetStation')

@section('content')
@php
    $steps = ['pending' => 'Đặt hàng', 'confirmed' => 'Xác nhận', 'shipping' => 'Đang giao', 'completed' => 'Hoàn thành'];
    $statusOrder = ['pending' => 0, 'confirmed' => 1, 'shipping' => 2, 'completed' => 3];
    $currentStep = $statusOrder[$order->order_status] ?? -1;
    $paymentLabels = ['cod' => 'Thanh toán khi nhận hàng', 'vietqr' => 'Chuyển khoản VietQR', 'vnpay' => 'Thanh toán VNPay'];
    $uniqueItems = $order->items->filter(fn($item) => $item->variant?->product)->unique(fn($item) => $item->variant->product_id);
@endphp
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <a href="{{ route('my-orders.index') }}" class="text-sm font-bold text-gray-600 hover:text-orange-600">← Trở lại lịch sử đơn hàng</a>
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-3 mt-4 mb-6"><div><h1 class="text-3xl font-black">{{ $order->order_code }}</h1><p class="text-sm text-gray-500 mt-1">Đặt lúc {{ $order->created_at->format('H:i, d/m/Y') }}</p></div>@if($order->order_status === 'cancelled')<span class="self-start rounded-full bg-red-100 text-red-700 px-4 py-2 text-sm font-bold">Đơn hàng đã hủy</span>@endif</div>

    @if(session('success'))<div class="mb-5 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="mb-5 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="mb-5 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800"><ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <section class="bg-white border border-gray-200 rounded-2xl p-6 mb-5 overflow-x-auto">
        <div class="min-w-[560px] grid grid-cols-4">
            @foreach($steps as $status => $label)
                @php $index = $statusOrder[$status]; $done = $currentStep >= $index; @endphp
                <div class="relative text-center {{ !$loop->last ? 'after:absolute after:top-4 after:left-1/2 after:w-full after:h-1' : '' }} {{ $currentStep > $index ? 'after:bg-orange-500' : 'after:bg-gray-200' }}">
                    <span class="relative z-10 mx-auto w-9 h-9 rounded-full flex items-center justify-center font-black {{ $done ? 'bg-orange-500 text-white' : 'bg-gray-200 text-gray-500' }}">{{ $done ? '✓' : $index + 1 }}</span><p class="relative z-10 mt-2 text-sm font-bold">{{ $label }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <div class="grid lg:grid-cols-[1fr_360px] gap-5">
        <div class="space-y-5">
            <section class="bg-white border border-gray-200 rounded-2xl overflow-hidden"><h2 class="font-black text-lg p-5 border-b">Sản phẩm trong đơn</h2><div class="divide-y">
                @foreach($order->items as $item)<div class="p-5 flex gap-4"><div class="w-20 h-20 rounded-xl overflow-hidden border shrink-0">@if($item->variant?->product)<x-product-image :product="$item->variant->product" class="w-full h-full object-cover"/>@else<div class="h-full grid place-items-center bg-gray-100">📦</div>@endif</div><div class="flex-1"><p class="font-bold">{{ $item->variant?->product?->name ?? 'Sản phẩm không còn kinh doanh' }}</p><p class="text-sm text-gray-500 mt-1">{{ $item->variant?->variant_name }} · SKU {{ $item->variant?->sku }}</p><p class="text-sm mt-2">{{ number_format((float) $item->unit_price, 0, ',', '.') }}₫ × {{ $item->quantity }}</p></div><p class="font-black">{{ number_format((float) $item->unit_price * $item->quantity, 0, ',', '.') }}₫</p></div>@endforeach
            </div></section>

            @if($order->order_status === 'completed')
                <section class="bg-white border border-gray-200 rounded-2xl p-5"><h2 class="font-black text-lg">Đánh giá sản phẩm đã mua</h2><p class="text-sm text-gray-500 mt-1">Mỗi sản phẩm chỉ được đánh giá một lần.</p><div class="mt-4 space-y-4">
                    @foreach($uniqueItems as $item)
                        @php $product = $item->variant->product; $reviewed = $reviewedProductIds->contains($product->id); @endphp
                        <div class="rounded-xl border p-4"><div class="flex items-center justify-between gap-3"><p class="font-bold">{{ $product->name }}</p>@if($reviewed)<span class="text-xs font-bold text-emerald-600">✓ Đã đánh giá</span>@endif</div>
                            @unless($reviewed)<form method="POST" action="{{ route('my-orders.reviews.store', $order->order_code) }}" class="mt-3 grid sm:grid-cols-[150px_1fr_auto] gap-3">@csrf<input type="hidden" name="product_id" value="{{ $product->id }}"><select name="rating" required class="rounded-xl border-gray-300 text-sm"><option value="">Chọn số sao</option>@for($star=5;$star>=1;$star--)<option value="{{ $star }}">{{ str_repeat('★', $star) }} ({{ $star }})</option>@endfor</select><input name="comment" maxlength="2000" placeholder="Chia sẻ trải nghiệm của bạn..." class="rounded-xl border-gray-300 text-sm"><button class="rounded-xl bg-orange-500 text-white font-bold px-4 py-2 text-sm">Gửi đánh giá</button></form>@endunless
                        </div>
                    @endforeach
                </div></section>
            @endif
        </div>

        <aside class="space-y-5">
            <section class="bg-white border border-gray-200 rounded-2xl p-5"><h2 class="font-black">Giao hàng</h2><p class="font-semibold text-sm mt-3">{{ $order->receiver_name }}</p><p class="text-sm text-gray-600 mt-1">{{ $order->receiver_phone }}</p><p class="text-sm text-gray-600 mt-1">{{ $order->shipping_address }}</p>@if($order->note)<p class="mt-3 pt-3 border-t text-xs text-gray-500">Ghi chú: {{ $order->note }}</p>@endif</section>
            <section class="bg-white border border-gray-200 rounded-2xl p-5"><h2 class="font-black">Thanh toán</h2><p class="text-sm mt-3">{{ $paymentLabels[$order->payment_method] }}</p><p class="text-xs font-bold mt-1 {{ $order->payment_status === 'paid' ? 'text-emerald-600' : ($order->payment_status === 'refunded' ? 'text-blue-600' : 'text-amber-600') }}">{{ ['unpaid'=>'Chưa thanh toán','paid'=>'Đã thanh toán','refunded'=>'Đã hoàn tiền'][$order->payment_status] }}</p><dl class="mt-4 space-y-2 text-sm"><div class="flex justify-between"><dt>Tạm tính</dt><dd>{{ number_format((float)$order->subtotal,0,',','.') }}₫</dd></div><div class="flex justify-between text-emerald-600"><dt>Giảm giá</dt><dd>-{{ number_format((float)$order->discount_amount,0,',','.') }}₫</dd></div><div class="flex justify-between border-t pt-3 font-black text-lg"><dt>Tổng cộng</dt><dd class="text-orange-600">{{ number_format((float)$order->total_amount,0,',','.') }}₫</dd></div></dl></section>
            @if($qrUrl)<section class="bg-orange-50 border border-orange-200 rounded-2xl p-5 text-center"><h2 class="font-black">Thanh toán VietQR</h2><img src="{{ $qrUrl }}" alt="Mã QR thanh toán {{ $order->order_code }}" class="w-64 h-64 object-contain mx-auto mt-3 bg-white rounded-xl"><p class="text-xs text-amber-800 mt-2">Nội dung: <b>{{ $order->order_code }}</b></p></section>@endif
            @if($order->order_status === 'pending')<form method="POST" action="{{ route('my-orders.cancel', $order->order_code) }}" onsubmit="return confirm('Bạn chắc chắn muốn hủy đơn? Tồn kho và mã giảm giá sẽ được hoàn lại.')">@csrf @method('PATCH')<button class="w-full rounded-xl border border-red-300 text-red-600 hover:bg-red-50 font-bold py-3">Tự hủy đơn hàng</button></form>@endif
        </aside>
    </div>
</div>
@endsection
