@extends('layouts.client')
@section('title', 'Xác nhận lịch '.$appointment->booking_code.' - PetStation')
@section('meta_robots', 'noindex, nofollow')
@section('content')
@php
    $usesVietQr = $appointment->payment_method === 'vietqr';
    $canConfirmVietQr = $appointment->can_confirm_vietqr ?? (
        $usesVietQr
        && $appointment->payment_status === 'unpaid'
        && $appointment->status !== 'cancelled'
    );
    $qrQuery = http_build_query(['amount' => (float)$appointment->deposit_amount, 'addInfo' => $appointment->booking_code, 'accountName' => config('services.vietqr.account_name')]);
    $qrUrl = 'https://img.vietqr.io/image/'.rawurlencode(config('services.vietqr.bank_id')).'-'.rawurlencode(config('services.vietqr.account_no')).'-compact2.png?'.$qrQuery;
@endphp
<div class="max-w-5xl mx-auto px-4 py-10">
    <div class="grid lg:grid-cols-2 gap-7 items-start"><section class="bg-white border rounded-2xl p-6 shadow-sm"><div class="w-14 h-14 rounded-full {{ $appointment->status === 'cancelled' ? 'bg-red-100 text-red-600' : 'bg-emerald-100 text-emerald-600' }} flex items-center justify-center text-2xl">{{ $appointment->status === 'cancelled' ? '✕' : '✓' }}</div><p class="mt-4 text-sm text-gray-500">Mã lịch hẹn</p><h1 class="text-3xl font-black text-teal-700">{{ $appointment->booking_code }}</h1><dl class="mt-6 divide-y text-sm"><div class="py-3 flex justify-between gap-4"><dt>Thú cưng</dt><dd class="font-bold">{{ $appointment->pet->name }} ({{ number_format((float)$appointment->pet->weight_kg,2,',','.') }} kg)</dd></div><div class="py-3 flex justify-between gap-4"><dt>Dịch vụ</dt><dd class="font-bold text-right">{{ $appointment->spaService->name }}</dd></div><div class="py-3 flex justify-between gap-4"><dt>Thời gian</dt><dd class="font-bold">{{ $appointment->time_slot }} · {{ $appointment->appointment_date->format('d/m/Y') }}</dd></div><div class="py-3 flex justify-between"><dt>Tổng giá</dt><dd class="font-black text-orange-600">{{ number_format((float)$appointment->total_price,0,',','.') }}₫</dd></div></dl><a href="{{ route('my-appointments.index') }}" class="mt-5 inline-flex rounded-xl bg-teal-600 text-white px-5 py-2.5 font-bold">Xem lịch hẹn của tôi</a></section>
        <aside class="bg-white border rounded-2xl p-6 shadow-sm">
            @if($usesVietQr)
                @if($canConfirmVietQr)
                    <h2 class="text-xl font-black">Quét QR đặt cọc 30%</h2>
                    <p class="text-sm text-gray-600 mt-1">Nội dung chuyển khoản đã gắn đúng mã lịch hẹn.</p>
                    <img src="{{ $qrUrl }}" alt="Mã VietQR đặt cọc {{ $appointment->booking_code }}" class="mx-auto mt-4 w-72 max-w-full rounded-xl border">
                    <div class="mt-4 rounded-xl bg-orange-50 p-4 text-center"><p class="text-xs text-gray-500">Số tiền đặt cọc</p><p class="text-2xl font-black text-orange-600">{{ number_format((float)$appointment->deposit_amount,0,',','.') }}₫</p><p class="text-xs mt-1">Nội dung: <strong>{{ $appointment->booking_code }}</strong></p></div>
                    <p class="mt-3 rounded-lg bg-amber-50 p-3 text-xs font-semibold text-amber-800">{{ $appointment->payment_claimed_at ? 'Bạn đã báo chuyển khoản. PetStation đang chờ đối soát.' : 'Lịch hiện chưa được ghi nhận đã đặt cọc.' }}</p>
                    <form method="POST" action="{{ route('spa.vietqr.confirm', $appointment->booking_code) }}" class="mt-3">@csrf<button class="w-full rounded-xl bg-teal-600 py-3 font-black text-white hover:bg-teal-700">Tôi đã chuyển khoản</button></form>
                @elseif($appointment->status === 'cancelled')
                    <span class="inline-flex rounded-full bg-red-100 px-3 py-1 text-xs font-bold text-red-700">Đã hủy</span>
                    <h2 class="mt-3 text-xl font-black text-red-900">Lịch hẹn đã bị hủy</h2>
                    <p class="mt-2 text-sm text-red-700">{{ $appointment->refund_status === 'pending' || $appointment->payment_status === 'deposited' ? ($appointment->refund_note ?: 'Tiền cọc đã đối soát đang chờ nhân viên PetStation xử lý hoàn cọc.') : 'Lịch hẹn này đã hủy và không còn hiệu lực đặt cọc. Vui lòng không chuyển khoản thêm.' }}</p>
                @elseif($appointment->payment_status === 'paid')
                    <span class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800">Đã thanh toán</span>
                    <h2 class="mt-3 text-xl font-black text-emerald-900">Lịch hẹn đã hoàn tất thanh toán</h2>
                    <p class="mt-2 text-sm text-emerald-700">Cảm ơn bạn đã sử dụng dịch vụ Spa tại PetStation.</p>
                @elseif($appointment->payment_status === 'deposited')
                    <span class="inline-flex rounded-full bg-teal-100 px-3 py-1 text-xs font-bold text-teal-800">Đã đặt cọc</span>
                    <h2 class="mt-3 text-xl font-black text-teal-900">Tiền cọc đã được đối soát</h2>
                    <p class="mt-2 text-sm text-teal-700">PetStation đã xác nhận khoản đặt cọc <strong>{{ number_format((float)$appointment->deposit_amount,0,',','.') }}₫</strong> cho lịch hẹn này. Bạn không cần chuyển khoản thêm.</p>
                @else
                    <span class="inline-flex rounded-full bg-stone-100 px-3 py-1 text-xs font-bold text-stone-700">Không cần thanh toán</span>
                    <h2 class="mt-3 text-xl font-black text-slate-900">Lịch hẹn không còn chờ đặt cọc</h2>
                    <p class="mt-2 text-sm text-slate-600">Vui lòng kiểm tra trạng thái mới nhất trong mục Lịch hẹn của tôi.</p>
                @endif
            @else
                <h2 class="text-xl font-black">{{ $appointment->status === 'cancelled' ? 'Lịch hẹn đã hủy' : 'Thanh toán tại quầy' }}</h2>
                <p class="text-gray-600 mt-2">{{ $appointment->status === 'cancelled' ? 'Lịch hẹn này đã bị hủy và khung giờ đã được giải phóng.' : 'Bạn thanh toán toàn bộ chi phí sau khi bé hoàn tất dịch vụ.' }}</p>
                @unless($appointment->status === 'cancelled')<div class="mt-5 rounded-xl bg-teal-50 p-5 text-teal-800">Vui lòng có mặt trước giờ hẹn khoảng 10 phút để PetStation tiếp nhận và kiểm tra tình trạng của bé.</div>@endunless
            @endif
        </aside></div>
    @if($products->isNotEmpty())<section class="mt-10"><h2 class="text-2xl font-black">Chăm sóc tiếp nối tại nhà</h2><p class="text-gray-500 text-sm mt-1">Gợi ý phù hợp với dịch vụ vừa đặt</p><div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-5">@foreach($products as $product)@php($variant=$product->variants->first())<article class="bg-white border rounded-2xl p-4"><x-product-image :product="$product" class="aspect-square w-full rounded-xl"/><a href="{{ route('shop.show',$product->slug) }}" class="font-bold mt-3 block line-clamp-2">{{ $product->name }}</a><p class="text-orange-600 font-black mt-1">{{ number_format((float)($variant->sale_price ?? $variant->price),0,',','.') }}₫</p><form method="POST" action="{{ route('cart.add') }}" class="mt-3">@csrf<input type="hidden" name="product_variant_id" value="{{ $variant->id }}"><input type="hidden" name="quantity" value="1"><button class="w-full rounded-lg bg-orange-500 text-white py-2 text-sm font-bold">Thêm nhanh vào giỏ</button></form></article>@endforeach</div></section>@endif
</div>
@endsection
