@extends('layouts.client')

@section('title', 'Kết quả thanh toán VNPay | PetStation')

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
    <div class="bg-white border border-gray-200 rounded-3xl p-8 md:p-10 shadow-sm text-center">
        <div class="text-6xl">{{ $successful ? '✅' : '⚠️' }}</div>
        <h1 class="text-3xl font-black mt-5 {{ $successful ? 'text-teal-700' : 'text-red-700' }}">
            {{ $successful ? 'Thanh toán thành công' : 'Thanh toán chưa thành công' }}
        </h1>

        @if($successful)
            <p class="text-gray-600 mt-3">Đơn hàng <strong>{{ $order->order_code }}</strong> đã được thanh toán và chuyển sang trạng thái xác nhận.</p>
        @elseif(!$validSignature)
            <p class="text-gray-600 mt-3">Chữ ký phản hồi từ VNPay không hợp lệ. PetStation chưa ghi nhận thanh toán.</p>
        @elseif(!$order)
            <p class="text-gray-600 mt-3">Không tìm thấy đơn hàng VNPay thuộc tài khoản của bạn.</p>
        @else
            <p class="text-gray-600 mt-3">Giao dịch đã bị hủy hoặc VNPay từ chối. Đơn hàng vẫn ở trạng thái chưa thanh toán.</p>
        @endif

        <div class="mt-7 flex flex-wrap justify-center gap-3">
            @if($order)
                <a href="{{ route('checkout.complete', $order->order_code) }}" class="rounded-xl bg-orange-500 hover:bg-orange-600 text-white font-bold px-5 py-3">Xem đơn hàng</a>
            @endif
            <a href="{{ route('shop.index') }}" class="rounded-xl bg-gray-900 hover:bg-gray-800 text-white font-bold px-5 py-3">Về cửa hàng</a>
        </div>
    </div>
</div>
@endsection
