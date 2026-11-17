@extends('layouts.admin')

@section('header_title', 'Tổng quan hệ thống PetStation')

@section('content')
<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    <div class="bg-white p-6 rounded-2xl shadow-sm border">
        <p class="text-sm text-gray-500">Tổng sản phẩm đang bán</p>
        <p class="text-3xl font-extrabold text-gray-800 mt-2">{{ \App\Models\Product::count() }}</p>
    </div>
    <div class="bg-white p-6 rounded-2xl shadow-sm border">
        <p class="text-sm text-gray-500">Gói dịch vụ Spa</p>
        <p class="text-3xl font-extrabold text-teal-600 mt-2">{{ \App\Models\SpaService::count() }}</p>
    </div>
    <div class="bg-white p-6 rounded-2xl shadow-sm border">
        <p class="text-sm text-gray-500">Hồ sơ thú cưng đã tạo</p>
        <p class="text-3xl font-extrabold text-orange-500 mt-2">{{ \App\Models\Pet::count() }}</p>
    </div>
</div>
@endsection