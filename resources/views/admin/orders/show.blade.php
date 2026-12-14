@extends('layouts.admin')
@section('title', 'Hóa đơn ' . $order->order_code . ' - PetStation')
@section('header_title', 'Chi tiết hóa đơn')
@section('content')
@php
    $labels=['pending'=>'Chờ xác nhận','confirmed'=>'Đã xác nhận','shipping'=>'Đang giao','completed'=>'Hoàn thành','cancelled'=>'Đã hủy'];
    $next=['pending'=>'confirmed','confirmed'=>'shipping','shipping'=>'completed'];
    $nextLabels=['confirmed'=>'Xác nhận đơn','shipping'=>'Chuyển sang giao hàng','completed'=>'Hoàn thành đơn'];
@endphp
<style>@media print{aside,header,.no-print{display:none!important}body,.bg-gray-100{background:white!important}.flex-1{display:block!important}main{padding:0!important}.invoice{border:0!important;box-shadow:none!important}}</style>
<div class="no-print mb-5 flex flex-wrap items-center justify-between gap-3"><a href="{{ route('admin.orders.index') }}" class="text-sm font-bold text-gray-600">← Danh sách đơn hàng</a><button onclick="window.print()" class="rounded-xl bg-gray-800 px-4 py-2 text-sm font-bold text-white">🖨️ In hóa đơn</button></div>
<div class="invoice bg-white border rounded-2xl shadow-sm p-6 md:p-8">
    <div class="flex flex-col gap-4 border-b pb-6 sm:flex-row sm:items-start sm:justify-between"><div><p class="text-2xl font-black text-orange-600">🐾 PetStation</p><p class="text-xs text-gray-500 mt-1">Hóa đơn bán hàng</p></div><div class="sm:text-right"><h1 class="text-2xl font-black">{{ $order->order_code }}</h1><p class="text-sm text-gray-500 mt-1">{{ $order->created_at->format('d/m/Y H:i') }}</p><span class="inline-block mt-2 rounded-full bg-gray-100 px-3 py-1 text-xs font-bold">{{ $labels[$order->order_status] }}</span></div></div>
    <div class="grid md:grid-cols-2 gap-6 py-6 border-b text-sm"><div><h2 class="font-black mb-2">Người nhận</h2><p class="font-semibold">{{ $order->receiver_name }}</p><p>{{ $order->receiver_phone }}</p><p class="text-gray-600 mt-1">{{ $order->shipping_address }}</p>@if($order->note)<p class="text-gray-500 mt-2">Ghi chú: {{ $order->note }}</p>@endif</div><div><h2 class="font-black mb-2">Khách hàng & thanh toán</h2><p>{{ $order->user?->name }} · {{ $order->user?->email }}</p><p class="mt-1">Phương thức: <b class="uppercase">{{ $order->payment_method }}</b></p><p class="mt-1 flex flex-wrap items-center gap-2"><span>Thanh toán:</span> @if($order->refund_status === 'pending')<span class="inline-flex rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-black text-red-700">Chờ hoàn tiền</span><span class="text-xs text-gray-500">({{ ['unpaid'=>'Chưa thanh toán','paid'=>'Đã thanh toán','refunded'=>'Đã hoàn tiền'][$order->payment_status] ?? $order->payment_status }})</span>@else<b>{{ ['unpaid'=>'Chưa thanh toán','paid'=>'Đã thanh toán','refunded'=>'Đã hoàn tiền'][$order->payment_status] ?? $order->payment_status }}</b>@endif</p>@if($order->voucher)<p class="mt-1">Mã giảm giá: <b>{{ $order->voucher->code }}</b></p>@endif</div></div>
    <div class="overflow-x-auto py-5"><table class="w-full text-sm"><thead class="bg-gray-50 text-left"><tr><th class="px-4 py-3">Sản phẩm</th><th class="px-4 py-3">SKU / Biến thể</th><th class="px-4 py-3 text-center">SL</th><th class="px-4 py-3 text-right">Đơn giá</th><th class="px-4 py-3 text-right">Thành tiền</th></tr></thead><tbody class="divide-y">@foreach($order->items as $item)<tr><td class="px-4 py-3 font-semibold">{{ $item->variant?->product?->name ?? 'Sản phẩm đã xóa' }}</td><td class="px-4 py-3 text-gray-500">{{ $item->variant?->sku }} / {{ $item->variant?->variant_name }}</td><td class="px-4 py-3 text-center">{{ $item->quantity }}</td><td class="px-4 py-3 text-right">{{ number_format((float)$item->unit_price,0,',','.') }}₫</td><td class="px-4 py-3 text-right font-bold">{{ number_format((float)$item->unit_price*$item->quantity,0,',','.') }}₫</td></tr>@endforeach</tbody></table></div>
    <div class="ml-auto max-w-sm border-t pt-4 space-y-2 text-sm"><div class="flex justify-between"><span>Tạm tính</span><b>{{ number_format((float)$order->subtotal,0,',','.') }}₫</b></div><div class="flex justify-between text-emerald-600"><span>Giảm giá</span><b>-{{ number_format((float)$order->discount_amount,0,',','.') }}₫</b></div><div class="flex justify-between"><span>Phí vận chuyển</span><b>{{ (float)($order->shipping_fee ?? 0) === 0.0 ? 'Miễn phí' : number_format((float)$order->shipping_fee,0,',','.').'₫' }}</b></div><div class="flex justify-between text-xl font-black border-t pt-3"><span>Tổng cộng</span><span class="text-orange-600">{{ number_format((float)$order->total_amount,0,',','.') }}₫</span></div></div>
</div>
@if($order->order_status === 'cancelled' && $order->refund_status === 'pending')
<section class="no-print mt-5 rounded-2xl border border-red-200 bg-red-50/70 p-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <span class="inline-flex rounded-full bg-red-100 px-2.5 py-1 text-xs font-black text-red-700">Chờ hoàn tiền</span>
            <h2 class="mt-2 font-black text-red-900">Đơn hàng đã thanh toán cần hoàn tiền cho khách</h2>
            <p class="mt-1 text-sm text-red-700">Chỉ xác nhận sau khi đã chuyển khoản hoàn trả <strong>{{ number_format((float)$order->total_amount,0,',','.') }}₫</strong> cho khách hàng.</p>
        </div>
        @if(Auth::user()->role === 'admin')
            <form method="POST" action="{{ route('admin.orders.confirm-refund', $order) }}" onsubmit="return confirm('Bạn xác nhận đã thực sự chuyển hoàn tiền cho khách?')">
                @csrf
                @method('PATCH')
                <button type="submit" class="w-fit shrink-0 rounded-xl bg-red-600 px-4 py-2.5 text-sm font-black text-white shadow-sm transition hover:bg-red-700">Xác nhận đã hoàn tiền</button>
            </form>
        @else
            <span class="text-xs font-bold text-red-700">Chờ quản trị viên xác nhận hoàn tiền</span>
        @endif
    </div>
</section>
@endif
@unless(in_array($order->order_status,['completed','cancelled']))<section class="no-print mt-5 bg-white border rounded-2xl p-5"><h2 class="font-black">Thao tác vận hành</h2><div class="flex flex-wrap gap-3 mt-4">
    @if(isset($next[$order->order_status]))<form method="POST" action="{{ route('admin.orders.status',$order) }}" x-data="{ submitting: false }" x-on:submit="submitting = true">@csrf @method('PATCH')<input type="hidden" name="order_status" value="{{ $next[$order->order_status] }}"><button :disabled="submitting" class="rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-bold text-white hover:bg-orange-600 disabled:cursor-wait disabled:opacity-60"><span x-show="!submitting">{{ $nextLabels[$next[$order->order_status]] }}</span><span x-cloak x-show="submitting">Đang cập nhật...</span></button></form>@endif
    @if($order->payment_method==='vietqr' && $order->payment_status==='unpaid' && $order->payment_claimed_at)<span class="rounded-xl bg-amber-50 px-4 py-2.5 text-sm font-bold text-amber-800">Khách đã báo chuyển khoản lúc {{ $order->payment_claimed_at->format('H:i d/m/Y') }} · chờ đối soát</span>@endif
    @if($order->payment_method==='vietqr' && $order->payment_status==='unpaid')<form method="POST" action="{{ route('admin.orders.reconcile-vietqr',$order) }}" x-data="{ submitting: false }" x-on:submit="if (!confirm('Xác nhận PetStation đã nhận đủ tiền chuyển khoản?')) { $event.preventDefault(); return; } submitting = true">@csrf @method('PATCH')<button :disabled="submitting" class="rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-bold text-white disabled:cursor-wait disabled:opacity-60"><span x-show="!submitting">✓ Đã nhận tiền VietQR</span><span x-cloak x-show="submitting">Đang đối soát...</span></button></form>@endif
    <form method="POST" action="{{ route('admin.orders.status',$order) }}" x-data="{ submitting: false }" x-on:submit="if (!confirm('Bạn chắc chắn muốn hủy đơn hàng? Thao tác này không thể hoàn tác; hệ thống sẽ hoàn tồn kho, lượt dùng mã ưu đãi và xử lý hoàn tiền nếu đơn đã thanh toán.')) { $event.preventDefault(); return; } submitting = true">@csrf @method('PATCH')<input type="hidden" name="order_status" value="cancelled"><button :disabled="submitting" class="rounded-xl border border-red-300 px-4 py-2.5 text-sm font-bold text-red-600 disabled:cursor-wait disabled:opacity-60"><span x-show="!submitting">Hủy đơn hàng</span><span x-cloak x-show="submitting">Đang hủy đơn...</span></button></form>
</div></section>@endunless
@endsection
