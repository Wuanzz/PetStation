@extends('layouts.client')

@section('title', 'Kết quả thanh toán VNPay | PetStation')
@section('meta_robots', 'noindex, nofollow')

@section('content')
<div class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8">
    <nav class="mx-auto mb-10 max-w-2xl" aria-label="Tiến trình thanh toán"><div class="grid grid-cols-[auto_1fr_auto_1fr_auto] items-center">@foreach(['Giỏ hàng','Thanh toán','Hoàn tất'] as $step)<div class="text-center {{ $successful ? 'text-teal-700' : ($loop->last ? 'text-red-700' : 'text-orange-600') }}"><span class="mx-auto grid h-9 w-9 place-items-center rounded-full {{ $successful ? 'bg-teal-600' : ($loop->last ? 'bg-red-600' : 'bg-orange-500') }} font-black text-white">{{ $loop->last && !$successful ? '!' : '✓' }}</span><span class="mt-2 block text-xs font-bold">{{ $step }}</span></div>@unless($loop->last)<span class="h-1 {{ $successful ? 'bg-teal-600' : 'bg-orange-500' }}"></span>@endunless @endforeach</div></nav>
    <div class="rounded-3xl border border-stone-200 bg-white p-8 text-center shadow-sm md:p-10"><div class="mx-auto grid h-20 w-20 place-items-center rounded-full text-5xl {{ $successful ? 'bg-teal-50' : 'bg-red-50' }}">{{ $successful ? '✅' : '⚠️' }}</div><p class="mt-5 text-xs font-bold uppercase tracking-[.18em] {{ $successful ? 'text-teal-700' : 'text-red-700' }}">Kết quả từ VNPay Sandbox</p><h1 class="mt-2 text-3xl font-black {{ $successful ? 'text-teal-700' : 'text-red-700' }}">{{ $successful ? 'Thanh toán thành công' : 'Thanh toán chưa thành công' }}</h1>
        @if($successful)<p class="mt-3 text-stone-600">Đơn hàng <strong>{{ $order->order_code }}</strong> đã được thanh toán và chuyển sang trạng thái xác nhận.</p>@elseif(!$validSignature)<p class="mt-3 text-stone-600">Chữ ký phản hồi từ VNPay không hợp lệ. PetStation chưa ghi nhận thanh toán.</p>@elseif(!$order)<p class="mt-3 text-stone-600">Không tìm thấy đơn hàng VNPay thuộc tài khoản của bạn.</p>@else<p class="mt-3 text-stone-600">Giao dịch đã bị hủy hoặc VNPay từ chối. Đơn hàng vẫn ở trạng thái chưa thanh toán.</p>@endif
        <div class="mt-7 flex flex-wrap justify-center gap-3">@if($order)<a href="{{ route('checkout.complete', $order->order_code) }}" class="rounded-xl bg-orange-500 px-5 py-3 font-bold text-white hover:bg-orange-600">Xem đơn hàng</a>@endif<a href="{{ route('shop.index') }}" class="rounded-xl bg-slate-900 px-5 py-3 font-bold text-white hover:bg-slate-800">Về cửa hàng</a></div>
    </div>
</div>
@endsection
