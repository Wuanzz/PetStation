@extends('layouts.admin')

@section('title', Auth::user()->role === 'admin' ? 'Bảng thống kê - PetStation' : 'Bàn làm việc hôm nay - PetStation')
@section('header_title', Auth::user()->role === 'admin' ? 'Bảng thống kê' : 'Bàn làm việc hôm nay')

@section('content')
@php
    $currentUser = Auth::user();
@endphp
@if($currentUser->isAdmin())
<section class="space-y-6">
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
        <form method="GET" action="{{ route('admin.dashboard') }}" class="flex flex-col xl:flex-row xl:items-end gap-4" x-data="{ period: @js($period) }">
            <div class="flex-1"><p class="text-sm font-bold">Khoảng thời gian thống kê</p><div class="mt-2 flex flex-wrap gap-2">
                @foreach(['7days' => '7 ngày qua', 'month' => 'Tháng này', 'custom' => 'Từ ngày – Đến ngày'] as $value => $label)
                <label class="cursor-pointer"><input type="radio" name="period" value="{{ $value }}" x-model="period" class="peer sr-only"><span class="inline-flex rounded-xl border px-4 py-2 text-sm font-semibold peer-checked:border-orange-500 peer-checked:bg-orange-50 peer-checked:text-orange-700">{{ $label }}</span></label>
                @endforeach
            </div></div>
            <div x-show="period === 'custom'" x-cloak class="grid sm:grid-cols-2 gap-3">
                <label class="text-sm"><span class="block font-semibold mb-1">Từ ngày</span><input type="date" name="from_date" value="{{ request('from_date', $from->toDateString()) }}" :required="period === 'custom'" class="rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500"></label>
                <label class="text-sm"><span class="block font-semibold mb-1">Đến ngày</span><input type="date" name="to_date" value="{{ request('to_date', $to->toDateString()) }}" :required="period === 'custom'" class="rounded-xl border-gray-300 focus:border-orange-500 focus:ring-orange-500"></label>
            </div>
            <button class="rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-bold text-white hover:bg-slate-800">Áp dụng bộ lọc</button>
        </form>
        <p class="mt-3 text-xs text-gray-500">Đang hiển thị từ <strong>{{ $from->format('d/m/Y') }}</strong> đến <strong>{{ $to->format('d/m/Y') }}</strong>. Doanh thu chỉ ghi nhận giao dịch đã thành công.</p>
    </div>

    <div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-5">
        <article class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-orange-500 to-amber-500 p-5 text-white shadow-sm"><span class="absolute -right-3 -top-3 grid h-24 w-24 place-items-center rounded-full bg-white/15 text-4xl">₫</span><div class="relative"><span class="grid h-11 w-11 place-items-center rounded-xl bg-white/20 text-xl">↗</span><p class="mt-4 text-sm font-semibold text-orange-50">Tổng doanh thu thực tế</p><p class="mt-1 text-3xl font-black">{{ number_format($kpis['total_revenue'], 0, ',', '.') }}₫</p><p class="mt-2 text-xs text-orange-50">Bán lẻ {{ number_format($retailRevenue, 0, ',', '.') }}₫ · Spa {{ number_format($spaRevenue, 0, ',', '.') }}₫</p></div></article>
        <article class="rounded-2xl border border-amber-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"><div class="flex items-start justify-between"><span class="grid h-11 w-11 place-items-center rounded-xl bg-amber-100 text-xl">📦</span><span class="rounded-full bg-amber-50 px-2 py-1 text-[10px] font-black uppercase text-amber-700">Cần xử lý</span></div><p class="mt-4 text-sm font-semibold text-gray-500">Đơn hàng chờ xử lý</p><p class="mt-1 text-3xl font-black text-amber-600">{{ number_format($kpis['pending_orders']) }}</p><a href="{{ route('admin.orders.index', ['order_status' => 'pending']) }}" class="mt-2 inline-block text-xs font-bold text-amber-700 hover:underline">Mở danh sách đơn</a></article>
        <article class="rounded-2xl border border-teal-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"><div class="flex items-start justify-between"><span class="grid h-11 w-11 place-items-center rounded-xl bg-teal-100 text-xl">✂️</span><span class="rounded-full bg-teal-50 px-2 py-1 text-[10px] font-black uppercase text-teal-700">Hôm nay</span></div><p class="mt-4 text-sm font-semibold text-gray-500">Lịch Spa hôm nay</p><p class="mt-1 text-3xl font-black text-teal-600">{{ number_format($kpis['today_appointments']) }}</p><a href="{{ route('admin.appointments.index', ['date' => today()->toDateString()]) }}" class="mt-2 inline-block text-xs font-bold text-teal-700 hover:underline">Xem lịch điều phối</a></article>
        <article class="rounded-2xl border border-indigo-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"><div class="flex items-start justify-between"><span class="grid h-11 w-11 place-items-center rounded-xl bg-indigo-100 text-xl">👥</span><span class="grid h-11 w-11 place-items-center rounded-xl bg-orange-50 text-xl">🐾</span></div><p class="mt-4 text-sm font-semibold text-gray-500">Khách hàng & hồ sơ thú cưng</p><p class="mt-1 text-3xl font-black text-indigo-600">{{ number_format($kpis['customers']) }} <span class="text-base text-gray-400">/</span> {{ number_format($kpis['pets']) }}</p><p class="mt-2 text-xs text-gray-500">Khách hàng / thú cưng</p></article>
    </div>

    <div class="grid xl:grid-cols-3 gap-6">
        <article class="min-w-0 overflow-hidden rounded-2xl border bg-white p-5 shadow-sm xl:col-span-2"><h2 class="font-black">Doanh thu theo ngày</h2><p class="text-xs text-gray-500">So sánh bán lẻ và dịch vụ Spa</p><div class="relative mt-5 h-72 min-w-0 overflow-hidden sm:h-80"><canvas id="revenueChart" class="!h-full !w-full" aria-label="Biểu đồ doanh thu bán lẻ và Spa" role="img"></canvas></div></article>
        <article class="min-w-0 overflow-hidden rounded-2xl border bg-white p-5 shadow-sm"><h2 class="font-black">Cơ cấu gói Spa</h2><p class="text-xs text-gray-500">Theo lịch hẹn hoàn thành trong kỳ</p><div class="relative mt-5 h-72 min-w-0 overflow-hidden sm:h-80"><canvas id="serviceChart" class="!h-full !w-full" aria-label="Biểu đồ cơ cấu gói Spa" role="img"></canvas></div></article>
        <article class="min-w-0 overflow-hidden rounded-2xl border bg-white p-5 shadow-sm xl:col-span-3"><h2 class="font-black">Top 5 sản phẩm bán chạy</h2><p class="text-xs text-gray-500">Tổng số lượng từ các đơn hàng thành công trong kỳ</p><div class="relative mt-5 h-72 min-w-0 overflow-hidden"><canvas id="topProductsChart" class="!h-full !w-full" aria-label="Biểu đồ sản phẩm bán chạy" role="img"></canvas></div></article>
    </div>

    <article class="rounded-2xl border border-red-200 bg-white shadow-sm overflow-hidden">
        <div class="flex items-center justify-between gap-2 border-b border-red-100 bg-red-50 px-5 py-4"><div><h2 class="font-black text-red-800">Cảnh báo biến thể sắp hết hàng</h2><p class="text-xs text-red-600">Các SKU có tồn kho từ 5 sản phẩm trở xuống</p></div><span class="rounded-full bg-red-100 px-3 py-1 text-xs font-black text-red-700">{{ $lowStockVariants->count() }} SKU</span></div>
        <div class="overflow-x-auto"><table class="min-w-full text-sm"><thead class="bg-gray-50 text-left text-xs uppercase text-gray-500"><tr><th class="px-5 py-3">Sản phẩm</th><th class="px-5 py-3">Biến thể</th><th class="px-5 py-3">SKU</th><th class="px-5 py-3 text-right">Tồn kho</th><th class="px-5 py-3 text-right">Thao tác</th></tr></thead><tbody class="divide-y">
        @forelse($lowStockVariants as $variant)
            <tr><td class="px-5 py-3 font-bold">{{ $variant->product?->name ?? 'Sản phẩm đã xóa' }}</td><td class="px-5 py-3">{{ $variant->variant_name }}</td><td class="px-5 py-3 font-mono text-xs">{{ $variant->sku }}</td><td class="px-5 py-3 text-right"><span class="rounded-full px-2.5 py-1 text-xs font-black {{ $variant->stock_quantity <= 0 ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700' }}">{{ $variant->stock_quantity }}</span></td><td class="px-5 py-3 text-right">@if($variant->product)<a href="{{ route('admin.products.edit', $variant->product) }}" class="font-bold text-orange-600 hover:underline">Cập nhật kho</a>@endif</td></tr>
        @empty<tr><td colspan="5"><x-empty-state icon="✓" title="Tồn kho đang ổn định" description="Chưa có biến thể nào chạm ngưỡng cần cảnh báo." :href="route('admin.products.index')" action="Xem kho sản phẩm" compact /></td></tr>@endforelse
        </tbody></table></div>
    </article>
</section>
@elseif($currentUser->isSpaStaff())
<section class="space-y-6">
    <div class="rounded-2xl bg-gradient-to-r from-teal-700 to-emerald-500 p-6 text-white shadow-sm"><p class="text-sm font-bold text-teal-100">{{ now()->translatedFormat('l, d/m/Y') }}</p><h2 class="mt-1 text-2xl font-black">Chào {{ $currentUser->name }}, đây là lịch Spa hôm nay</h2><p class="mt-2 text-sm text-teal-50">Khu vực làm việc của Nhân viên Spa: chỉ hiển thị lịch trình chăm sóc thú cưng, tách biệt khỏi đơn hàng và dữ liệu doanh thu.</p></div>
    <div class="grid md:grid-cols-2 gap-5">
        <article class="rounded-2xl border border-teal-200 bg-white p-5 shadow-sm"><p class="text-sm font-semibold text-gray-500">Lịch Spa được phân công hôm nay</p><p class="mt-2 text-3xl font-black text-teal-600">{{ $assignedAppointmentsCount }}</p><p class="mt-2 text-xs text-gray-500">Lịch hẹn thuộc ca làm việc của bạn</p></article>
        <article class="rounded-2xl border border-cyan-200 bg-white p-5 shadow-sm"><p class="text-sm font-semibold text-gray-500">Lịch Spa hôm nay chưa phân công</p><p class="mt-2 text-3xl font-black text-cyan-700">{{ $todayUnassignedAppointmentsCount }}</p><a href="{{ route('admin.appointments.index', ['date' => today()->toDateString()]) }}" class="mt-2 inline-block text-xs font-bold text-teal-700 hover:underline">Mở điều phối lịch Spa →</a></article>
    </div>
    <article class="rounded-2xl border bg-white shadow-sm overflow-hidden"><div class="border-b bg-gray-50 px-5 py-4"><h2 class="font-black">Lịch trình chăm sóc Spa hôm nay</h2><p class="text-xs text-gray-500">Sắp xếp theo khung giờ từ 08:30 đến 18:00</p></div><div class="overflow-x-auto"><table class="min-w-full text-sm"><thead class="text-left text-xs uppercase text-gray-500"><tr><th class="px-5 py-3">Giờ</th><th class="px-5 py-3">Thú cưng / Chủ nuôi</th><th class="px-5 py-3">Dịch vụ</th><th class="px-5 py-3">Trạng thái</th><th class="px-5 py-3 text-right">Cập nhật nhanh</th></tr></thead><tbody class="divide-y">
    @forelse($staffAppointments as $appointment)
        @php
            $statusLabels = ['pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'in_progress' => 'Đang chăm sóc', 'completed' => 'Hoàn thành', 'cancelled' => 'Đã hủy'];
            $nextStatus = ['pending' => 'confirmed', 'confirmed' => 'in_progress', 'in_progress' => 'completed'][$appointment->status] ?? null;
            $nextLabels = ['confirmed' => 'Xác nhận', 'in_progress' => 'Bắt đầu chăm sóc', 'completed' => 'Hoàn thành'];
        @endphp
        <tr class="align-top"><td class="px-5 py-4 text-lg font-black text-teal-700">{{ substr($appointment->time_slot, 0, 5) }}</td><td class="px-5 py-4"><p class="font-bold">{{ $appointment->pet?->name ?? 'Không còn hồ sơ' }} <span class="font-normal text-gray-500">{{ $appointment->pet?->breed ? '· '.$appointment->pet->breed : '' }}</span></p><p class="text-xs text-gray-500">{{ $appointment->user?->name }} · {{ $appointment->user?->phone }}</p>@if($appointment->pet?->health_note)<p class="mt-1 rounded-lg bg-red-50 px-2 py-1 text-xs font-semibold text-red-700">⚠ {{ $appointment->pet->health_note }}</p>@endif</td><td class="px-5 py-4"><p class="font-semibold">{{ $appointment->spaService?->name ?? 'Gói đã ngừng cung cấp' }}</p><p class="text-xs text-gray-500">{{ $appointment->spaService?->duration_minutes }} phút · {{ $appointment->booking_code }}</p></td><td class="px-5 py-4"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold">{{ $statusLabels[$appointment->status] ?? $appointment->status }}</span></td><td class="px-5 py-4 text-right">@if($nextStatus)<form method="POST" action="{{ route('admin.appointments.status', $appointment) }}" x-data="{ submitting: false }" x-on:submit="submitting = true">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $nextStatus }}"><button :disabled="submitting" class="rounded-lg bg-teal-600 px-3 py-2 text-xs font-bold text-white hover:bg-teal-700 disabled:cursor-wait disabled:opacity-60"><span x-show="!submitting">{{ $nextLabels[$nextStatus] }}</span><span x-cloak x-show="submitting">Đang cập nhật...</span></button></form>@else<span class="text-xs text-gray-400">Không còn tác vụ</span>@endif</td></tr>
    @empty<tr><td colspan="5"><x-empty-state icon="🛁" title="Chưa có lịch Spa được phân công" description="Bạn có thể mở danh sách lịch hẹn để kiểm tra lịch trong ngày." :href="route('admin.appointments.index')" action="Xem lịch hẹn" compact /></td></tr>@endforelse
    </tbody></table></div></article>
</section>
@else
<section class="space-y-6">
    <div class="rounded-2xl bg-gradient-to-r from-orange-600 to-amber-500 p-6 text-white shadow-sm"><p class="text-sm font-bold text-orange-100">{{ now()->translatedFormat('l, d/m/Y') }}</p><h2 class="mt-1 text-2xl font-black">Chào {{ $currentUser->name }}, đây là bàn làm việc Kho &amp; Đơn hàng</h2><p class="mt-2 text-sm text-orange-50">Khu vực làm việc của Nhân viên Kho: chỉ hiển thị tác vụ xử lý đơn hàng và đối soát thanh toán, không hiển thị lịch Spa hay doanh thu.</p></div>
    <div class="grid md:grid-cols-2 gap-5">
        <article class="rounded-2xl border border-amber-200 bg-white p-5 shadow-sm"><p class="text-sm font-semibold text-gray-500">Đơn hàng mới chờ xử lý</p><p class="mt-2 text-3xl font-black text-amber-600">{{ $pendingOrdersCount }}</p><a href="{{ route('admin.orders.index', ['order_status' => 'pending']) }}" class="mt-2 inline-block text-xs font-bold text-amber-700 hover:underline">Mở đơn chờ xử lý →</a></article>
        <article class="rounded-2xl border border-blue-200 bg-white p-5 shadow-sm"><p class="text-sm font-semibold text-gray-500">Đơn đã xác nhận / đang giao</p><p class="mt-2 text-3xl font-black text-blue-600">{{ $processingOrdersCount }}</p><a href="{{ route('admin.orders.index') }}" class="mt-2 inline-block text-xs font-bold text-blue-700 hover:underline">Xem tất cả đơn hàng →</a></article>
    </div>
    <article class="rounded-2xl border bg-white shadow-sm overflow-hidden"><div class="border-b bg-gray-50 px-5 py-4"><h2 class="font-black">Đơn hàng cần xử lý</h2><p class="text-xs text-gray-500">Các đơn đang ở trạng thái chờ xác nhận, đã xác nhận hoặc đang giao hàng</p></div><div class="overflow-x-auto"><table class="min-w-full text-sm"><thead class="text-left text-xs uppercase text-gray-500"><tr><th class="px-5 py-3">Mã đơn</th><th class="px-5 py-3">Người nhận</th><th class="px-5 py-3">Giá trị</th><th class="px-5 py-3">Thanh toán</th><th class="px-5 py-3">Trạng thái</th><th class="px-5 py-3 text-right">Thao tác</th></tr></thead><tbody class="divide-y">
    @php
        $orderLabels = ['pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'shipping' => 'Đang giao', 'completed' => 'Hoàn thành', 'cancelled' => 'Đã hủy'];
        $paymentLabels = ['unpaid' => 'Chưa thanh toán', 'paid' => 'Đã thanh toán', 'refunded' => 'Đã hoàn tiền'];
    @endphp
    @forelse($warehouseOrders as $order)
        <tr class="align-top hover:bg-orange-50/40"><td class="px-5 py-4"><p class="font-black text-orange-600">{{ $order->order_code }}</p><p class="text-xs text-gray-400">{{ $order->created_at->format('d/m/Y H:i') }} · {{ $order->items->sum('quantity') }} SP</p></td><td class="px-5 py-4"><p class="font-semibold">{{ $order->receiver_name }}</p><p class="text-xs text-gray-500">{{ $order->receiver_phone }}</p></td><td class="px-5 py-4 font-black">{{ number_format((float) $order->total_amount, 0, ',', '.') }}₫</td><td class="px-5 py-4"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold">{{ $paymentLabels[$order->payment_status] ?? $order->payment_status }}</span></td><td class="px-5 py-4"><span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-800">{{ $orderLabels[$order->order_status] ?? $order->order_status }}</span></td><td class="px-5 py-4 text-right"><a href="{{ route('admin.orders.show', $order) }}" class="inline-flex rounded-lg bg-blue-50 px-3 py-2 text-xs font-black text-blue-700 hover:bg-blue-100">Xử lý</a></td></tr>
    @empty<tr><td colspan="6"><x-empty-state icon="📦" title="Không có đơn hàng tồn đọng" description="Tất cả đơn hàng hiện đã được xử lý." :href="route('admin.orders.index')" action="Xem danh sách đơn" compact /></td></tr>@endforelse
    </tbody></table></div></article>
</section>
@endif
@endsection

@if(Auth::user()->isAdmin())
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const currency = value => new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND', maximumFractionDigits: 0 }).format(value);
    Chart.defaults.font.family = 'ui-sans-serif, system-ui, sans-serif';
    Chart.defaults.color = '#475569';
    const mobile = window.matchMedia('(max-width: 639px)').matches;
    new Chart(document.getElementById('revenueChart'), { data: { labels: @json($chartLabels), datasets: [
        { type: 'bar', label: 'Doanh thu bán lẻ', data: @json($retailSeries), backgroundColor: 'rgba(249,115,22,.72)', borderColor: '#f97316', borderWidth: 1, borderRadius: 6 },
        { type: 'line', label: 'Doanh thu Spa', data: @json($spaSeries), borderColor: '#0d9488', backgroundColor: 'rgba(13,148,136,.15)', borderWidth: 3, pointRadius: 4, tension: .3, fill: true }
    ]}, options: { responsive: true, maintainAspectRatio: false, resizeDelay: 120, onResize(chart, size) { const compact = size.width < 640; chart.options.scales.x.ticks.maxTicksLimit = compact ? 5 : 10; chart.options.plugins.legend.labels.padding = compact ? 10 : 16; }, interaction: { mode: 'index', intersect: false }, plugins: { legend: { labels: { boxWidth: 12, padding: mobile ? 10 : 16 } }, tooltip: { callbacks: { label: context => `${context.dataset.label}: ${currency(context.parsed.y)}` } } }, scales: { x: { ticks: { autoSkip: true, maxTicksLimit: mobile ? 5 : 10, maxRotation: 0 } }, y: { beginAtZero: true, ticks: { maxTicksLimit: 6, callback: value => new Intl.NumberFormat('vi-VN', { notation: 'compact' }).format(value) + '₫' } } } } });
    new Chart(document.getElementById('serviceChart'), { type: 'doughnut', data: { labels: @json($serviceStructure->pluck('label')), datasets: [{ data: @json($serviceStructure->pluck('value')), backgroundColor: ['#0d9488','#f97316','#6366f1','#eab308','#ec4899','#06b6d4'], borderWidth: 3, borderColor: '#fff' }] }, options: { responsive: true, maintainAspectRatio: false, resizeDelay: 120, cutout: mobile ? '55%' : '62%', onResize(chart, size) { const compact = size.width < 640; chart.options.cutout = compact ? '55%' : '62%'; chart.options.plugins.legend.labels.padding = compact ? 10 : 16; }, plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: mobile ? 10 : 16 } }, tooltip: { callbacks: { label: context => { const total = context.dataset.data.reduce((a,b) => a + b, 0); return `${context.label}: ${context.parsed} lịch (${total ? Math.round(context.parsed / total * 100) : 0}%)`; } } } } } });
    new Chart(document.getElementById('topProductsChart'), { type: 'bar', data: { labels: @json($topProducts->pluck('product_name')), datasets: [{ label: 'Số lượng đã bán', data: @json($topProducts->pluck('total_quantity')->map(fn ($value) => (int) $value)), backgroundColor: ['#f97316','#fb923c','#fdba74','#0d9488','#5eead4'], borderRadius: 7 }] }, options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, resizeDelay: 120, onResize(chart, size) { chart.options.scales.x.ticks.maxTicksLimit = size.width < 640 ? 5 : 8; }, plugins: { legend: { display: false }, tooltip: { callbacks: { label: context => `Đã bán: ${context.parsed.x} sản phẩm` } } }, scales: { x: { beginAtZero: true, ticks: { precision: 0, maxTicksLimit: mobile ? 5 : 8 } }, y: { ticks: { autoSkip: false, callback(value) { const label = this.getLabelForValue(value); return this.chart.width < 640 && label.length > 18 ? label.slice(0, 18) + '…' : label; } } } } } });
});
</script>
@endpush
@endif
