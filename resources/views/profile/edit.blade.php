@extends('layouts.client')

@section('title', 'Tài khoản của tôi | PetStation')
@section('meta_robots', 'noindex, nofollow')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm font-bold uppercase tracking-wider text-orange-600">Tài khoản của bạn</p>
            <h1 class="mt-1 text-3xl font-black text-slate-900">Thông tin tài khoản</h1>
            <p class="mt-1 text-sm text-stone-500">Quản lý thông tin cá nhân, địa chỉ giao hàng mặc định và bảo mật tài khoản.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('my-pets.index') }}" class="rounded-xl border border-stone-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 shadow-sm transition hover:border-orange-200 hover:bg-orange-50 hover:text-orange-700">🐾 Hồ sơ thú cưng</a>
            <a href="{{ route('my-orders.index') }}" class="rounded-xl border border-stone-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 shadow-sm transition hover:border-orange-200 hover:bg-orange-50 hover:text-orange-700">📦 Đơn hàng</a>
            <a href="{{ route('my-appointments.index') }}" class="rounded-xl border border-stone-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 shadow-sm transition hover:border-teal-200 hover:bg-teal-50 hover:text-teal-700">✂️ Lịch hẹn Spa</a>
        </div>
    </div>

    <div class="space-y-6">
        <div class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-sm sm:p-8">
            <div class="max-w-2xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-sm sm:p-8">
            <div class="max-w-2xl">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <div class="rounded-2xl border border-red-200/80 bg-white p-5 shadow-sm sm:p-8">
            <div class="max-w-2xl">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</div>
@endsection
