@extends('layouts.client')

@section('title', 'Đơn hàng của tôi | PetStation')

@section('content')
@php
    $statusLabels = ['pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'shipping' => 'Đang giao', 'completed' => 'Hoàn thành', 'cancelled' => 'Đã hủy'];
    $statusClasses = ['pending' => 'bg-amber-100 text-amber-800', 'confirmed' => 'bg-blue-100 text-blue-800', 'shipping' => 'bg-violet-100 text-violet-800', 'completed' => 'bg-emerald-100 text-emerald-800', 'cancelled' => 'bg-gray-100 text-gray-600'];
@endphp
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
        <div><p class="text-sm font-bold text-orange-600">TÀI KHOẢN CỦA BẠN</p><h1 class="text-3xl font-black mt-1">Lịch sử đơn hàng</h1><p class="text-gray-500 mt-1">Theo dõi hành trình từng đơn hàng tại PetStation.</p></div>
        <a href="{{ route('shop.index') }}" class="text-sm font-bold text-orange-600 hover:underline">Tiếp tục mua sắm →</a>
    </div>

    <form method="GET" class="bg-white border border-gray-200 rounded-2xl p-4 mb-5 flex flex-wrap gap-2">
        <a href="{{ route('my-orders.index') }}" class="px-4 py-2 rounded-xl text-sm font-semibold {{ !request('status') ? 'bg-gray-900 text-white' : 'bg-gray-100 hover:bg-gray-200' }}">Tất cả</a>
        @foreach($statusLabels as $value => $label)
            <button name="status" value="{{ $value }}" class="px-4 py-2 rounded-xl text-sm font-semibold {{ request('status') === $value ? 'bg-orange-500 text-white' : 'bg-gray-100 hover:bg-gray-200' }}">{{ $label }}</button>
        @endforeach
    </form>

    <div class="space-y-4">
        @forelse($orders as $order)
            <article class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden hover:border-orange-200 transition">
                <div class="px-5 py-4 bg-gray-50/70 border-b flex flex-wrap items-center justify-between gap-3">
                    <div><a href="{{ route('my-orders.show', $order->order_code) }}" class="font-black text-orange-600 hover:underline">{{ $order->order_code }}</a><span class="text-xs text-gray-500 ml-2">{{ $order->created_at->format('d/m/Y H:i') }}</span></div>
                    <span class="rounded-full px-3 py-1 text-xs font-bold {{ $statusClasses[$order->order_status] }}">{{ $statusLabels[$order->order_status] }}</span>
                </div>
                <div class="p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="flex-1 space-y-2">
                        @foreach($order->items->take(2) as $item)
                            <p class="text-sm"><span class="font-semibold">{{ $item->variant?->product?->name ?? 'Sản phẩm không còn kinh doanh' }}</span> <span class="text-gray-500">· {{ $item->variant?->variant_name }} × {{ $item->quantity }}</span></p>
                        @endforeach
                        @if($order->items->count() > 2)<p class="text-xs text-gray-500">và {{ $order->items->count() - 2 }} sản phẩm khác</p>@endif
                    </div>
                    <div class="md:text-right"><p class="text-xs text-gray-500">Tổng thanh toán</p><p class="text-xl font-black text-orange-600">{{ number_format((float) $order->total_amount, 0, ',', '.') }}₫</p><a href="{{ route('my-orders.show', $order->order_code) }}" class="inline-block mt-2 text-sm font-bold text-teal-700 hover:underline">Xem chi tiết</a></div>
                </div>
            </article>
        @empty
            <div class="bg-white border border-dashed border-gray-300 rounded-3xl py-16 text-center"><div class="text-5xl">📦</div><h2 class="font-black text-xl mt-3">Chưa có đơn hàng phù hợp</h2><p class="text-gray-500 text-sm mt-1">Các đơn hàng của bạn sẽ xuất hiện tại đây.</p></div>
        @endforelse
    </div>
    @if($orders->hasPages())<div class="mt-6">{{ $orders->links() }}</div>@endif
</div>
@endsection
