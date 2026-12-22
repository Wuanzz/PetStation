@extends('layouts.client')

@section('title', 'Điểm thành viên | PetStation')
@section('robots', 'noindex, nofollow')

@section('content')
@php
    $tierIcons = [
        'bronze' => '🥉',
        'silver' => '🥈',
        'gold' => '🥇',
    ];
    $currentIcon = $tierIcons[$tierProgress['tier_key']] ?? '⭐';
    $currentPoints = (int) $user->loyalty_points;
@endphp

<section class="border-b border-stone-200 bg-gradient-to-br from-orange-50 via-white to-amber-50">
    <div class="mx-auto flex max-w-6xl flex-col justify-between gap-5 px-4 py-10 sm:flex-row sm:items-end sm:px-6 lg:px-8">
        <div>
            <p class="text-sm font-black uppercase tracking-[.18em] text-orange-600">TÀI KHOẢN THÀNH VIÊN</p>
            <h1 class="mt-2 text-3xl font-black text-slate-900 sm:text-4xl">Điểm thành viên &amp; Đổi Voucher</h1>
            <p class="mt-2 text-sm text-slate-600 sm:text-base">Tích lũy <strong>1 điểm</strong> cho mỗi <strong>10.000₫</strong> khi đơn hàng hoặc lịch hẹn Spa hoàn tất, và đổi điểm lấy mã giảm giá mua sắm.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('shop.index') }}" class="rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-black text-white shadow-sm transition hover:bg-orange-600">Mua sắm ngay</a>
            <a href="{{ route('spa.index') }}" class="rounded-xl border border-teal-200 bg-white px-4 py-2.5 text-sm font-black text-teal-700 transition hover:bg-teal-50">Đặt lịch Spa</a>
        </div>
    </div>
</section>

<div class="mx-auto max-w-6xl space-y-8 px-4 py-10 sm:px-6 lg:px-8">
    <div class="grid gap-6 lg:grid-cols-3">
        <section class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm lg:col-span-2">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-stone-400">Tổng điểm hiện có</p>
                    <div class="mt-2 flex items-baseline gap-2">
                        <span class="text-4xl font-black text-slate-900">{{ number_format($tierProgress['current_points']) }}</span>
                        <span class="text-sm font-bold text-stone-500">điểm</span>
                    </div>
                </div>
                <div class="flex items-center gap-2 rounded-2xl px-4 py-2 text-sm font-black {{ $user->loyaltyTierBadgeClass() }}">
                    <span aria-hidden="true">{{ $currentIcon }}</span>
                    <span>Hạng {{ $tierProgress['tier_label'] }}</span>
                </div>
            </div>

            <div class="mt-6 rounded-2xl border border-stone-100 bg-stone-50/80 p-4">
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-bold">
                    @if($tierProgress['next_tier_label'])
                        <span class="text-slate-700">Tiến độ lên hạng <span class="text-orange-600">{{ $tierProgress['next_tier_label'] }}</span></span>
                        <span class="text-stone-500">Còn thiếu <strong class="text-slate-900">{{ number_format($tierProgress['points_to_next']) }} điểm</strong> ({{ number_format($tierProgress['current_points']) }}/{{ number_format($tierProgress['next_tier_points']) }})</span>
                    @else
                        <span class="text-amber-800">Bạn đang ở hạng thành viên cao nhất: <strong>Vàng</strong></span>
                        <span class="text-amber-700">100%</span>
                    @endif
                </div>
                <div class="mt-2.5 h-3 w-full overflow-hidden rounded-full bg-stone-200" role="progressbar" aria-valuenow="{{ $tierProgress['progress_percent'] }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="h-full rounded-full bg-gradient-to-r from-orange-500 to-amber-500 transition-all" style="width: {{ $tierProgress['progress_percent'] }}%"></div>
                </div>
            </div>
        </section>

        <section class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
            <h2 class="text-base font-black text-slate-900">Bảng xếp hạng thành viên</h2>
            <p class="mt-1 text-xs text-stone-500">Hạng được tự động cập nhật dựa trên số điểm tích lũy hiện tại.</p>
            <ul class="mt-4 space-y-2.5 text-sm">
                <li class="flex items-center justify-between rounded-xl px-3 py-2.5 {{ $tierProgress['tier_key'] === 'bronze' ? 'bg-orange-50 ring-1 ring-orange-200' : 'bg-stone-50' }}">
                    <span class="font-bold text-slate-800">🥉 Hạng Đồng</span>
                    <span class="text-xs font-semibold text-stone-600">0 – 99 điểm</span>
                </li>
                <li class="flex items-center justify-between rounded-xl px-3 py-2.5 {{ $tierProgress['tier_key'] === 'silver' ? 'bg-slate-100 ring-1 ring-slate-300' : 'bg-stone-50' }}">
                    <span class="font-bold text-slate-800">🥈 Hạng Bạc</span>
                    <span class="text-xs font-semibold text-stone-600">100 – 499 điểm</span>
                </li>
                <li class="flex items-center justify-between rounded-xl px-3 py-2.5 {{ $tierProgress['tier_key'] === 'gold' ? 'bg-amber-50 ring-1 ring-amber-300' : 'bg-stone-50' }}">
                    <span class="font-bold text-slate-800">🥇 Hạng Vàng</span>
                    <span class="text-xs font-semibold text-stone-600">Từ 500 điểm trở lên</span>
                </li>
            </ul>
        </section>
    </div>

    <section class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-black uppercase tracking-wider text-orange-600">ĐỔI ĐIỂM LẤY VOUCHER</p>
                <h2 class="mt-1 text-xl font-black text-slate-900">Chọn gói ưu đãi để đổi ngay</h2>
                <p class="mt-1 text-xs text-stone-500">Voucher đổi điểm được gắn riêng cho tài khoản của bạn, có hiệu lực 30 ngày và dùng được 1 lần.</p>
            </div>
            <span class="rounded-full bg-amber-50 px-3.5 py-1.5 text-xs font-black text-amber-800 ring-1 ring-amber-200">
                Khả dụng: {{ number_format($currentPoints) }} điểm
            </span>
        </div>

        <div class="mt-5 grid gap-4 md:grid-cols-3">
            @foreach($rewardPackages as $package)
                @php
                    $cost = (int) $package['points_cost'];
                    $enoughPoints = $currentPoints >= $cost;
                    $missingPoints = max(0, $cost - $currentPoints);
                @endphp
                <article class="flex flex-col justify-between rounded-2xl border p-5 transition {{ $enoughPoints ? 'border-orange-200 bg-gradient-to-br from-orange-50/60 via-white to-amber-50/50 hover:shadow-md' : 'border-stone-200 bg-stone-50/70' }}">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-black {{ $enoughPoints ? 'bg-orange-100 text-orange-800' : 'bg-stone-200 text-stone-600' }}">
                                {{ number_format($cost) }} điểm
                            </span>
                            <span class="text-xs font-semibold text-stone-500">HSD {{ $package['valid_days'] }} ngày</span>
                        </div>

                        <h3 class="mt-4 text-2xl font-black text-slate-900">
                            Giảm {{ number_format($package['discount_value'], 0, ',', '.') }}₫
                        </h3>
                        <p class="mt-1.5 text-xs leading-relaxed text-stone-600">
                            Áp dụng cho đơn hàng từ <strong>{{ number_format($package['min_order_amount'], 0, ',', '.') }}₫</strong> trở lên.
                        </p>
                    </div>

                    <div class="mt-5">
                        <form method="POST" action="{{ route('my-points.redeem') }}">
                            @csrf
                            <input type="hidden" name="reward_key" value="{{ $package['key'] }}">
                            <button
                                type="submit"
                                @disabled(! $enoughPoints)
                                class="w-full rounded-xl px-4 py-2.5 text-sm font-black transition {{ $enoughPoints ? 'bg-orange-500 text-white shadow-sm hover:bg-orange-600' : 'cursor-not-allowed bg-stone-200 text-stone-500' }}"
                            >
                                {{ $enoughPoints ? 'Đổi ngay' : 'Chưa đủ điểm' }}
                            </button>
                        </form>
                        @if(! $enoughPoints)
                            <p class="mt-2 text-center text-[11px] font-semibold text-stone-500">
                                Cần thêm {{ number_format($missingPoints) }} điểm nữa
                            </p>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <section class="overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-sm">
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 bg-stone-50/70 px-6 py-4">
            <div>
                <h2 class="text-lg font-black text-slate-900">Voucher đã đổi của tôi</h2>
                <p class="text-xs text-stone-500">Sao chép mã ưu đãi bên dưới và dán vào ô mã giảm giá ở Giỏ hàng khi thanh toán.</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="rounded-full bg-white px-3 py-1 text-xs font-bold text-stone-600 ring-1 ring-stone-200">{{ $redeemedVouchers->total() }} voucher</span>
                <a href="{{ route('cart.index') }}" class="rounded-xl bg-slate-900 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-orange-600">Đến giỏ hàng →</a>
            </div>
        </header>

        @if($redeemedVouchers->isEmpty())
            <div class="p-6">
                <x-empty-state icon="🎟️" title="Chưa có voucher đã đổi" description="Tích lũy từ 20 điểm trở lên để đổi ngay mã giảm giá mua sắm cho bé cưng." compact />
            </div>
        @else
            <div class="grid gap-4 p-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($redeemedVouchers as $voucher)
                    @php
                        $statusKey = $voucher->statusKey();
                        $isAvailable = $statusKey === 'available';
                    @endphp
                    <article
                        x-data="{
                            copied: false,
                            copyCode(code) {
                                if (navigator.clipboard && navigator.clipboard.writeText) {
                                    navigator.clipboard.writeText(code).then(() => {
                                        this.copied = true;
                                        setTimeout(() => this.copied = false, 2000);
                                    });
                                } else {
                                    const el = document.createElement('textarea');
                                    el.value = code;
                                    document.body.appendChild(el);
                                    el.select();
                                    document.execCommand('copy');
                                    document.body.removeChild(el);
                                    this.copied = true;
                                    setTimeout(() => this.copied = false, 2000);
                                }
                            }
                        }"
                        class="flex flex-col justify-between rounded-2xl border p-4 transition {{ $isAvailable ? 'border-teal-200 bg-teal-50/30' : 'border-stone-200 bg-stone-50/60 opacity-80' }}"
                    >
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-black {{ $voucher->statusBadgeClass() }}">
                                    {{ $voucher->statusLabel() }}
                                </span>
                                <span class="text-[11px] font-semibold text-stone-500">
                                    HSD: {{ $voucher->expires_at?->format('d/m/Y') }}
                                </span>
                            </div>

                            <div class="mt-3 flex items-center justify-between gap-2 rounded-xl border border-dashed {{ $isAvailable ? 'border-teal-300 bg-white' : 'border-stone-300 bg-white/80' }} px-3 py-2.5">
                                <code class="text-sm font-black tracking-wider {{ $isAvailable ? 'text-teal-700' : 'text-stone-500' }}">{{ $voucher->code }}</code>
                                <button
                                    type="button"
                                    x-on:click="copyCode(@js($voucher->code))"
                                    class="rounded-lg px-2.5 py-1 text-xs font-bold transition {{ $isAvailable ? 'bg-teal-600 text-white hover:bg-teal-700' : 'bg-stone-200 text-stone-700 hover:bg-stone-300' }}"
                                >
                                    <span x-show="!copied">Sao chép</span>
                                    <span x-cloak x-show="copied">Đã chép!</span>
                                </button>
                            </div>

                            <p class="mt-3 text-base font-black text-slate-900">
                                Giảm {{ number_format((float) $voucher->discount_value, 0, ',', '.') }}₫
                            </p>
                            <p class="mt-0.5 text-xs text-stone-600">
                                Đơn tối thiểu {{ number_format((float) $voucher->min_order_amount, 0, ',', '.') }}₫
                            </p>
                        </div>

                        @if($isAvailable)
                            <div class="mt-4 border-t border-teal-100 pt-3">
                                <a href="{{ route('cart.index') }}" class="inline-flex items-center gap-1 text-xs font-black text-teal-700 hover:text-teal-800">
                                    Dùng tại giỏ hàng <span aria-hidden="true">→</span>
                                </a>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>

            @if($redeemedVouchers->hasPages())
                <div class="border-t border-stone-100 px-6 py-4">
                    {{ $redeemedVouchers->links() }}
                </div>
            @endif
        @endif
    </section>

    <section class="overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-sm">
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 bg-stone-50/70 px-6 py-4">
            <div>
                <h2 class="text-lg font-black text-slate-900">Lịch sử biến động điểm</h2>
                <p class="text-xs text-stone-500">Hiển thị chi tiết mọi giao dịch cộng, trừ và điều chỉnh điểm của tài khoản.</p>
            </div>
            <span class="rounded-full bg-white px-3 py-1 text-xs font-bold text-stone-600 ring-1 ring-stone-200">{{ $transactions->total() }} giao dịch</span>
        </header>

        @if($transactions->isEmpty())
            <div class="p-6">
                <x-empty-state icon="⭐" title="Chưa có giao dịch tích điểm" description="Hoàn thành đơn hàng hoặc dịch vụ Spa để nhận ngay 1 điểm cho mỗi 10.000₫ thanh toán." :href="route('shop.index')" action="Khám phá cửa hàng" compact />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-stone-100 text-sm">
                    <thead class="bg-stone-50 text-left text-xs uppercase tracking-wide text-stone-500">
                        <tr>
                            <th class="px-6 py-3">Thời gian</th>
                            <th class="px-6 py-3">Loại</th>
                            <th class="px-6 py-3">Nội dung</th>
                            <th class="px-6 py-3 text-right">Biến động</th>
                            <th class="px-6 py-3 text-right">Số dư sau</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach($transactions as $tx)
                            <tr class="hover:bg-stone-50/60">
                                <td class="whitespace-nowrap px-6 py-4 text-xs text-stone-500">
                                    {{ $tx->created_at?->format('H:i · d/m/Y') }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold {{ $tx->typeBadgeClass() }}">
                                        {{ $tx->typeLabel() }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="font-semibold text-slate-800">{{ $tx->description }}</p>
                                    @if($tx->reference_type)
                                        <p class="mt-0.5 text-xs text-stone-400">Nguồn: {{ $tx->referenceLabel() }} #{{ $tx->reference_id }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right font-black {{ $tx->points >= 0 ? 'text-emerald-600' : 'text-red-600' }}">
                                    {{ $tx->points >= 0 ? '+' . number_format($tx->points) : number_format($tx->points) }} điểm
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right font-bold text-slate-700">
                                    {{ number_format($tx->balance_after) }} điểm
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($transactions->hasPages())
                <div class="border-t border-stone-100 px-6 py-4">
                    {{ $transactions->links() }}
                </div>
            @endif
        @endif
    </section>
</div>
@endsection
