@extends('layouts.client')

@php
    $selectedCategory = isset($currentCategory) ? $currentCategory : null;
@endphp
@section('title', $selectedCategory ? $selectedCategory->name . ' | PetStation' : 'Cửa hàng phụ kiện thú cưng | PetStation')
@section('meta_description', $selectedCategory ? 'Mua sắm ' . $selectedCategory->name . ' chính hãng, chọn lọc theo loài, độ tuổi và nhu cầu chăm sóc cho thú cưng tại PetStation.' : 'Khám phá thức ăn, sản phẩm chăm sóc và phụ kiện phù hợp cho chó mèo tại PetStation.')
@section('canonical_url', $selectedCategory ? route('shop.index', ['category' => $selectedCategory->slug]) : route('shop.index'))

@section('content')
@php
    $speciesLabels = ['all' => 'Mọi loài', 'dog' => 'Chó', 'cat' => 'Mèo'];
    $ageLabels = ['junior' => 'Bé nhỏ', 'adult' => 'Trưởng thành', 'senior' => 'Cao tuổi'];
    $careLabels = ['nutrition' => 'Dinh dưỡng', 'hair_care' => 'Da & lông', 'flea_control' => 'Kiểm soát ve rận', 'toy_accessory' => 'Đồ chơi & phụ kiện'];
    $allCategories = $categories->flatMap(fn ($category) => collect([$category])->concat($category->children));
    $categoryLabelsBySlug = $allCategories->pluck('name', 'slug');
    $categoryLabelsById = $allCategories->pluck('name', 'id');
    $categoryFilter = $filters['category'] ?? null;
    $activeCategoryName = $selectedCategory?->name
        ?? (filled($categoryFilter) ? ($categoryLabelsBySlug[$categoryFilter] ?? $categoryLabelsById[$categoryFilter] ?? 'Danh mục đã chọn') : null);
    $activeFilters = collect([
        'q' => filled($filters['q'] ?? null) ? 'Từ khóa: “'.($filters['q'] ?? '').'”' : null,
        'category' => $activeCategoryName,
        'species' => filled($filters['species'] ?? null) && ($filters['species'] ?? 'all') !== 'all' ? ($speciesLabels[$filters['species']] ?? null) : null,
        'age' => filled($filters['age'] ?? null) ? ($ageLabels[$filters['age']] ?? null) : null,
        'care_tag' => filled($filters['care_tag'] ?? null) ? ($careLabels[$filters['care_tag']] ?? null) : null,
        'min_price' => isset($filters['min_price']) ? 'Từ '.number_format((float) $filters['min_price'], 0, ',', '.').'₫' : null,
        'max_price' => isset($filters['max_price']) ? 'Đến '.number_format((float) $filters['max_price'], 0, ',', '.').'₫' : null,
    ])->filter();
    $bannerProduct = $products->first(fn ($product) => filled($product->thumbnail));
@endphp

<section class="relative z-30 overflow-hidden bg-gradient-to-br from-orange-700 via-orange-600 to-amber-500 text-white">
    <div class="absolute -left-16 -top-24 h-64 w-64 rounded-full bg-amber-200/15 blur-2xl"></div>
    <div class="absolute -bottom-24 right-1/3 h-56 w-56 rounded-full bg-teal-700/20 blur-2xl"></div>
    <div class="relative mx-auto grid max-w-7xl grid-cols-[minmax(0,1fr)_7.5rem] items-center gap-4 px-4 py-9 sm:grid-cols-[minmax(0,1fr)_11rem] sm:px-6 sm:py-11 lg:grid-cols-[minmax(0,1fr)_14rem] lg:px-8 lg:py-12">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-orange-100 sm:text-sm">Cửa hàng PetStation</p>
            <h1 class="mt-2 max-w-3xl text-3xl font-black tracking-tight sm:text-4xl md:text-5xl">Chọn đúng món, chăm bé đúng cách</h1>
            <p class="mt-3 max-w-2xl text-sm leading-6 text-orange-50 sm:mt-4 sm:text-base sm:leading-7">Gợi ý thân thiện theo độ tuổi, nhu cầu và người bạn bốn chân trong gia đình.</p>
        </div>
        <div class="relative aspect-square overflow-hidden rounded-[1.75rem] border border-white/30 bg-gradient-to-br from-amber-50 to-orange-100 shadow-2xl shadow-orange-950/20">
            <x-pet-image :path="$bannerProduct?->thumbnail" :alt="$bannerProduct?->name ?? 'Sản phẩm PetStation được tuyển chọn'" type="product" fit="contain" :priority="true" class="h-full min-h-0 w-full" />
            @if($bannerProduct)<span class="absolute inset-x-2 bottom-2 line-clamp-1 rounded-xl bg-slate-950/75 px-2 py-1.5 text-center text-[10px] font-bold text-white backdrop-blur sm:inset-x-3 sm:bottom-3 sm:px-3 sm:py-2 sm:text-xs">{{ $bannerProduct->name }}</span>@endif
        </div>
    </div>
</section>

<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8" x-data="{ filtersOpen: false }">
    @if($activePet)
        <section class="relative mb-8 overflow-hidden rounded-3xl border {{ $isRecommended ? 'border-teal-300 bg-gradient-to-r from-teal-50 to-emerald-50' : 'border-orange-200 bg-gradient-to-r from-orange-50 to-amber-50' }} p-5 shadow-sm sm:p-6">
            <div class="absolute -right-10 -top-10 h-36 w-36 rounded-full {{ $isRecommended ? 'bg-teal-200/30' : 'bg-orange-200/30' }}"></div>
            <form method="GET" action="{{ route('shop.index') }}" class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-4">
                    <div class="grid h-16 w-16 shrink-0 place-items-center rounded-2xl bg-white text-3xl shadow-sm ring-1 ring-stone-200/70" aria-hidden="true">{{ $activePet->species === 'cat' ? '🐱' : '🐶' }}</div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2"><p class="text-lg font-black text-stone-900">Góc mua sắm của bé {{ $activePet->name }}</p><span class="rounded-full bg-white/80 px-2.5 py-1 text-xs font-bold text-teal-700 ring-1 ring-teal-200">Đang đồng hành</span></div>
                        <p class="mt-1 text-sm text-stone-600">{{ $activePet->breed ?: ($activePet->species === 'cat' ? 'Mèo cưng' : 'Chó cưng') }}<span class="mx-1.5 text-stone-300">•</span>{{ $activePet->age_months !== null ? $activePet->age_months.' tháng' : 'Chưa cập nhật tuổi' }}<span class="mx-1.5 text-stone-300">•</span>{{ number_format((float) $activePet->weight_kg, 1, ',', '.') }} kg</p>
                        @if($prioritizeHairCare)<p class="mt-1 text-xs font-semibold text-teal-700">Đang ưu tiên thêm sản phẩm chăm sóc da và lông theo hồ sơ sức khỏe.</p>@endif
                    </div>
                </div>
                @foreach(request()->except(['recommended', 'page', 'species', 'age']) as $key => $value)@if(is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif @endforeach
                <input type="hidden" name="recommended" value="{{ $isRecommended ? 0 : 1 }}">
                <button type="submit" class="group flex shrink-0 items-center justify-between gap-3 rounded-2xl bg-white px-4 py-3 text-left shadow-sm ring-1 ring-stone-200 transition hover:shadow-md" aria-pressed="{{ $isRecommended ? 'true' : 'false' }}"><span class="text-sm font-bold text-stone-800">✨ Gợi ý riêng cho bé {{ $activePet->name }}</span><span class="relative h-7 w-12 shrink-0 rounded-full transition {{ $isRecommended ? 'bg-teal-500' : 'bg-stone-300' }}" aria-hidden="true"><span class="absolute top-1 h-5 w-5 rounded-full bg-white shadow transition-all {{ $isRecommended ? 'left-6' : 'left-1' }}"></span></span></button>
            </form>
        </section>
    @else
        <section class="mb-8 flex flex-col gap-4 rounded-3xl border border-dashed border-orange-300 bg-gradient-to-r from-orange-50 to-amber-50 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div class="flex items-center gap-4"><div class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-white text-2xl shadow-sm">🐾</div><div><h2 class="font-black text-stone-900">Nhận gợi ý vừa vặn cho bé nhà bạn</h2><p class="mt-1 text-sm text-stone-600">Tạo hồ sơ thú cưng để PetStation lọc sản phẩm theo loài, độ tuổi và nhu cầu chăm sóc.</p></div></div>
            @auth<a href="{{ route('my-pets.create') }}" class="shrink-0 rounded-xl bg-orange-500 px-5 py-3 text-center text-sm font-bold text-white shadow-sm transition hover:bg-orange-600">Tạo hồ sơ cho bé</a>@else<a href="{{ route('login') }}" class="shrink-0 rounded-xl bg-orange-500 px-5 py-3 text-center text-sm font-bold text-white shadow-sm transition hover:bg-orange-600">Đăng nhập để bắt đầu</a>@endauth
        </section>
    @endif

    @if($isRecommended || $activeFilters->isNotEmpty())
        <div class="mb-5 flex flex-wrap items-center gap-2"><span class="mr-1 text-sm font-bold text-stone-700">Đang lọc:</span>
            @if($isRecommended)<a href="{{ route('shop.index', request()->except(['recommended', 'species', 'age', 'page'])) }}" class="inline-flex items-center gap-2 rounded-full bg-teal-50 px-3 py-1.5 text-sm font-semibold text-teal-700 ring-1 ring-inset ring-teal-200 hover:bg-teal-100">Gợi ý cho {{ $activePet->name }} <span aria-hidden="true">×</span></a>@endif
            @foreach($activeFilters as $key => $label)@php $removeKeys = in_array($key, ['species', 'age'], true) && $isRecommended ? [$key, 'recommended', 'page'] : [$key, 'page']; @endphp<a href="{{ route('shop.index', request()->except($removeKeys)) }}" class="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1.5 text-sm font-semibold text-stone-700 shadow-sm ring-1 ring-inset ring-stone-200 hover:bg-orange-50 hover:text-orange-700 hover:ring-orange-200">{{ $label }} <span class="text-stone-400" aria-hidden="true">×</span></a>@endforeach
            <a href="{{ route('shop.index') }}" class="ml-1 text-sm font-bold text-orange-600 hover:text-orange-700 hover:underline">Xóa tất cả</a>
        </div>
    @endif

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 lg:hidden">
        <div class="flex items-center gap-3">
            <button type="button" @click="filtersOpen = true" class="inline-flex items-center gap-2 rounded-xl bg-stone-900 px-4 py-2.5 text-sm font-bold text-white shadow-sm"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M7 12h10M10 18h4" stroke-linecap="round"/></svg>Bộ lọc @if($activeFilters->isNotEmpty())<span class="grid h-5 min-w-5 place-items-center rounded-full bg-orange-500 px-1 text-xs">{{ $activeFilters->count() }}</span>@endif</button>
            <span class="text-sm text-stone-500"><b class="text-stone-900">{{ $products->total() }}</b> sản phẩm</span>
        </div>
        <form method="GET" action="{{ route('shop.index') }}" class="flex items-center gap-2">
            @foreach(request()->except(['sort', 'page']) as $key => $value)@if(is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif @endforeach
            <label for="sort-mobile" class="sr-only">Sắp xếp sản phẩm</label>
            <select id="sort-mobile" name="sort" onchange="this.form.submit()" class="rounded-xl border-stone-200 bg-white py-2 text-sm font-semibold text-stone-700 focus:border-orange-500 focus:ring-orange-500">
                <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>Mới nhất</option>
                <option value="price_asc" @selected(($filters['sort'] ?? '') === 'price_asc')>Giá tăng dần</option>
                <option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>Giá giảm dần</option>
                <option value="rating" @selected(($filters['sort'] ?? '') === 'rating')>Đánh giá cao nhất</option>
            </select>
        </form>
    </div>
    <div x-cloak x-show="filtersOpen" x-transition.opacity class="fixed inset-0 z-40 bg-stone-950/50 backdrop-blur-sm lg:hidden" @click="filtersOpen = false" @keydown.escape.window="filtersOpen = false"></div>

    <div class="grid gap-7 lg:grid-cols-[288px_minmax(0,1fr)]">
        <aside class="fixed inset-y-0 left-0 z-50 w-[min(88vw,340px)] -translate-x-full overflow-y-auto bg-stone-50 p-4 shadow-2xl transition-transform duration-300 lg:sticky lg:top-24 lg:z-auto lg:block lg:h-fit lg:w-auto lg:translate-x-0 lg:overflow-visible lg:bg-transparent lg:p-0 lg:shadow-none" :class="filtersOpen ? 'translate-x-0' : '-translate-x-full'">
            <div class="mb-3 flex items-center justify-between lg:hidden"><p class="text-lg font-black">Lọc sản phẩm</p><button type="button" @click="filtersOpen = false" class="grid h-10 w-10 place-items-center rounded-full bg-white text-xl shadow-sm" aria-label="Đóng bộ lọc">×</button></div>
            <form method="GET" action="{{ route('shop.index') }}" class="space-y-0 overflow-hidden rounded-2xl border border-stone-200/80 bg-white shadow-sm">
                @if($isRecommended)<input type="hidden" name="recommended" value="1">@endif
                <div class="border-b border-stone-100 p-5"><div class="flex items-center justify-between"><h2 class="font-black text-stone-900">Bộ lọc sản phẩm</h2><a href="{{ route('shop.index') }}" class="text-xs font-bold text-orange-600 hover:underline">Đặt lại</a></div><label for="q" class="sr-only">Từ khóa</label><div class="relative mt-4"><svg class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg><input id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Tìm sản phẩm..." class="w-full rounded-xl border-stone-200 py-2.5 pl-9 text-sm focus:border-orange-500 focus:ring-orange-500"></div></div>
                <div class="border-b border-stone-100 p-5" x-data="{ open: true }"><button type="button" @click="open = !open" class="flex w-full items-center justify-between text-sm font-black text-stone-800">Danh mục <span class="text-stone-400 transition" :class="open && 'rotate-180'">⌄</span></button><div x-show="open" class="mt-3"><select id="category" name="category" class="w-full rounded-xl border-stone-200 text-sm focus:border-orange-500 focus:ring-orange-500"><option value="">Tất cả danh mục</option>@foreach($categories as $category)<option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug || (string) ($filters['category'] ?? '') === (string) $category->id || $selectedCategory?->id === $category->id)>{{ $category->name }}</option>@foreach($category->children as $child)<option value="{{ $child->slug }}" @selected(($filters['category'] ?? '') === $child->slug || (string) ($filters['category'] ?? '') === (string) $child->id || $selectedCategory?->id === $child->id)>— {{ $child->name }}</option>@endforeach @endforeach</select></div></div>
                <div class="border-b border-stone-100 p-5" x-data="{ open: true }"><button type="button" @click="open = !open" class="flex w-full items-center justify-between text-sm font-black text-stone-800">Loài <span class="text-stone-400 transition" :class="open && 'rotate-180'">⌄</span></button><div x-show="open" class="mt-3 grid grid-cols-3 gap-2 text-sm">@foreach(['all' => 'Tất cả', 'dog' => 'Chó', 'cat' => 'Mèo'] as $value => $label)<label class="cursor-pointer"><input class="peer sr-only" type="radio" name="species" value="{{ $value }}" @checked(($filters['species'] ?? 'all') === $value)><span class="block rounded-xl border border-stone-200 py-2 text-center font-semibold transition peer-checked:border-orange-500 peer-checked:bg-orange-50 peer-checked:text-orange-700">{{ $label }}</span></label>@endforeach</div></div>
                <div class="border-b border-stone-100 p-5" x-data="{ open: true }"><button type="button" @click="open = !open" class="flex w-full items-center justify-between text-sm font-black text-stone-800">Độ tuổi <span class="text-stone-400 transition" :class="open && 'rotate-180'">⌄</span></button><div x-show="open" class="mt-3 space-y-2">@foreach(['' => 'Mọi độ tuổi', 'junior' => 'Bé nhỏ (dưới 12 tháng)', 'adult' => 'Trưởng thành', 'senior' => 'Cao tuổi'] as $value => $label)<label class="flex cursor-pointer items-center gap-3 text-sm text-stone-600"><input type="radio" name="age" value="{{ $value }}" class="border-stone-300 text-orange-500 focus:ring-orange-500" @checked(($filters['age'] ?? '') === $value)><span>{{ $label }}</span></label>@endforeach</div></div>
                <div class="border-b border-stone-100 p-5" x-data="{ open: true }"><button type="button" @click="open = !open" class="flex w-full items-center justify-between text-sm font-black text-stone-800">Nhu cầu chăm sóc <span class="text-stone-400 transition" :class="open && 'rotate-180'">⌄</span></button><div x-show="open" class="mt-3"><select id="care_tag" name="care_tag" class="w-full rounded-xl border-stone-200 text-sm focus:border-orange-500 focus:ring-orange-500"><option value="">Tất cả nhu cầu</option>@foreach($careLabels as $value => $label)<option value="{{ $value }}" @selected(($filters['care_tag'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div></div>
                <div class="p-5" x-data="{ open: true }"><button type="button" @click="open = !open" class="flex w-full items-center justify-between text-sm font-black text-stone-800">Khoảng giá <span class="text-stone-400 transition" :class="open && 'rotate-180'">⌄</span></button><div x-show="open" class="mt-3"><div class="grid grid-cols-2 gap-2"><input type="number" min="0" step="1000" name="min_price" value="{{ $filters['min_price'] ?? '' }}" placeholder="Từ" class="w-full rounded-xl border-stone-200 text-sm focus:border-orange-500 focus:ring-orange-500"><input type="number" min="0" step="1000" name="max_price" value="{{ $filters['max_price'] ?? '' }}" placeholder="Đến" class="w-full rounded-xl border-stone-200 text-sm focus:border-orange-500 focus:ring-orange-500"></div><p class="mt-2 text-xs text-stone-400">Nhập giá theo đơn vị đồng (₫)</p>@error('max_price')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div></div>
                <div class="border-t border-stone-100 p-4"><button class="w-full rounded-xl bg-orange-500 py-3 text-sm font-black text-white shadow-sm transition hover:bg-orange-600">Áp dụng bộ lọc</button></div>
            </form>
        </aside>

        <div class="min-w-0">
            <div class="mb-5 hidden items-center justify-between gap-3 lg:flex"><p class="text-sm text-stone-600">Tìm thấy <b class="text-stone-900">{{ $products->total() }}</b> sản phẩm phù hợp</p><form method="GET" action="{{ route('shop.index') }}" class="flex items-center gap-2">@foreach(request()->except(['sort', 'page']) as $key => $value)@if(is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif @endforeach<label for="sort" class="text-sm text-stone-500">Sắp xếp:</label><select id="sort" name="sort" onchange="this.form.submit()" class="rounded-xl border-stone-200 py-2 text-sm font-semibold focus:border-orange-500 focus:ring-orange-500"><option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>Mới nhất</option><option value="price_asc" @selected(($filters['sort'] ?? '') === 'price_asc')>Giá tăng dần</option><option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>Giá giảm dần</option><option value="rating" @selected(($filters['sort'] ?? '') === 'rating')>Đánh giá cao nhất</option></select></form></div>
            @if($products->isEmpty())
                <x-empty-state title="Chưa tìm thấy sản phẩm phù hợp" description="Bạn thử nới rộng khoảng giá hoặc bỏ bớt một tiêu chí nhé." :href="route('shop.index')" action="Đặt lại bộ lọc" class="rounded-3xl border-2 border-dashed border-stone-300 bg-white" />
            @else
                <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach($products as $product)
                        @php
                            $pricedVariants = $product->variants->filter(fn ($item) => $item->price !== null);
                            $minPrice = $pricedVariants->min(fn ($item) => (float) ($item->sale_price ?? $item->price));
                            $maxPrice = $pricedVariants->max(fn ($item) => (float) ($item->sale_price ?? $item->price));
                            $bestSaleVariant = $pricedVariants->filter(fn ($item) => $item->sale_price !== null && (float) $item->price > (float) $item->sale_price)->sortBy('sale_price')->first();
                            $discount = $bestSaleVariant ? (int) round((1 - ((float) $bestSaleVariant->sale_price / (float) $bestSaleVariant->price)) * 100) : null;
                        @endphp
                        <article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-stone-200/80 bg-white shadow-sm transition-all hover:-translate-y-1 hover:shadow-lg">
                            <a href="{{ route('shop.show', $product->slug) }}" class="relative block aspect-square overflow-hidden bg-stone-50"><x-pet-image :path="$product->thumbnail" :alt="$product->name" type="product" class="h-full w-full" /><div class="absolute left-3 top-3 flex flex-col items-start gap-2">@if($discount)<span class="rounded-full bg-orange-500 px-2.5 py-1 text-xs font-black text-white shadow-sm">-{{ $discount }}%</span>@endif<span class="rounded-full bg-white/95 px-2.5 py-1 text-xs font-bold text-stone-700 shadow-sm ring-1 ring-stone-200/70">{{ $speciesLabels[$product->target_species] ?? 'Mọi loài' }}</span></div></a>
                            <div class="flex flex-1 flex-col p-4"><p class="truncate text-xs font-bold uppercase tracking-wide text-teal-700">{{ $product->category->name }}</p><h2 class="mt-2 min-h-12 font-black leading-6 text-stone-900 transition group-hover:text-orange-600"><a class="line-clamp-2" href="{{ route('shop.show', $product->slug) }}">{{ $product->name }}</a></h2><div class="mt-2 flex items-center gap-1.5 text-xs"><x-rating-stars :value="$product->approved_reviews_avg_rating" :count="$product->approved_reviews_count" size="xs" /><span class="font-bold text-stone-700">{{ ($product->approved_reviews_count ?? 0) > 0 ? number_format((float) $product->approved_reviews_avg_rating, 1, ',', '.') : 'Mới' }}</span><span class="text-stone-400">({{ $product->approved_reviews_count ?? 0 }})</span></div>
                                <div class="mt-auto flex items-end justify-between gap-3 pt-4"><div class="min-w-0">@if($minPrice !== null)<p class="font-black text-orange-600 {{ $minPrice !== $maxPrice ? 'text-base' : 'text-lg' }}">{{ $minPrice !== $maxPrice ? number_format($minPrice, 0, ',', '.').'₫ – '.number_format($maxPrice, 0, ',', '.').'₫' : number_format($minPrice, 0, ',', '.').'₫' }}</p>@if($bestSaleVariant)<p class="mt-0.5 text-xs text-stone-400"><span class="line-through">{{ number_format((float) $bestSaleVariant->price, 0, ',', '.') }}₫</span> <span class="ml-1 font-semibold text-teal-600">Giá ưu đãi</span></p>@endif @else<p class="text-sm text-stone-500">Đang cập nhật giá</p>@endif</div><a href="{{ route('shop.show', $product->slug) }}" class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-orange-50 text-orange-600 transition hover:bg-orange-500 hover:text-white" aria-label="Xem {{ $product->name }}"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg></a></div>
                            </div>
                        </article>
                    @endforeach
                </div>
                <div class="mt-9 rounded-2xl border border-stone-200/80 bg-white px-4 py-3 shadow-sm">{{ $products->onEachSide(1)->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
