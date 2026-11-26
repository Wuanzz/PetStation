@extends('layouts.client')

@section('title', $product->name . ' | PetStation')
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($product->description ?: 'Mua ' . $product->name . ' chính hãng tại PetStation.'), 155))
@section('canonical_url', route('shop.show', $product->slug))

@push('head')
@php
    $schemaVariant = $product->variants->first();
    $productSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product->name,
        'description' => strip_tags($product->description ?: 'Mua '.$product->name.' chính hãng tại PetStation.'),
        'sku' => $schemaVariant?->sku,
        'url' => route('shop.show', $product->slug),
        'brand' => ['@type' => 'Brand', 'name' => 'PetStation'],
        'offers' => $schemaVariant ? [
            '@type' => 'Offer',
            'priceCurrency' => 'VND',
            'price' => (float) ($schemaVariant->sale_price ?? $schemaVariant->price),
            'availability' => $schemaVariant->stock_quantity > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'url' => route('shop.show', $product->slug),
        ] : null,
    ];
    if (($product->approved_reviews_count ?? 0) > 0) {
        $productSchema['aggregateRating'] = [
            '@type' => 'AggregateRating',
            'ratingValue' => round((float) $product->approved_reviews_avg_rating, 1),
            'reviewCount' => (int) $product->approved_reviews_count,
            'bestRating' => 5,
            'worstRating' => 1,
        ];
    }
    $productSchema = array_filter($productSchema, fn ($value) => $value !== null);
@endphp
<script type="application/ld+json">{!! json_encode($productSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    @if(session('success'))
        <div class="mb-5 rounded-xl bg-teal-50 border border-teal-200 px-4 py-3 text-sm text-teal-800">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-5 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
            <ul class="list-disc pl-5 space-y-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <nav class="text-sm text-gray-500 mb-6">
        <a href="{{ route('shop.index') }}" class="hover:text-orange-600">Cửa hàng</a>
        <span class="mx-2">/</span>
        <a href="{{ route('shop.index', ['category' => $product->category_id]) }}" class="hover:text-orange-600">{{ $product->category->name }}</a>
        <span class="mx-2">/</span><span class="text-gray-700">{{ $product->name }}</span>
    </nav>

    <div class="grid lg:grid-cols-2 gap-9 bg-white border border-gray-200 rounded-3xl p-5 md:p-8 shadow-sm"
         x-data="{
            variants: {{ Js::from($product->variants->map(fn ($variant) => [
                'id' => $variant->id,
                'name' => $variant->variant_name,
                'sku' => $variant->sku,
                'price' => (float) $variant->price,
                'sale_price' => $variant->sale_price !== null ? (float) $variant->sale_price : null,
                'stock' => $variant->stock_quantity,
            ])->values()) }},
            selectedIndex: 0,
            quantity: 1,
            get selected() { return this.variants[this.selectedIndex] || null },
            money(value) { return new Intl.NumberFormat('vi-VN').format(value || 0) + '₫' }
         }">
        <div class="aspect-square rounded-2xl overflow-hidden border border-orange-100">
            <x-product-image :product="$product" class="w-full h-full object-cover" />
        </div>

        <div>
            <p class="text-sm font-semibold text-orange-600">{{ $product->category->name }}</p>
            <h1 class="text-3xl font-black text-gray-900 mt-2">{{ $product->name }}</h1>
            <div class="flex items-center gap-3 mt-3 text-sm">
                <span class="text-amber-500 font-bold">★ {{ number_format((float) ($product->approved_reviews_avg_rating ?? 0), 1) }}</span>
                <span class="text-gray-400">|</span>
                <span class="text-gray-600">{{ $product->approved_reviews_count }} đánh giá đã duyệt</span>
            </div>

            <template x-if="selected">
                <div>
                    <div class="mt-6 flex items-baseline gap-3">
                        <span class="text-3xl text-orange-600 font-black" x-text="money(selected.sale_price ?? selected.price)"></span>
                        <span x-show="selected.sale_price !== null" class="text-gray-400 line-through" x-text="money(selected.price)"></span>
                    </div>

                    <div class="mt-6">
                        <p class="text-sm font-semibold mb-2">Chọn biến thể</p>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="(variant, index) in variants" :key="variant.id">
                                <button type="button" @click="selectedIndex = index"
                                        class="px-4 py-2 rounded-xl border text-sm font-medium transition"
                                        :class="selectedIndex === index ? 'border-orange-500 bg-orange-50 text-orange-700 ring-1 ring-orange-500' : 'border-gray-300 hover:border-orange-300'"
                                        x-text="variant.name"></button>
                            </template>
                        </div>
                    </div>

                    <dl class="mt-5 grid grid-cols-2 gap-3 text-sm bg-gray-50 rounded-2xl p-4">
                        <div><dt class="text-gray-500">Mã SKU</dt><dd class="font-bold mt-0.5" x-text="selected.sku"></dd></div>
                        <div><dt class="text-gray-500">Tình trạng</dt><dd class="font-bold mt-0.5" :class="selected.stock > 0 ? 'text-teal-600' : 'text-red-600'" x-text="selected.stock > 0 ? 'Còn ' + selected.stock + ' sản phẩm' : 'Tạm hết hàng'"></dd></div>
                    </dl>

                    <form action="{{ route('cart.add') }}" method="POST" class="mt-6">
                        @csrf
                        <input type="hidden" name="product_variant_id" :value="selected.id">
                        <div class="flex gap-3">
                            <label class="w-28">
                                <span class="sr-only">Số lượng</span>
                                <input type="number" name="quantity" x-model.number="quantity" min="1" :max="Math.max(1, selected.stock)" :disabled="selected.stock === 0"
                                       class="w-full rounded-xl border-gray-300 py-3.5 text-center focus:border-orange-500 focus:ring-orange-500">
                            </label>
                            <button type="submit" :disabled="selected.stock === 0"
                                    class="flex-1 rounded-xl py-3.5 font-bold text-white bg-orange-500 hover:bg-orange-600 disabled:bg-gray-300 disabled:cursor-not-allowed"
                                    x-text="selected.stock > 0 ? 'Thêm vào giỏ hàng' : 'Biến thể này đã hết hàng'"></button>
                        </div>
                    </form>
                </div>
            </template>

            <div x-show="!selected" class="mt-6 rounded-xl bg-amber-50 text-amber-800 p-4 text-sm">Sản phẩm đang được cập nhật biến thể và tồn kho.</div>
        </div>
    </div>

    <div class="grid lg:grid-cols-[minmax(0,2fr)_minmax(280px,1fr)] gap-7 mt-8">
        <section class="bg-white border border-gray-200 rounded-2xl p-6">
            <h2 class="font-black text-xl">Mô tả sản phẩm</h2>
            <div class="mt-4 text-gray-700 leading-7 whitespace-pre-line">{{ $product->description ?: 'Thông tin chi tiết đang được PetStation cập nhật.' }}</div>
        </section>

        <section class="bg-white border border-gray-200 rounded-2xl p-6">
            <h2 class="font-black text-xl">Đánh giá khách hàng</h2>
            <div class="mt-4 space-y-4 max-h-96 overflow-auto">
                @forelse($product->reviews as $review)
                    <article class="border-b border-gray-100 pb-4 last:border-0">
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-semibold text-sm">{{ $review->user->name }}</p>
                            <span class="text-amber-500 text-sm">{{ str_repeat('★', $review->rating) }}<span class="text-gray-200">{{ str_repeat('★', 5 - $review->rating) }}</span></span>
                        </div>
                        <p class="text-sm text-gray-600 mt-1">{{ $review->comment ?: 'Khách hàng đã đánh giá sản phẩm.' }}</p>
                    </article>
                @empty
                    <p class="text-sm text-gray-500">Sản phẩm chưa có đánh giá được duyệt.</p>
                @endforelse
            </div>
        </section>
    </div>

    <section class="mt-10">
        <div class="flex items-center justify-between">
            <h2 class="font-black text-2xl">Sản phẩm liên quan</h2>
            <a href="{{ route('shop.index', ['category' => $product->category_id]) }}" class="text-sm text-orange-600 hover:underline">Xem danh mục</a>
        </div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5 mt-5">
            @forelse($relatedProducts as $related)
                @php $variant = $related->variants->sortBy(fn ($item) => $item->sale_price ?? $item->price)->first(); @endphp
                <a href="{{ route('shop.show', $related->slug) }}" class="bg-white border border-gray-200 rounded-2xl overflow-hidden hover:shadow-lg transition group">
                    <div class="aspect-[4/3]"><x-product-image :product="$related" class="w-full h-full object-cover group-hover:scale-105 transition" /></div>
                    <div class="p-4"><h3 class="font-bold line-clamp-2 min-h-12">{{ $related->name }}</h3><p class="text-orange-600 font-black mt-2">{{ $variant ? number_format((float) ($variant->sale_price ?? $variant->price), 0, ',', '.') . '₫' : 'Đang cập nhật' }}</p></div>
                </a>
            @empty
                <p class="col-span-full text-gray-500 text-sm">Chưa có sản phẩm liên quan trong danh mục này.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
