@extends('layouts.client')

@section('title', 'Đơn hàng của tôi | PetStation')
@section('meta_robots', 'noindex, nofollow')

@section('content')
@php
    $statuses = [
        'pending' => ['Chờ xác nhận', 'bg-amber-100 text-amber-800', 'bg-amber-500'],
        'confirmed' => ['Đã xác nhận', 'bg-blue-100 text-blue-800', 'bg-blue-500'],
        'shipping' => ['Đang giao', 'bg-violet-100 text-violet-800', 'bg-violet-500'],
        'completed' => ['Hoàn thành', 'bg-teal-100 text-teal-800', 'bg-teal-600'],
        'cancelled' => ['Đã hủy', 'bg-stone-100 text-stone-600', 'bg-stone-500'],
    ];
    $totalOrders = $statusCounts->sum();
@endphp
<div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="mb-7 flex flex-col justify-between gap-4 sm:flex-row sm:items-end"><div><p class="text-sm font-bold text-orange-600">TÀI KHOẢN CỦA BẠN</p><h1 class="mt-1 text-3xl font-black text-slate-900">Đơn hàng của tôi</h1><p class="mt-1 text-sm text-stone-500">Theo dõi trạng thái và xem lại mọi hóa đơn tại một nơi.</p></div><a href="{{ route('shop.index') }}" class="text-sm font-bold text-orange-600 hover:text-orange-700">Tiếp tục mua sắm →</a></div>

    <nav class="mb-6 overflow-x-auto rounded-2xl border border-stone-200 bg-white p-2 shadow-sm" aria-label="Lọc trạng thái đơn hàng"><div class="flex min-w-max gap-1"><a href="{{ route('my-orders.index') }}" class="flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold transition {{ !request('status') ? 'bg-slate-900 text-white' : 'text-stone-600 hover:bg-stone-100' }}">Tất cả <span class="grid min-w-6 place-items-center rounded-full px-1.5 py-0.5 text-[10px] {{ !request('status') ? 'bg-white/20 text-white' : 'bg-stone-100 text-stone-600' }}">{{ $totalOrders }}</span></a>@foreach($statuses as $value => [$label, $badgeClass, $dotClass])<a href="{{ route('my-orders.index', ['status' => $value]) }}" class="flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold transition {{ request('status') === $value ? 'bg-orange-500 text-white' : 'text-stone-600 hover:bg-orange-50 hover:text-orange-700' }}"><span class="h-2 w-2 rounded-full {{ request('status') === $value ? 'bg-white' : $dotClass }}"></span>{{ $label }}<span class="grid min-w-6 place-items-center rounded-full px-1.5 py-0.5 text-[10px] {{ request('status') === $value ? 'bg-white/20 text-white' : 'bg-stone-100 text-stone-600' }}">{{ $statusCounts->get($value, 0) }}</span></a>@endforeach</div></nav>

    <div class="space-y-5">
        @forelse($orders as $order)
            @php([$statusLabel, $statusClass] = $statuses[$order->order_status] ?? ['Không xác định', 'bg-stone-100 text-stone-600'])
            <article class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm transition-all hover:-translate-y-0.5 hover:border-orange-200 hover:shadow-md">
                <header class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 bg-stone-50/70 px-5 py-4"><div class="flex flex-wrap items-center gap-x-3 gap-y-1"><a href="{{ route('my-orders.show', $order->order_code) }}" class="font-black text-slate-900 hover:text-orange-600">#{{ $order->order_code }}</a><span class="text-xs text-stone-400">{{ $order->created_at->format('H:i · d/m/Y') }}</span></div><div class="flex flex-wrap items-center gap-2">@if($order->refund_status === 'pending')<span class="rounded-full bg-red-100 px-3 py-1 text-xs font-bold text-red-700">Chờ hoàn tiền</span>@elseif($order->payment_status === 'refunded')<span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-bold text-blue-700">Đã hoàn tiền</span>@endif<span class="rounded-full px-3 py-1 text-xs font-bold {{ $statusClass }}">{{ $statusLabel }}</span></div></header>
                <div class="grid gap-5 p-5 md:grid-cols-[1fr_auto] md:items-center"><div class="space-y-3">@foreach($order->items->take(2) as $item)<div class="flex items-center gap-3"><div class="h-14 w-14 shrink-0 overflow-hidden rounded-xl border border-stone-100">@if($item->variant?->product)<x-pet-image :path="$item->variant->product->thumbnail" :alt="$item->variant->product->name" type="product" class="h-full min-h-0 w-full" />@else<div class="grid h-full place-items-center bg-stone-100">📦</div>@endif</div><div class="min-w-0"><p class="truncate text-sm font-bold text-slate-800">{{ $item->variant?->product?->name ?? 'Sản phẩm không còn kinh doanh' }}</p><p class="text-xs text-stone-500">{{ $item->variant?->variant_name }} × {{ $item->quantity }}</p></div></div>@endforeach @if($order->items->count() > 2)<p class="pl-[68px] text-xs font-semibold text-stone-400">+ {{ $order->items->count() - 2 }} sản phẩm khác</p>@endif</div><div class="border-t border-stone-100 pt-4 md:min-w-48 md:border-l md:border-t-0 md:pl-6 md:pt-0 md:text-right"><p class="text-xs text-stone-500">Tổng thanh toán</p><p class="mt-1 text-xl font-black text-orange-600">{{ number_format((float) $order->total_amount, 0, ',', '.') }}₫</p><a href="{{ route('my-orders.show', $order->order_code) }}" class="mt-3 inline-flex rounded-xl border border-stone-300 px-4 py-2 text-xs font-bold text-slate-700 hover:border-orange-300 hover:bg-orange-50 hover:text-orange-700">Xem hóa đơn →</a></div></div>
            </article>
        @empty
            <x-empty-state icon="📦" title="Chưa có đơn hàng phù hợp" description="Các đơn hàng của bạn sẽ xuất hiện tại đây sau khi mua sắm." :href="request('status') ? route('my-orders.index') : route('shop.index')" :action="request('status') ? 'Xem tất cả đơn hàng' : 'Khám phá cửa hàng'" class="rounded-3xl border-2 border-dashed border-stone-200 bg-white" />
        @endforelse
    </div>
    @if($orders->hasPages())<div class="mt-7">{{ $orders->links() }}</div>@endif
</div>
@endsection
