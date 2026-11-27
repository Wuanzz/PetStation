@extends('layouts.client')

@section('title', 'Đơn hàng ' . $order->order_code . ' | PetStation')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    @if(session('success'))
        <div class="mb-5 rounded-xl bg-teal-50 border border-teal-200 px-4 py-3 text-sm text-teal-800">{{ session('success') }}</div>
    @endif

    <div class="bg-white border border-gray-200 rounded-3xl p-6 md:p-9 shadow-sm">
        <div class="text-center">
            <div class="text-6xl">{{ $order->payment_method === 'vietqr' ? '📱' : '🎉' }}</div>
            <h1 class="text-3xl font-black text-gray-900 mt-4">{{ $order->payment_method === 'vietqr' ? 'Hoàn tất chuyển khoản' : 'Đặt hàng thành công' }}</h1>
            <p class="text-gray-600 mt-2">Mã đơn hàng: <strong class="text-orange-600">{{ $order->order_code }}</strong></p>
        </div>

        @if($order->payment_method === 'vietqr')
            <div class="grid md:grid-cols-2 gap-7 mt-8 items-center bg-orange-50/70 border border-orange-100 rounded-2xl p-5 md:p-7">
                <div class="bg-white rounded-2xl p-3 border border-gray-200 mx-auto">
                    <img src="{{ $qrUrl }}" alt="Mã QR chuyển khoản đơn {{ $order->order_code }}" class="w-72 h-72 object-contain">
                </div>
                <div>
                    <h2 class="font-black text-xl">Thông tin chuyển khoản</h2>
                    <dl class="mt-4 space-y-3 text-sm">
                        <div><dt class="text-gray-500">Ngân hàng</dt><dd class="font-bold">{{ config('services.vietqr.bank_id') }}</dd></div>
                        <div><dt class="text-gray-500">Số tài khoản</dt><dd class="font-bold text-lg tracking-wide">{{ config('services.vietqr.account_no') }}</dd></div>
                        <div><dt class="text-gray-500">Chủ tài khoản</dt><dd class="font-bold">{{ config('services.vietqr.account_name') }}</dd></div>
                        <div><dt class="text-gray-500">Số tiền</dt><dd class="font-black text-2xl text-orange-600">{{ number_format((float) $order->total_amount, 0, ',', '.') }}₫</dd></div>
                        <div><dt class="text-gray-500">Nội dung</dt><dd class="font-black text-teal-700">{{ $order->order_code }}</dd></div>
                    </dl>
                    <p class="mt-4 rounded-xl bg-amber-50 border border-amber-200 p-3 text-xs text-amber-800">Vui lòng giữ nguyên nội dung chuyển khoản để PetStation đối soát chính xác.</p>
                    <form action="{{ route('checkout.vietqr.confirm', $order->order_code) }}" method="POST" class="mt-4">
                        @csrf
                        <button class="w-full rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-black py-3">Tôi đã chuyển khoản</button>
                    </form>
                </div>
            </div>
        @else
            <p class="text-center text-gray-600 mt-5">PetStation đã tiếp nhận đơn hàng và sẽ sớm liên hệ với bạn để xác nhận.</p>
        @endif

        <div class="grid md:grid-cols-2 gap-5 mt-8">
            <section class="rounded-2xl border border-gray-200 p-5">
                <h2 class="font-black">Thông tin nhận hàng</h2>
                <p class="mt-3 text-sm font-semibold">{{ $order->receiver_name }} · {{ $order->receiver_phone }}</p>
                <p class="mt-1 text-sm text-gray-600">{{ $order->shipping_address }}</p>
            </section>
            <section class="rounded-2xl border border-gray-200 p-5">
                <h2 class="font-black">Tổng thanh toán</h2>
                <p class="mt-3 text-2xl font-black text-orange-600">{{ number_format((float) $order->total_amount, 0, ',', '.') }}₫</p>
                <p class="text-xs text-gray-500 mt-1">Trạng thái: {{ $order->payment_status === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán' }}</p>
            </section>
        </div>

        <div class="mt-8 text-center"><a href="{{ route('shop.index') }}" class="inline-flex rounded-xl bg-gray-900 hover:bg-gray-800 text-white font-bold px-6 py-3">Tiếp tục mua sắm</a></div>
    </div>
</div>
@endsection
