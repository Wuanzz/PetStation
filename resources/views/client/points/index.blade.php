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
@endphp

<section class="border-b border-stone-200 bg-gradient-to-br from-orange-50 via-white to-amber-50">
    <div class="mx-auto flex max-w-6xl flex-col justify-between gap-5 px-4 py-10 sm:flex-row sm:items-end sm:px-6 lg:px-8">
        <div>
            <p class="text-sm font-black uppercase tracking-[.18em] text-orange-600">TÀI KHOẢN THÀNH VIÊN</p>
            <h1 class="mt-2 text-3xl font-black text-slate-900 sm:text-4xl">Điểm thành viên &amp; Lịch sử tích điểm</h1>
            <p class="mt-2 text-sm text-slate-600 sm:text-base">Tích lũy <strong>1 điểm</strong> cho mỗi <strong>10.000₫</strong> khi đơn hàng hoặc lịch hẹn Spa hoàn tất.</p>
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
