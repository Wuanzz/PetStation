@extends('layouts.client')

@section('title', 'Sửa hồ sơ ' . $pet->name . ' - PetStation')
@section('meta_robots', 'noindex, nofollow')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="mb-6">
        <p class="text-sm font-semibold text-orange-600">Hồ sơ thú cưng</p>
        <h1 class="text-3xl font-black text-slate-900">Cập nhật thông tin {{ $pet->name }}</h1>
        <p class="mt-2 text-sm text-stone-600">Giữ hồ sơ của bé luôn chính xác để nhận gợi ý chăm sóc phù hợp.</p>
    </div>
    <form method="POST" action="{{ route('my-pets.update', $pet) }}" class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm md:p-8">
        @csrf
        @method('PUT')
        @include('client.pets._form', ['submitLabel' => 'Lưu thay đổi'])
    </form>
</div>
@endsection
