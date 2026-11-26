@extends('layouts.client')

@section('title', 'Sửa hồ sơ ' . $pet->name . ' - PetStation')

@section('content')
<div class="mx-auto max-w-3xl px-4 py-10">
    <div class="mb-6">
        <p class="text-sm font-semibold text-orange-600">Hồ sơ thú cưng</p>
        <h1 class="text-3xl font-extrabold text-gray-900">Cập nhật thông tin {{ $pet->name }}</h1>
    </div>
    <form method="POST" action="{{ route('my-pets.update', $pet) }}" class="rounded-3xl border border-orange-100 bg-white p-6 shadow-sm md:p-8">
        @csrf
        @method('PUT')
        @include('client.pets._form', ['submitLabel' => 'Lưu thay đổi'])
    </form>
</div>
@endsection
