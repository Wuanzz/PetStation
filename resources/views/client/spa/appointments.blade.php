@extends('layouts.client')
@section('title', 'Lịch hẹn Spa của tôi - PetStation')
@section('robots', 'noindex, nofollow')
@section('content')
@php
    $labels=['pending'=>'Chờ xác nhận','confirmed'=>'Đã xác nhận','in_progress'=>'Đang chăm sóc','completed'=>'Hoàn tất','cancelled'=>'Đã hủy'];
    $statusClasses=['pending'=>'bg-amber-100 text-amber-800 ring-amber-200','confirmed'=>'bg-blue-100 text-blue-800 ring-blue-200','in_progress'=>'bg-teal-100 text-teal-800 ring-teal-200','completed'=>'bg-emerald-100 text-emerald-800 ring-emerald-200','cancelled'=>'bg-red-100 text-red-700 ring-red-200'];
@endphp
<section class="border-b border-stone-200 bg-gradient-to-br from-teal-50 via-white to-orange-50">
    <div class="mx-auto flex max-w-6xl flex-col justify-between gap-5 px-4 py-10 sm:flex-row sm:items-end"><div><p class="text-sm font-black uppercase tracking-[.18em] text-teal-600">Spa PetStation</p><h1 class="mt-2 text-3xl font-black text-slate-900 sm:text-4xl">Lịch hẹn của tôi</h1><p class="mt-2 text-slate-600">Theo dõi lịch chăm sóc, thanh toán và nhân viên phụ trách của từng bé.</p></div><a href="{{ route('spa.index') }}#booking" class="w-fit rounded-xl bg-orange-500 px-5 py-3 font-black text-white shadow-lg shadow-orange-100 hover:bg-orange-600">＋ Đặt lịch mới</a></div>
</section>
<div class="mx-auto max-w-6xl px-4 py-10">
    @if(isset($notifications) && $notifications->isNotEmpty())
        <section aria-labelledby="spa-notifications-heading" class="mb-7 overflow-hidden rounded-3xl border border-stone-200/80 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 bg-stone-50/70 px-5 py-4">
                <div class="flex items-center gap-3">
                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-teal-100 text-lg text-teal-700" aria-hidden="true">🔔</span>
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 id="spa-notifications-heading" class="text-base font-black text-slate-900">Thông báo nhắc lịch Spa</h2>
                            @if(($unreadNotificationCount ?? 0) > 0)
                                <span class="rounded-full bg-teal-600 px-2.5 py-0.5 text-xs font-black text-white">{{ $unreadNotificationCount }} chưa đọc</span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-500">Hệ thống tự động nhắc trước giờ hẹn Spa ở mốc 24 giờ và 2 giờ.</p>
                    </div>
                </div>
                @if(($unreadNotificationCount ?? 0) > 0)
                    <form method="POST" action="{{ route('my-notifications.read-all') }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-black text-white transition hover:bg-teal-700">Đánh dấu tất cả đã đọc</button>
                    </form>
                @endif
            </div>
            <div class="divide-y divide-stone-100">
                @foreach($notifications as $notification)
                    @php($isTwoHourNotification = $notification->type === \App\Models\UserNotification::TYPE_SPA_REMINDER_2H)
                    <div class="flex flex-col justify-between gap-3 px-5 py-4 sm:flex-row sm:items-center {{ $notification->isRead() ? 'bg-white' : ($isTwoHourNotification ? 'bg-amber-50/60' : 'bg-teal-50/50') }}">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                @if(! $notification->isRead())
                                    <span class="inline-flex items-center gap-1 rounded-full {{ $isTwoHourNotification ? 'bg-amber-600' : 'bg-teal-600' }} px-2 py-0.5 text-[11px] font-black text-white">Mới</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-stone-100 px-2 py-0.5 text-[11px] font-bold text-stone-500">Đã đọc</span>
                                @endif
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-bold {{ $isTwoHourNotification ? 'bg-amber-100 text-amber-800' : 'bg-teal-100 text-teal-800' }}">
                                    {{ $isTwoHourNotification ? '⏰ Nhắc trước 2h' : '🔔 Nhắc trước 24h' }}
                                </span>
                                <h3 class="text-sm font-black text-slate-900">{{ $notification->title }}</h3>
                                <span class="text-xs text-stone-400">{{ $notification->created_at?->format('H:i d/m/Y') }}</span>
                            </div>
                            <p class="mt-1.5 text-sm leading-relaxed text-slate-600">{{ $notification->message }}</p>
                        </div>
                        @if(! $notification->isRead())
                            <form method="POST" action="{{ route('my-notifications.read', $notification) }}" class="shrink-0">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="rounded-xl border border-teal-200 bg-white px-3.5 py-2 text-xs font-black text-teal-700 transition hover:bg-teal-600 hover:text-white">Đánh dấu đã đọc</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <form method="GET" action="{{ route('my-appointments.index') }}" class="mb-6 flex flex-col gap-3 rounded-2xl border border-stone-200 bg-white p-4 shadow-sm sm:flex-row sm:items-center"><label class="text-sm font-black text-slate-700" for="status">Lọc theo trạng thái</label><select id="status" name="status" class="rounded-xl border-stone-300 text-sm focus:border-teal-500 focus:ring-teal-500"><option value="">Tất cả lịch hẹn</option>@foreach($labels as $value=>$label)<option value="{{ $value }}" @selected($status===$value)>{{ $label }}</option>@endforeach</select><button class="rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-black text-white hover:bg-slate-800">Áp dụng</button>@if($status)<a href="{{ route('my-appointments.index') }}" class="rounded-xl border border-stone-300 px-5 py-2.5 text-center text-sm font-bold text-slate-600 hover:bg-stone-50">Xóa lọc</a>@endif</form>
    <div class="space-y-5">
        @forelse($appointments as $appointment)
            @php($canCancel=in_array($appointment->status,['pending','confirmed'],true) && \Carbon\Carbon::parse($appointment->appointment_date->format('Y-m-d').' '.$appointment->time_slot)->isFuture())
            <article class="overflow-hidden rounded-3xl border border-stone-200/80 bg-white shadow-sm transition hover:shadow-md">
                <div class="grid lg:grid-cols-[190px_1fr_auto]">
                    <div class="flex items-center gap-4 bg-gradient-to-br from-teal-600 to-teal-700 p-5 text-white lg:flex-col lg:items-start lg:justify-center lg:p-6"><span class="grid h-12 w-12 place-items-center rounded-xl bg-white/15 text-2xl">✂️</span><div><p class="text-2xl font-black">{{ substr($appointment->time_slot,0,5) }}</p><p class="text-sm text-teal-100">{{ $appointment->appointment_date->translatedFormat('d/m/Y') }}</p></div></div>
                    <div class="p-5 sm:p-6"><div class="flex flex-wrap items-center gap-2"><span class="font-mono text-xs font-black uppercase tracking-wider text-orange-600">{{ $appointment->booking_code }}</span><span class="rounded-full px-2.5 py-1 text-xs font-black ring-1 {{ $statusClasses[$appointment->status] ?? 'bg-stone-100 text-stone-700 ring-stone-200' }}">{{ $labels[$appointment->status] ?? $appointment->status }}</span>@if($appointment->reminder_sent_at)<span class="rounded-full bg-teal-50 px-2.5 py-1 text-xs font-bold text-teal-700 ring-1 ring-teal-200">🔔 Đã nhắc 24h</span>@endif @if($appointment->reminder_2h_sent_at)<span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-800 ring-1 ring-amber-200">⏰ Đã nhắc 2h</span>@endif</div><h2 class="mt-3 text-xl font-black text-slate-900">{{ $appointment->spaService->name }}</h2><div class="mt-4 grid gap-3 text-sm sm:grid-cols-2"><div class="rounded-xl bg-stone-50 p-3"><p class="text-xs font-bold uppercase tracking-wider text-slate-400">Thú cưng</p><p class="mt-1 font-black text-slate-800">🐾 {{ $appointment->pet?->name ?? 'Hồ sơ thú cưng' }} · {{ number_format((float) ($appointment->pet?->weight_kg ?? 0),1,',','.') }} kg</p></div><div class="rounded-xl bg-stone-50 p-3"><p class="text-xs font-bold uppercase tracking-wider text-slate-400">Nhân viên phụ trách</p><p class="mt-1 font-black text-slate-800">{{ $appointment->staff?->name ?? 'Đang chờ phân công' }}</p></div></div></div>
                    <div class="flex min-w-64 flex-col justify-between gap-5 border-t border-stone-100 bg-stone-50/60 p-5 lg:border-l lg:border-t-0 lg:p-6"><div><p class="text-xs font-bold uppercase tracking-wider text-slate-400">Tổng dịch vụ</p><p class="mt-1 text-2xl font-black text-orange-600">{{ number_format((float)$appointment->total_price,0,',','.') }}₫</p>@if($appointment->refund_status==='pending')<span class="mt-2 inline-flex rounded-full bg-red-100 px-2.5 py-1 text-xs font-black text-red-800">Chờ xử lý hoàn cọc</span>@elseif($appointment->payment_status==='deposited')<span class="mt-2 inline-flex rounded-full bg-teal-100 px-2.5 py-1 text-xs font-black text-teal-800">Đã đặt cọc {{ number_format((float)$appointment->deposit_amount,0,',','.') }}₫</span>@elseif($appointment->payment_status==='paid')<span class="mt-2 inline-flex rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-black text-emerald-800">Đã thanh toán</span>@elseif($appointment->payment_method==='vietqr')<span class="mt-2 inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-xs font-black text-amber-800">{{ $appointment->payment_claimed_at ? 'Đã báo chuyển khoản · chờ đối soát' : 'Chưa đối soát tiền cọc' }}</span>@else<span class="mt-2 inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-xs font-black text-amber-800">Thanh toán tại quầy</span>@endif</div><div class="flex flex-wrap gap-2">@if($appointment->payment_method==='vietqr' && $appointment->status!=='cancelled')<a href="{{ route('spa.confirmation',$appointment->booking_code) }}" class="rounded-xl border border-teal-200 bg-white px-3 py-2 text-sm font-black text-teal-700 hover:bg-teal-50">Xem VietQR</a>@endif @if($canCancel)<form method="POST" action="{{ route('my-appointments.cancel',$appointment->booking_code) }}" onsubmit="return confirm('Bạn chắc chắn muốn hủy lịch {{ addslashes($appointment->booking_code) }}? Khung giờ sẽ được giải phóng ngay.')">@csrf @method('PATCH')<button class="rounded-xl border border-red-200 bg-white px-3 py-2 text-sm font-black text-red-600 hover:bg-red-50">Hủy lịch</button></form>@endif</div></div>
                </div>
            </article>
        @empty
            <x-empty-state icon="🛁" title="Chưa có lịch hẹn phù hợp" description="Hãy chọn một gói Spa để bé có buổi chăm sóc thật thư giãn." :href="$status ? route('my-appointments.index') : route('spa.index').'#booking'" :action="$status ? 'Xem tất cả lịch hẹn' : 'Đặt lịch Spa ngay'" class="rounded-3xl border-2 border-dashed border-stone-300 bg-white" />
        @endforelse
    </div>
    @if($appointments->hasPages())<div class="mt-7">{{ $appointments->links() }}</div>@endif
</div>
@endsection
