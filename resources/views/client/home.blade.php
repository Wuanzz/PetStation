@extends('layouts.client')

@section('title', 'PetStation - Phụ kiện & Spa chăm sóc thú cưng')
@section('meta_description', 'Mua phụ kiện, thức ăn cho chó mèo và đặt lịch Spa, Grooming theo cân nặng tại PetStation.')
@section('canonical_url', route('home'))

@section('content')
<div class="max-w-7xl mx-auto px-4 py-8 space-y-12">
    <!-- Banner -->
    <div class="bg-gradient-to-r from-orange-500 to-amber-500 rounded-3xl p-8 md:p-12 text-white shadow-lg flex flex-col md:flex-row items-center justify-between">
        <div class="space-y-4 max-w-xl">
            <span class="bg-white/20 px-3 py-1 rounded-full text-xs font-semibold uppercase">Trạm chăm sóc thú cưng #1</span>
            <h1 class="text-3xl md:text-5xl font-extrabold leading-tight">Phụ kiện chuẩn xịn & Spa thư giãn cho Boss</h1>
            <p class="text-orange-50 text-sm md:text-base">Tạo hồ sơ thú cưng ngay để nhận gợi ý dinh dưỡng và mở khóa người bạn đồng hành ảo trên màn hình!</p>
        </div>
        <div class="text-8xl mt-6 md:mt-0">🐕‍🦺🐈</div>
    </div>

    <!-- Danh sách Sản phẩm mẫu từ Seeder -->
    <section>
        <h2 class="text-2xl font-bold mb-6">🔥 Sản phẩm nổi bật</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($products as $product)
                @php $firstVariant = $product->variants->first(); @endphp
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 flex flex-col justify-between hover:shadow-md transition">
                    <div>
                        <span class="text-xs font-semibold text-orange-600 bg-orange-50 px-2.5 py-1 rounded-full">
                            {{ $product->category->name }}
                        </span>
                        <h3 class="font-bold text-lg mt-3 text-gray-800">{{ $product->name }}</h3>
                        <p class="text-xs text-gray-500 mt-1 line-clamp-2">{{ $product->description }}</p>
                    </div>
                    <div class="mt-4 pt-4 border-t flex items-center justify-between">
                        <div>
                            <span class="text-lg font-extrabold text-orange-600">
                                {{ number_format($firstVariant->sale_price ?? $firstVariant->price) }}đ
                            </span>
                            <span class="block text-xs text-gray-400">{{ $firstVariant->variant_name }}</span>
                        </div>
                        <button class="bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold px-4 py-2 rounded-xl">
                            + Giỏ hàng
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <!-- Dịch vụ Spa -->
    <section id="spa-services">
        <h2 class="text-2xl font-bold mb-6">✂️ Dịch vụ Spa & Grooming</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @foreach($spaServices as $spa)
                <div class="bg-white rounded-2xl border border-teal-100 p-6 shadow-sm flex flex-col justify-between">
                    <div>
                        <div class="flex justify-between items-start">
                            <h3 class="font-bold text-lg text-teal-800">{{ $spa->name }}</h3>
                            <span class="text-xs bg-teal-50 text-teal-700 px-2.5 py-1 rounded-full font-semibold">⏱ {{ $spa->duration_minutes }} phút</span>
                        </div>
                        <p class="text-sm text-gray-600 mt-2">{{ $spa->description }}</p>
                    </div>
                    <div class="mt-4 pt-4 border-t flex items-center justify-between">
                        <span class="text-sm font-bold text-gray-700">Từ {{ number_format($spa->prices->min('price')) }}đ</span>
                        <button class="bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold px-4 py-2 rounded-xl">
                            Đặt lịch ngay
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
</div>
@endsection
