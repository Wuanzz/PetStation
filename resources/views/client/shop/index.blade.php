@extends('layouts.client')

@section('title', 'Cửa hàng phụ kiện thú cưng | PetStation')
@section('meta_description', 'Khám phá thức ăn, sản phẩm chăm sóc và phụ kiện phù hợp cho chó mèo tại PetStation.')
@section('canonical_url', route('shop.index'))

@section('content')
<section class="bg-gradient-to-r from-orange-500 to-amber-400 text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <p class="text-orange-100 text-sm font-semibold uppercase tracking-widest">PetStation Shop</p>
        <h1 class="text-3xl md:text-4xl font-black mt-2">Chọn đúng món, chăm bé đúng cách</h1>
        <p class="mt-3 text-orange-50 max-w-2xl">Bộ lọc thông minh giúp bạn tìm nhanh sản phẩm phù hợp với loài, độ tuổi và nhu cầu chăm sóc của thú cưng.</p>
    </div>
</section>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    @if($activePet)
        <form method="GET" action="{{ route('shop.index') }}" class="mb-6 rounded-2xl border {{ $isRecommended ? 'border-teal-300 bg-teal-50' : 'border-orange-200 bg-white' }} p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-sm">
            <div>
                <p class="font-bold text-gray-900">✨ Gợi ý riêng cho bé {{ $activePet->name }}</p>
                <p class="text-sm text-gray-600">Tự động chọn sản phẩm theo loài và độ tuổi của bé{{ $prioritizeHairCare ? ', đồng thời ưu tiên chăm sóc da/lông' : '' }}.</p>
            </div>
            @foreach(request()->except(['recommended', 'page', 'species', 'age']) as $key => $value)
                @if(is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
            @endforeach
            <input type="hidden" name="recommended" value="{{ $isRecommended ? 0 : 1 }}">
            <button type="submit" class="relative w-14 h-8 rounded-full transition {{ $isRecommended ? 'bg-teal-500' : 'bg-gray-300' }}" aria-label="Bật hoặc tắt gợi ý riêng">
                <span class="absolute top-1 w-6 h-6 rounded-full bg-white shadow transition-all {{ $isRecommended ? 'left-7' : 'left-1' }}"></span>
            </button>
        </form>
    @endif

    <div class="grid lg:grid-cols-[280px_minmax(0,1fr)] gap-7">
        <aside>
            <form method="GET" action="{{ route('shop.index') }}" class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 space-y-5 lg:sticky lg:top-24">
                @if($isRecommended)<input type="hidden" name="recommended" value="1">@endif
                <div class="flex items-center justify-between">
                    <h2 class="font-black text-lg">Bộ lọc sản phẩm</h2>
                    <a href="{{ route('shop.index') }}" class="text-xs text-orange-600 hover:underline">Xóa lọc</a>
                </div>

                <div>
                    <label for="q" class="block text-sm font-semibold mb-1.5">Từ khóa</label>
                    <input id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Tên hoặc mô tả..." class="w-full rounded-xl border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                </div>

                <div>
                    <label for="category" class="block text-sm font-semibold mb-1.5">Danh mục</label>
                    <select id="category" name="category" class="w-full rounded-xl border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                        <option value="">Tất cả danh mục</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(($filters['category'] ?? '') == $category->id)>{{ $category->name }}</option>
                            @foreach($category->children as $child)
                                <option value="{{ $child->id }}" @selected(($filters['category'] ?? '') == $child->id)>— {{ $child->name }}</option>
                            @endforeach
                        @endforeach
                    </select>
                </div>

                <div>
                    <span class="block text-sm font-semibold mb-2">Loài</span>
                    <div class="grid grid-cols-3 gap-2 text-sm">
                        @foreach(['all' => 'Tất cả', 'dog' => 'Chó', 'cat' => 'Mèo'] as $value => $label)
                            <label class="cursor-pointer">
                                <input class="peer sr-only" type="radio" name="species" value="{{ $value }}" @checked(($filters['species'] ?? 'all') === $value)>
                                <span class="block text-center border rounded-lg py-2 peer-checked:border-orange-500 peer-checked:bg-orange-50 peer-checked:text-orange-700">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label for="age" class="block text-sm font-semibold mb-1.5">Độ tuổi</label>
                    <select id="age" name="age" class="w-full rounded-xl border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                        <option value="">Mọi độ tuổi</option>
                        <option value="junior" @selected(($filters['age'] ?? '') === 'junior')>Bé nhỏ (dưới 12 tháng)</option>
                        <option value="adult" @selected(($filters['age'] ?? '') === 'adult')>Trưởng thành</option>
                        <option value="senior" @selected(($filters['age'] ?? '') === 'senior')>Cao tuổi</option>
                    </select>
                </div>

                <div>
                    <label for="care_tag" class="block text-sm font-semibold mb-1.5">Nhu cầu chăm sóc</label>
                    <select id="care_tag" name="care_tag" class="w-full rounded-xl border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                        <option value="">Tất cả nhu cầu</option>
                        @foreach(['nutrition' => 'Dinh dưỡng', 'hair_care' => 'Da & lông', 'flea_control' => 'Kiểm soát ve rận', 'toy_accessory' => 'Đồ chơi & phụ kiện'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['care_tag'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <span class="block text-sm font-semibold mb-1.5">Khoảng giá</span>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="number" min="0" step="1000" name="min_price" value="{{ $filters['min_price'] ?? '' }}" placeholder="Từ" class="w-full rounded-xl border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                        <input type="number" min="0" step="1000" name="max_price" value="{{ $filters['max_price'] ?? '' }}" placeholder="Đến" class="w-full rounded-xl border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                    </div>
                    @error('max_price')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <button class="w-full bg-orange-500 hover:bg-orange-600 text-white font-bold rounded-xl py-2.5">Áp dụng bộ lọc</button>
            </form>
        </aside>

        <div>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
                <p class="text-sm text-gray-600">Tìm thấy <b class="text-gray-900">{{ $products->total() }}</b> sản phẩm</p>
                <form method="GET" action="{{ route('shop.index') }}" class="flex items-center gap-2">
                    @foreach(request()->except(['sort', 'page']) as $key => $value)
                        @if(is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
                    @endforeach
                    <label for="sort" class="text-sm text-gray-600">Sắp xếp:</label>
                    <select id="sort" name="sort" onchange="this.form.submit()" class="rounded-xl border-gray-300 text-sm focus:border-orange-500 focus:ring-orange-500">
                        <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>Mới nhất</option>
                        <option value="price_asc" @selected(($filters['sort'] ?? '') === 'price_asc')>Giá tăng dần</option>
                        <option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>Giá giảm dần</option>
                        <option value="rating" @selected(($filters['sort'] ?? '') === 'rating')>Đánh giá cao nhất</option>
                    </select>
                </form>
            </div>

            @if($products->isEmpty())
                <div class="bg-white border border-dashed border-gray-300 rounded-2xl py-20 text-center">
                    <div class="text-5xl">🐾</div>
                    <h3 class="font-bold text-lg mt-3">Chưa tìm thấy sản phẩm phù hợp</h3>
                    <p class="text-gray-500 text-sm mt-1">Bạn thử nới rộng khoảng giá hoặc bỏ bớt một tiêu chí nhé.</p>
                </div>
            @else
                <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-5">
                    @foreach($products as $product)
                        @php
                            $variant = $product->variants->sortBy(fn ($item) => $item->sale_price ?? $item->price)->first();
                            $sellingPrice = $variant?->sale_price ?? $variant?->price;
                        @endphp
                        <article class="group bg-white rounded-2xl border border-gray-200 overflow-hidden shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition">
                            <a href="{{ route('shop.show', $product->slug) }}" class="block aspect-[4/3] overflow-hidden">
                                <x-product-image :product="$product" class="w-full h-full object-cover group-hover:scale-105 transition duration-300" />
                            </a>
                            <div class="p-4">
                                <div class="flex items-center justify-between gap-2 text-xs text-gray-500">
                                    <span>{{ $product->category->name }}</span>
                                    <span class="text-amber-500">★ {{ number_format((float) ($product->approved_reviews_avg_rating ?? 0), 1) }} ({{ $product->approved_reviews_count }})</span>
                                </div>
                                <h2 class="font-bold mt-2 line-clamp-2 min-h-12 group-hover:text-orange-600"><a href="{{ route('shop.show', $product->slug) }}">{{ $product->name }}</a></h2>
                                <div class="mt-3 flex items-end justify-between gap-2">
                                    <div>
                                        @if($sellingPrice !== null)
                                            <p class="text-orange-600 font-black text-lg">{{ number_format((float) $sellingPrice, 0, ',', '.') }}₫</p>
                                            @if($variant?->sale_price !== null)<p class="text-xs text-gray-400 line-through">{{ number_format((float) $variant->price, 0, ',', '.') }}₫</p>@endif
                                        @else
                                            <p class="text-sm text-gray-500">Đang cập nhật giá</p>
                                        @endif
                                    </div>
                                    <a href="{{ route('shop.show', $product->slug) }}" class="w-9 h-9 rounded-full bg-orange-100 text-orange-600 flex items-center justify-center hover:bg-orange-500 hover:text-white" aria-label="Xem {{ $product->name }}">→</a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
                <div class="mt-8">{{ $products->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
