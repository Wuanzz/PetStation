@extends('layouts.client')

@php
    $ogImageUrl = null;
    if (filled($product->thumbnail)) {
        $thumb = trim(str_replace('\\', '/', (string) $product->thumbnail));
        if (filter_var($thumb, FILTER_VALIDATE_URL)) {
            $ogImageUrl = $thumb;
        } else {
            $thumb = ltrim($thumb, '/');
            $thumb = preg_replace('#^(?:public/)?storage/app/public/#i', '', $thumb);
            $thumb = preg_replace('#^(?:public/)?storage/#i', '', $thumb);
            $ogImageUrl = asset('storage/' . ltrim((string) $thumb, '/'));
        }
    }
@endphp

@section('title', $product->name . ' | PetStation')
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($product->description ?: 'Mua ' . $product->name . ' chính hãng tại PetStation.'), 155))
@section('canonical_url', route('shop.show', $product->slug))
@section('og_type', 'product')
@if($ogImageUrl)
    @section('og_image', $ogImageUrl)
@endif

@push('head')
@php
    $schemaVariant = $product->variants->first(fn ($variant) => $variant->stock_quantity > 0)
        ?? $product->variants->first();
    $productSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product->name,
        'description' => strip_tags($product->description ?: 'Mua '.$product->name.' chính hãng tại PetStation.'),
        'image' => $ogImageUrl,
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
<script type="application/ld+json">{!! json_encode($productSchema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
@php
    $speciesLabels = ['dog' => 'Dành cho chó', 'cat' => 'Dành cho mèo', 'all' => 'Dùng cho mọi loài'];
    $ageLabels = ['junior' => 'Bé nhỏ', 'adult' => 'Trưởng thành', 'senior' => 'Cao tuổi', 'all' => 'Mọi độ tuổi'];
    $careLabels = ['nutrition' => 'Dinh dưỡng', 'hair_care' => 'Chăm sóc da & lông', 'flea_control' => 'Kiểm soát ve rận', 'toy_accessory' => 'Đồ chơi & phụ kiện'];
    $ratingCounts = collect(range(1, 5))->mapWithKeys(fn ($star) => [$star => $product->reviews->where('rating', $star)->count()]);
    $reviewTotal = max(1, (int) ($product->approved_reviews_count ?? 0));
@endphp

<div class="mx-auto max-w-7xl px-4 py-7 sm:px-6 lg:px-8 lg:py-10">

    <nav aria-label="Đường dẫn điều hướng" class="mb-6 flex flex-wrap items-center gap-2 text-sm text-stone-500">
        <a href="{{ route('home') }}" class="font-medium hover:text-orange-600">Trang chủ</a><svg class="h-4 w-4 text-stone-300" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m7 4 6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <a href="{{ route('shop.index', ['category' => $product->category->slug]) }}" class="font-medium hover:text-orange-600">{{ $product->category->name }}</a><svg class="h-4 w-4 text-stone-300" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m7 4 6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <span class="max-w-xs truncate font-semibold text-stone-800" aria-current="page">{{ $product->name }}</span>
    </nav>

    <section class="grid gap-8 rounded-3xl border border-stone-200/80 bg-white p-5 shadow-sm md:p-8 lg:grid-cols-2 lg:gap-12"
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
            init() {
                const available = this.variants.findIndex(variant => variant.stock > 0)
                this.selectedIndex = available >= 0 ? available : 0
                this.normalizeQuantity()
            },
            get selected() { return this.variants[this.selectedIndex] || null },
            get unitPrice() { return this.selected ? Number(this.selected.sale_price ?? this.selected.price) : 0 },
            get originalUnitPrice() { return this.selected ? Number(this.selected.price) : 0 },
            get subtotal() { return this.unitPrice * this.quantity },
            get savings() { return Math.max(0, (this.originalUnitPrice - this.unitPrice) * this.quantity) },
            choose(index) {
                if (this.variants[index].stock > 0) {
                    this.selectedIndex = index
                    this.normalizeQuantity()
                }
            },
            normalizeQuantity() {
                const stock = Number(this.selected?.stock || 0)
                const value = Number.parseInt(this.quantity, 10)
                this.quantity = stock > 0 ? Math.min(stock, Math.max(1, Number.isFinite(value) ? value : 1)) : 1
            },
            decrease() { this.quantity--; this.normalizeQuantity() },
            increase() { this.quantity++; this.normalizeQuantity() },
            money(value) { return new Intl.NumberFormat('vi-VN').format(value || 0) + '₫' },
            discount(variant) { return variant && variant.sale_price !== null && variant.price > variant.sale_price ? Math.round((1 - variant.sale_price / variant.price) * 100) : 0 }
        }">
        <div>
            <div class="relative mx-auto aspect-square w-full max-w-md overflow-hidden rounded-3xl border border-orange-100 bg-orange-50 shadow-inner"><x-pet-image :path="$product->thumbnail" :alt="$product->name" type="product" class="h-full w-full" /><span class="absolute left-4 top-4 rounded-full bg-white/95 px-3 py-1.5 text-xs font-black text-orange-700 shadow-sm ring-1 ring-orange-100">Chính hãng PetStation</span></div>
            <div class="mt-4 flex flex-wrap gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-orange-50 px-3 py-1.5 text-sm font-bold text-orange-700 ring-1 ring-inset ring-orange-200"><span aria-hidden="true">🐾</span>{{ $speciesLabels[$product->target_species] ?? 'Mọi loài' }}</span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1.5 text-sm font-bold text-amber-700 ring-1 ring-inset ring-amber-200"><span aria-hidden="true">◷</span>{{ $ageLabels[$product->target_age] ?? 'Mọi độ tuổi' }}</span>
                @if($product->care_tag)<span class="inline-flex items-center gap-1.5 rounded-full bg-teal-50 px-3 py-1.5 text-sm font-bold text-teal-700 ring-1 ring-inset ring-teal-200"><span aria-hidden="true">♥</span>{{ $careLabels[$product->care_tag] ?? $product->care_tag }}</span>@endif
            </div>
        </div>

        <div class="flex flex-col">
            <p class="text-sm font-black uppercase tracking-[0.14em] text-teal-700">{{ $product->category->name }}</p>
            <h1 class="mt-3 text-3xl font-black leading-tight tracking-tight text-stone-900 md:text-4xl">{{ $product->name }}</h1>
            <div class="mt-4 flex flex-wrap items-center gap-3 text-sm"><x-rating-stars :value="$product->approved_reviews_avg_rating" :count="$product->approved_reviews_count" size="md" />@if($product->approved_reviews_count > 0)<span class="rounded-lg bg-amber-50 px-2.5 py-1 font-black text-amber-700">{{ number_format((float) $product->approved_reviews_avg_rating, 1, ',', '.') }}/5</span>@endif<a href="#thong-tin-chi-tiet" class="font-semibold text-stone-500 hover:text-orange-600">{{ $product->approved_reviews_count > 0 ? $product->approved_reviews_count.' đánh giá đã duyệt' : 'Chưa có đánh giá' }}</a></div>

            <template x-if="selected"><div>
                <div class="mt-7 rounded-2xl bg-gradient-to-r from-orange-50 to-amber-50 p-4">
                    <p class="mb-1 text-xs font-bold uppercase tracking-wide text-stone-500">Đơn giá</p>
                    <div class="flex flex-wrap items-baseline gap-3"><span class="text-3xl font-black text-orange-600 md:text-4xl" x-text="money(unitPrice)"></span><span x-show="selected.sale_price !== null && selected.price > selected.sale_price" class="text-lg text-stone-400 line-through" x-text="money(originalUnitPrice)"></span><span x-show="discount(selected)" class="rounded-full bg-orange-500 px-2.5 py-1 text-xs font-black text-white" x-text="'-' + discount(selected) + '%' "></span></div>
                    <p class="mt-1 text-xs font-medium text-stone-500">Giá đã bao gồm VAT • Đổi trả theo chính sách PetStation</p>
                </div>

                <div class="mt-7"><div class="flex items-center justify-between"><p class="text-sm font-black text-stone-800">Chọn biến thể</p><span class="text-xs text-stone-400">Chọn quy cách phù hợp</span></div><div class="mt-3 flex flex-wrap gap-2">
                    <template x-for="(variant, index) in variants" :key="variant.id"><button type="button" @click="choose(index)" :disabled="variant.stock === 0" class="relative overflow-hidden rounded-full border px-4 py-2.5 text-sm font-bold transition" :class="variant.stock === 0 ? 'cursor-not-allowed border-stone-200 bg-stone-100 text-stone-400 line-through opacity-70 after:absolute after:left-1/2 after:top-1/2 after:h-px after:w-[120%] after:-translate-x-1/2 after:-translate-y-1/2 after:-rotate-12 after:bg-stone-400' : selectedIndex === index ? 'border-orange-500 bg-orange-50 text-orange-700 ring-2 ring-orange-100' : 'border-stone-200 bg-white text-stone-700 hover:border-orange-300'" :aria-pressed="selectedIndex === index" :title="variant.stock === 0 ? 'Biến thể đã hết hàng' : variant.name"><span x-text="variant.name"></span><span x-show="variant.stock === 0" class="ml-1 text-[10px] no-underline">(Hết)</span></button></template>
                </div></div>

                <dl class="mt-5 grid grid-cols-2 gap-3 rounded-2xl border border-stone-100 bg-stone-50 p-4 text-sm"><div><dt class="text-stone-500">Mã SKU</dt><dd class="mt-1 font-black text-stone-800" x-text="selected.sku"></dd></div><div><dt class="text-stone-500">Tình trạng</dt><dd class="mt-1 font-black" :class="selected.stock > 0 ? 'text-teal-600' : 'text-red-600'" x-text="selected.stock > 0 ? 'Còn ' + selected.stock + ' sản phẩm' : 'Tạm hết hàng'"></dd></div></dl>

                <div class="mt-6 flex items-center justify-between gap-4 rounded-2xl border border-orange-200 bg-orange-50/70 px-4 py-3" aria-live="polite">
                    <div><p class="text-xs font-bold uppercase tracking-wide text-stone-500">Tổng tạm tính</p><p class="mt-0.5 text-2xl font-black text-orange-600" x-text="money(subtotal)"></p></div>
                    <div x-show="savings > 0" class="text-right"><p class="text-xs font-semibold text-stone-500">Tiết kiệm</p><p class="font-black text-teal-700" x-text="money(savings)"></p></div>
                </div>

                <form action="{{ route('cart.add') }}" method="POST" class="mt-4" @submit="normalizeQuantity()">@csrf<input type="hidden" name="product_variant_id" :value="selected.id"><div class="flex flex-col gap-3 sm:flex-row">
                    <div class="flex h-14 items-center justify-between rounded-xl border border-stone-200 bg-white p-1 sm:w-36"><button type="button" @click="decrease()" :disabled="selected.stock === 0 || quantity <= 1" class="grid h-11 w-11 place-items-center rounded-lg text-xl font-bold text-stone-600 transition hover:bg-stone-100 disabled:cursor-not-allowed disabled:opacity-30" aria-label="Giảm số lượng">−</button><input type="number" name="quantity" x-model.number="quantity" @input="normalizeQuantity()" @change="normalizeQuantity()" @blur="normalizeQuantity()" min="1" :max="Math.max(1, selected.stock)" :disabled="selected.stock === 0" inputmode="numeric" class="w-10 border-0 bg-transparent p-0 text-center font-black focus:ring-0"><button type="button" @click="increase()" :disabled="selected.stock === 0 || quantity >= selected.stock" class="grid h-11 w-11 place-items-center rounded-lg text-xl font-bold text-stone-600 transition hover:bg-stone-100 disabled:cursor-not-allowed disabled:opacity-30" aria-label="Tăng số lượng">+</button></div>
                    <button type="submit" :disabled="selected.stock === 0" class="flex h-14 flex-1 items-center justify-center gap-2 rounded-xl border-2 border-orange-500 bg-white px-5 font-black text-orange-600 transition hover:bg-orange-50 disabled:cursor-not-allowed disabled:border-stone-200 disabled:bg-stone-100 disabled:text-stone-400"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 4h2l2 12h10l2-8H6M9 21h.01M17 21h.01" stroke-linecap="round" stroke-linejoin="round"/></svg><span x-text="selected.stock > 0 ? 'Thêm vào giỏ' : 'Hết hàng'"></span></button>
                    <button type="submit" name="buy_now" value="1" :disabled="selected.stock === 0" class="flex h-14 flex-1 items-center justify-center gap-2 rounded-xl bg-orange-500 px-5 font-black text-white shadow-md shadow-orange-200 transition hover:bg-orange-600 hover:shadow-lg disabled:cursor-not-allowed disabled:bg-stone-300 disabled:shadow-none"><span>⚡</span><span x-text="selected.stock > 0 ? 'Mua ngay' : 'Biến thể này đã hết hàng'"></span></button>
                </div></form>
                <div class="mt-5 grid grid-cols-3 gap-2 border-t border-stone-100 pt-5 text-center text-xs font-semibold text-stone-500"><div><span class="mb-1 block text-lg" aria-hidden="true">✓</span>Hàng chính hãng</div><div><span class="mb-1 block text-lg" aria-hidden="true">↺</span>Đổi trả dễ dàng</div><div><span class="mb-1 block text-lg" aria-hidden="true">⚡</span>Giao hàng nhanh</div></div>
            </div></template>
            <div x-show="!selected" class="mt-6 rounded-xl bg-amber-50 p-4 text-sm text-amber-800">Sản phẩm đang được cập nhật biến thể và tồn kho.</div>
        </div>
    </section>

    <section id="thong-tin-chi-tiet" class="mt-9 overflow-hidden rounded-3xl border border-stone-200/80 bg-white shadow-sm" x-data="{ tab: 'description' }">
        <div class="flex overflow-x-auto border-b border-stone-200 px-4 sm:px-7"><button type="button" @click="tab = 'description'" class="relative shrink-0 whitespace-nowrap px-4 py-5 text-sm font-black transition sm:text-base" :class="tab === 'description' ? 'text-orange-600 after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:bg-orange-500' : 'text-stone-500 hover:text-stone-800'">Mô tả chi tiết sản phẩm</button><button type="button" @click="tab = 'reviews'" class="relative shrink-0 whitespace-nowrap px-4 py-5 text-sm font-black transition sm:text-base" :class="tab === 'reviews' ? 'text-orange-600 after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:bg-orange-500' : 'text-stone-500 hover:text-stone-800'">Đánh giá từ khách hàng <span class="ml-1 rounded-full bg-stone-100 px-2 py-0.5 text-xs">{{ $product->approved_reviews_count }}</span></button></div>
        <div x-show="tab === 'description'" x-transition.opacity class="p-6 sm:p-8"><h2 class="text-xl font-black text-stone-900">Thông tin về {{ $product->name }}</h2><div class="mt-4 max-w-4xl whitespace-pre-line text-base leading-8 text-stone-600">{{ $product->description ?: 'Thông tin chi tiết đang được PetStation cập nhật.' }}</div></div>
        <div x-cloak x-show="tab === 'reviews'" x-transition.opacity class="p-6 sm:p-8">
            <div class="grid gap-8 lg:grid-cols-[320px_minmax(0,1fr)]">
                <div><div class="rounded-2xl bg-amber-50 p-5 text-center">@if($product->approved_reviews_count > 0)<p class="text-5xl font-black text-stone-900">{{ number_format((float) $product->approved_reviews_avg_rating, 1, ',', '.') }}</p><x-rating-stars class="mt-2 justify-center" :value="$product->approved_reviews_avg_rating" :count="$product->approved_reviews_count" size="lg" /><p class="mt-2 text-sm text-stone-500">Dựa trên {{ $product->approved_reviews_count }} đánh giá đã duyệt</p>@else<p class="text-lg font-black text-stone-900">Chưa có đánh giá</p><x-rating-stars class="mt-3 justify-center" :value="0" :count="0" size="lg" /><p class="mt-2 text-sm text-stone-500">Hãy là khách hàng đầu tiên chia sẻ trải nghiệm.</p>@endif</div><div class="mt-5 space-y-2.5">@foreach(range(5, 1) as $star)@php $count = $ratingCounts[$star] ?? 0; $percentage = $product->approved_reviews_count > 0 ? round($count / $reviewTotal * 100) : 0; @endphp<div class="grid grid-cols-[42px_1fr_38px] items-center gap-2 text-xs"><span class="font-bold text-stone-600">{{ $star }} ★</span><div class="h-2 overflow-hidden rounded-full bg-stone-100"><div class="h-full rounded-full bg-amber-400" style="width: {{ $percentage }}%"></div></div><span class="text-right text-stone-400">{{ $percentage }}%</span></div>@endforeach</div></div>
                <div class="divide-y divide-stone-100">@forelse($product->reviews as $review)<article class="py-5 first:pt-0 last:pb-0"><div class="flex flex-wrap items-center justify-between gap-2"><div><p class="font-black text-stone-800">{{ $review->user->name }}</p><span class="mt-1 inline-flex rounded-full bg-teal-50 px-2 py-0.5 text-[11px] font-bold text-teal-700">✓ Khách hàng đã mua</span></div><div class="text-right"><p class="text-sm tracking-wider text-amber-400">{{ str_repeat('★', $review->rating) }}<span class="text-stone-200">{{ str_repeat('★', 5 - $review->rating) }}</span></p><p class="mt-1 text-xs text-stone-400">{{ $review->created_at->format('d/m/Y') }}</p></div></div><p class="mt-3 text-sm leading-6 text-stone-600">{{ $review->comment ?: 'Khách hàng đã đánh giá sản phẩm.' }}</p></article>@empty<x-empty-state icon="⭐" title="Chưa có đánh giá nào" description="Sau khi mua và nhận hàng, bạn có thể quay lại chia sẻ trải nghiệm về sản phẩm." :href="route('shop.index')" action="Tiếp tục mua sắm" compact />@endforelse</div>
            </div>
        </div>
    </section>

    <section class="mt-12">
        <div class="flex items-end justify-between gap-4"><div><p class="text-sm font-black uppercase tracking-[0.14em] text-teal-700">Có thể bạn sẽ thích</p><h2 class="mt-1 text-2xl font-black text-stone-900 md:text-3xl">Sản phẩm cùng danh mục</h2></div><a href="{{ route('shop.index', ['category' => $product->category->slug]) }}" class="shrink-0 text-sm font-black text-orange-600 hover:underline">Xem tất cả</a></div>
        <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @forelse($relatedProducts as $related)
                @php
                    $relatedPrices = $related->variants->map(fn ($item) => (float) ($item->sale_price ?? $item->price));
                    $relatedMin = $relatedPrices->min(); $relatedMax = $relatedPrices->max();
                    $relatedSale = $related->variants->first(fn ($item) => $item->sale_price !== null && (float) $item->price > (float) $item->sale_price);
                    $relatedDiscount = $relatedSale ? (int) round((1 - ((float) $relatedSale->sale_price / (float) $relatedSale->price)) * 100) : null;
                @endphp
                <article class="group overflow-hidden rounded-2xl border border-stone-200/80 bg-white shadow-sm transition-all hover:-translate-y-1 hover:shadow-lg"><a href="{{ route('shop.show', $related->slug) }}" class="relative block aspect-square overflow-hidden"><x-pet-image :path="$related->thumbnail" :alt="$related->name" type="product" class="h-full w-full" />@if($relatedDiscount)<span class="absolute left-3 top-3 rounded-full bg-orange-500 px-2.5 py-1 text-xs font-black text-white">-{{ $relatedDiscount }}%</span>@endif</a><div class="p-4"><span class="text-xs font-bold text-teal-700">{{ $speciesLabels[$related->target_species] ?? 'Mọi loài' }}</span><h3 class="mt-1 min-h-12 line-clamp-2 font-black leading-6 text-stone-900 group-hover:text-orange-600"><a href="{{ route('shop.show', $related->slug) }}">{{ $related->name }}</a></h3><div class="mt-2 flex items-center gap-1 text-xs"><x-rating-stars :value="$related->approved_reviews_avg_rating" :count="$related->approved_reviews_count" size="xs" /><span class="font-bold">{{ ($related->approved_reviews_count ?? 0) > 0 ? number_format((float) $related->approved_reviews_avg_rating, 1, ',', '.') : 'Mới' }}</span><span class="text-stone-400">({{ $related->approved_reviews_count ?? 0 }})</span></div><p class="mt-3 font-black text-orange-600">@if($relatedMin !== null){{ $relatedMin !== $relatedMax ? number_format($relatedMin, 0, ',', '.').'₫ – '.number_format($relatedMax, 0, ',', '.').'₫' : number_format($relatedMin, 0, ',', '.').'₫' }}@else Đang cập nhật @endif</p></div></article>
            @empty<x-empty-state icon="🛍️" title="Chưa có sản phẩm liên quan" description="Khám phá thêm các sản phẩm khác đang có tại PetStation." :href="route('shop.index')" action="Khám phá cửa hàng" compact class="col-span-full w-full rounded-2xl border border-dashed border-stone-300 bg-white" />@endforelse
        </div>
    </section>
</div>
@endsection
