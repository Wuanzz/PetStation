@extends('layouts.client')

@section('title', 'Thêm thú cưng - PetStation')
@section('meta_robots', 'noindex, nofollow')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="mb-6">
        <p class="text-sm font-semibold text-orange-600">Hồ sơ thú cưng</p>
        <h1 class="text-3xl font-black text-slate-900">Chào đón thành viên mới 🐾</h1>
        <p class="mt-2 text-sm text-stone-600">Thông tin chính xác giúp PetStation đưa ra gợi ý chăm sóc phù hợp hơn.</p>
    </div>
    <form method="POST" action="{{ route('my-pets.store') }}" class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm md:p-8">
        @csrf
        @include('client.pets._form', ['submitLabel' => 'Thêm thú cưng'])
    </form>
</div>
@endsection
