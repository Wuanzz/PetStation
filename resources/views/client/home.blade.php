@extends('layouts.client')

@section('title', 'PetStation - Hệ sinh thái chăm sóc thú cưng toàn diện')
@section('meta_description', 'PetStation cung cấp thức ăn, phụ kiện chính hãng cho chó mèo và dịch vụ đặt lịch Spa, cắt tỉa tạo kiểu chuyên nghiệp trực tuyến.')
@section('canonical_url', route('home'))
@section('og_type', 'website')
@php
    $homeOgImage = \App\Support\PublicMedia::url($heroSpaService?->image)
        ?? \App\Support\PublicMedia::url($heroProduct?->thumbnail);
@endphp
@if($homeOgImage)
    @section('og_image', $homeOgImage)
@endif

@section('content')
@php
    $heroVariant = $heroProduct?->variants->first(fn ($variant) => (float) $variant->price > 0);
    $heroPrice = $heroVariant ? (float) ($heroVariant->sale_price ?? $heroVariant->price) : null;
@endphp
<section class="relative z-30 overflow-hidden bg-amber-50 bg-gradient-to-br from-amber-50 via-orange-50/70 to-teal-50">
    <div class="absolute -left-24 top-20 h-72 w-72 rounded-full bg-orange-200/30 blur-3xl"></div>
    <div class="absolute -right-24 bottom-0 h-80 w-80 rounded-full bg-teal-200/30 blur-3xl"></div>
    <div class="relative mx-auto grid max-w-7xl items-center gap-10 px-4 py-12 sm:px-6 md:py-16 lg:grid-cols-[.92fr_1.08fr] lg:px-8 lg:py-20">
        <div>
            <span class="inline-flex items-center gap-2 rounded-full border border-orange-200 bg-white/80 px-4 py-2 text-xs font-black uppercase tracking-[0.16em] text-orange-700 shadow-sm"><span class="text-base">🐾</span> Trạm yêu thương cho mọi bé cưng</span>
            <h1 class="mt-6 text-4xl font-black leading-[1.08] tracking-tight text-slate-900 sm:text-5xl lg:text-6xl">Chăm bé khỏe đẹp,<br><span class="bg-gradient-to-r from-orange-600 to-teal-600 bg-clip-text text-transparent">trọn vẹn mỗi ngày.</span></h1>
            <p class="mt-6 max-w-xl text-base leading-7 text-slate-600 sm:text-lg">Từ dinh dưỡng chính hãng, phụ kiện phù hợp đến Spa chuyên nghiệp — PetStation kết nối mọi nhu cầu chăm sóc thú cưng trong một trải nghiệm thân thiện.</p>
            <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                <a href="{{ route('shop.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-orange-500 px-6 py-3.5 text-sm font-black text-white shadow-lg shadow-orange-200 transition hover:-translate-y-0.5 hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-600 focus:ring-offset-2">Khám phá Cửa hàng <span aria-hidden="true">→</span></a>
                <a href="{{ route('spa.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-teal-700 px-6 py-3.5 text-sm font-black text-white shadow-lg shadow-teal-200 transition hover:-translate-y-0.5 hover:bg-teal-800 focus:outline-none focus:ring-2 focus:ring-teal-700 focus:ring-offset-2"><span aria-hidden="true">✂️</span> Đặt lịch Spa ngay</a>
            </div>
            <div class="mt-9 flex flex-wrap gap-x-6 gap-y-3 text-sm font-bold text-slate-700">
                <span class="inline-flex items-center gap-2"><span class="grid h-6 w-6 place-items-center rounded-full bg-orange-100 text-orange-700" aria-hidden="true">✓</span> Chọn theo nhu cầu của bé</span>
                <span class="inline-flex items-center gap-2"><span class="grid h-6 w-6 place-items-center rounded-full bg-teal-100 text-teal-800" aria-hidden="true">✓</span> Đặt Spa theo hồ sơ</span>
            </div>
        </div>

        <div class="mx-auto w-full max-w-xl lg:mx-0">
            <div class="rounded-[2rem] border border-white/90 bg-white/75 p-3 shadow-2xl shadow-orange-200/50 backdrop-blur sm:p-5">
                <div class="overflow-hidden rounded-[1.5rem] bg-gradient-to-br from-amber-100 via-orange-100 to-teal-100">
                    <x-pet-image :path="$heroSpaService?->image" :alt="$heroSpaService?->name ?? 'Trải nghiệm chăm sóc thú cưng PetStation'" type="spa" fit="cover" :priority="true" class="aspect-square min-h-0 w-full" />
                </div>
            </div>

            <div class="mt-4 grid gap-3 sm:grid-cols-3">
                @if($heroSpaService)
                    <div class="rounded-2xl border border-teal-100 bg-white/95 p-4 shadow-lg backdrop-blur">
                        <p class="text-[10px] font-black uppercase tracking-[.16em] text-teal-700">Khoảnh khắc chăm sóc</p>
                        <p class="mt-1 line-clamp-2 text-sm font-black text-slate-900">{{ $heroSpaService->name }}</p>
                        <p class="mt-1 text-xs font-semibold text-slate-500">{{ $heroSpaService->duration_minutes }} phút · theo hồ sơ của bé</p>
                    </div>
                @endif
                @if($heroProduct)
                <div class="rounded-2xl border border-orange-100 bg-white/95 p-4 shadow-lg backdrop-blur">
                    <p class="text-[10px] font-black uppercase tracking-[.16em] text-orange-700">Sản phẩm nổi bật</p>
                    <p class="mt-1 line-clamp-2 text-sm font-black text-slate-900">{{ $heroProduct->name }}</p>
                    @if($heroPrice !== null)<p class="mt-1 text-xs font-semibold text-slate-500">Từ {{ number_format($heroPrice, 0, ',', '.') }}đ</p>@endif
                </div>
                @endif
                <div class="rounded-2xl border border-amber-100 bg-white/95 p-4 shadow-lg backdrop-blur"><p class="text-[10px] font-bold uppercase tracking-wide text-stone-500">Trải nghiệm từ khách hàng</p>@if((int) ($ratingSummary->review_count ?? 0) > 0)<div class="mt-2 flex flex-wrap items-center gap-2"><x-rating-stars :value="$ratingSummary->average_rating" :count="$ratingSummary->review_count" size="xs" /><span class="text-sm font-black text-slate-900">{{ number_format((float) $ratingSummary->average_rating, 1, ',', '.') }}/5</span></div><p class="mt-1 text-[11px] font-semibold text-stone-500">Từ {{ number_format((int) $ratingSummary->review_count, 0, ',', '.') }} đánh giá đã duyệt</p>@else<p class="mt-1 text-sm font-black text-teal-800">Tận tâm trong từng lần chăm sóc</p>@endif</div>
            </div>
        </div>
    </div>
</section>

<div class="mx-auto max-w-7xl space-y-24 px-4 py-20 sm:px-6 lg:px-8">
    <section>
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end"><div><p class="text-xs font-black uppercase tracking-[0.18em] text-orange-600">Mua sắm dễ dàng</p><h2 class="mt-2 text-3xl font-black tracking-tight text-slate-900">Danh mục nổi bật</h2><p class="mt-2 text-slate-500">Chọn nhanh đúng nhóm sản phẩm bé đang cần.</p></div><a href="{{ route('shop.index') }}" class="text-sm font-bold text-orange-600 hover:text-orange-700">Xem tất cả danh mục →</a></div>
        <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-4">
            @forelse($categories as $category)
                <a href="{{ route('shop.index', ['category' => $category->id]) }}" class="group overflow-hidden rounded-2xl border border-stone-200/80 bg-white shadow-sm transition-all hover:-translate-y-1 hover:border-orange-200 hover:shadow-md">
                    <x-pet-image :path="$category->image" :alt="$category->name" type="category" class="aspect-square min-h-0 w-full" />
                    <div class="p-4"><h3 class="font-bold text-slate-900 transition group-hover:text-orange-600">{{ $category->name }}</h3><p class="mt-1 text-xs text-stone-500">{{ (int) $category->products_count }} sản phẩm <span class="float-right text-orange-500">→</span></p></div>
                </a>
            @empty
                <x-empty-state icon="🏷️" title="Danh mục đang được cập nhật" description="PetStation đang sắp xếp thêm các nhóm sản phẩm phù hợp cho bé." :href="route('shop.index')" action="Khám phá cửa hàng" compact class="col-span-full w-full rounded-2xl border border-dashed border-stone-300 bg-white" />
            @endforelse
        </div>
    </section>

    <section>
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end"><div><p class="text-xs font-black uppercase tracking-[0.18em] text-orange-600">Được các boss yêu thích</p><h2 class="mt-2 text-3xl font-black tracking-tight text-slate-900">Sản phẩm nổi bật & khuyến mãi</h2><p class="mt-2 text-slate-500">Sản phẩm chính hãng, chọn lọc kỹ cho từng giai đoạn phát triển.</p></div><a href="{{ route('shop.index', ['sort' => 'rating']) }}" class="text-sm font-bold text-orange-600 hover:text-orange-700">Khám phá cửa hàng →</a></div>
        <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @forelse($products as $product)
                @php
                    $pricedVariants = $product->variants->filter(fn ($variant) => (float) $variant->price > 0);
                    $minimumPrice = $pricedVariants->min(fn ($variant) => (float) ($variant->sale_price ?? $variant->price));
                    $maximumPrice = $pricedVariants->max(fn ($variant) => (float) ($variant->sale_price ?? $variant->price));
                    $saleVariant = $pricedVariants->filter(fn ($variant) => $variant->sale_price && $variant->sale_price < $variant->price)->sortByDesc(fn ($variant) => 1 - ((float) $variant->sale_price / (float) $variant->price))->first();
                    $discount = $saleVariant ? (int) round((1 - ((float) $saleVariant->sale_price / (float) $saleVariant->price)) * 100) : 0;
                    $species = ['dog' => 'Chó', 'cat' => 'Mèo', 'all' => 'Mọi loài'][$product->target_species] ?? 'Mọi loài';
                    $age = ['junior' => 'Nhỏ tuổi', 'adult' => 'Trưởng thành', 'senior' => 'Lớn tuổi', 'all' => 'Mọi độ tuổi'][$product->target_age] ?? 'Mọi độ tuổi';
                    $rating = round((float) ($product->approved_reviews_avg_rating ?? 0), 1);
                @endphp
                <article class="group flex h-full overflow-hidden rounded-2xl border border-stone-200/80 bg-white shadow-sm transition-all hover:-translate-y-1 hover:shadow-md">
                    <a href="{{ route('shop.show', $product->slug) }}" class="flex min-w-0 flex-1 flex-col">
                        <div class="relative"><x-pet-image :path="$product->thumbnail" :alt="$product->name" type="product" class="aspect-square min-h-0 w-full" />@if($discount > 0)<span class="absolute left-3 top-3 rounded-lg bg-orange-600 px-2.5 py-1 text-xs font-black text-white shadow">-{{ $discount }}%</span>@elseif($product->is_featured)<span class="absolute left-3 top-3 rounded-lg bg-teal-600 px-2.5 py-1 text-xs font-black text-white shadow">Nổi bật</span>@endif</div>
                        <div class="flex flex-1 flex-col p-4">
                            <div class="flex flex-wrap gap-1.5"><span class="rounded-full bg-orange-50 px-2 py-1 text-[10px] font-bold text-orange-700">{{ $species }}</span><span class="rounded-full bg-stone-100 px-2 py-1 text-[10px] font-bold text-stone-600">{{ $age }}</span></div>
                            <h3 class="mt-3 line-clamp-2 min-h-12 font-bold leading-6 text-slate-900 transition group-hover:text-orange-600">{{ $product->name }}</h3>
                            <div class="mt-2 flex items-center gap-2 text-xs"><x-rating-stars :value="$rating" :count="$product->approved_reviews_count" size="xs" />@if($product->approved_reviews_count > 0)<span class="text-stone-400">{{ number_format($rating, 1, ',', '.') }} ({{ $product->approved_reviews_count }})</span>@endif</div>
                            <div class="mt-auto pt-4"><p class="text-lg font-black text-orange-600">@if($minimumPrice !== null){{ number_format($minimumPrice, 0, ',', '.') }}đ@if($maximumPrice > $minimumPrice) <span class="text-xs font-semibold text-stone-400">– {{ number_format($maximumPrice, 0, ',', '.') }}đ</span>@endif @else Liên hệ @endif</p>@if($saleVariant)<p class="mt-0.5 text-xs text-stone-400 line-through">{{ number_format($saleVariant->price, 0, ',', '.') }}đ</p>@else<p class="mt-0.5 text-xs font-medium text-stone-400">{{ $product->category?->name }}</p>@endif</div>
                        </div>
                    </a>
                </article>
            @empty
                <x-empty-state icon="🛍️" title="Sản phẩm đang được cập nhật" description="Hãy ghé cửa hàng để xem toàn bộ sản phẩm hiện có." :href="route('shop.index')" action="Khám phá cửa hàng" compact class="col-span-full w-full rounded-2xl border border-dashed border-stone-300 bg-white" />
            @endforelse
        </div>
    </section>
</div>

<section class="relative overflow-hidden bg-gradient-to-br from-teal-800 via-teal-700 to-slate-800 py-20 text-white">
    <div class="absolute -left-24 top-8 h-72 w-72 rounded-full bg-amber-300/10 blur-3xl"></div>
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="relative grid gap-10 lg:grid-cols-[0.8fr_1.2fr] lg:items-center"><div><p class="text-xs font-black uppercase tracking-[0.18em] text-amber-300">Nhật ký chăm sóc tại Spa</p><h2 class="mt-3 text-3xl font-black tracking-tight sm:text-4xl">Mỗi bộ lông có một câu chuyện riêng.</h2><p class="mt-4 leading-7 text-teal-50">Chọn trải nghiệm theo tình trạng da lông, cân nặng và điều bé cảm thấy thoải mái — từ buổi vệ sinh nhẹ nhàng đến tạo kiểu chỉn chu.</p><a href="{{ route('spa.index') }}" class="mt-7 inline-flex rounded-xl bg-orange-500 px-5 py-3 text-sm font-black text-white shadow-lg shadow-slate-950/20 transition hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-300 focus:ring-offset-2 focus:ring-offset-teal-800">Tìm gói Spa cho bé →</a></div>
            <div class="grid gap-4 sm:grid-cols-3">
                @forelse($spaServices as $spa)
                    <article class="overflow-hidden rounded-2xl border border-white/15 bg-white text-slate-800 shadow-xl"><x-pet-image :path="$spa->image" :alt="$spa->name" type="spa" class="aspect-square min-h-0 w-full" /><div class="p-4"><h3 class="line-clamp-2 font-bold">{{ $spa->name }}</h3><div class="mt-3 flex items-center justify-between gap-2 text-xs"><span class="font-semibold text-stone-500">{{ $spa->duration_minutes }} phút</span>@if($spa->prices->isNotEmpty())<span class="font-black text-teal-800">Từ {{ number_format($spa->prices->min('price'), 0, ',', '.') }}đ</span>@endif</div></div></article>
                @empty
                    <div class="sm:col-span-3 rounded-2xl border border-white/20 bg-white/10 p-6 text-sm text-teal-50">Các trải nghiệm Spa mới đang được chuẩn bị.</div>
                @endforelse
            </div>
        </div>

        <div class="mt-14 rounded-3xl bg-white/10 p-6 ring-1 ring-white/15 backdrop-blur sm:p-8"><p class="text-center text-xs font-black uppercase tracking-[0.18em] text-teal-200">Quy trình đặt lịch đơn giản</p><div class="mt-7 grid gap-6 md:grid-cols-3">
            @foreach([['01','Chọn bé & dịch vụ','Chọn hồ sơ thú cưng, gói Spa phù hợp và xem giá theo cân nặng.'],['02','Chọn khung giờ','Kiểm tra lịch trống theo thời gian thực và chọn giờ thuận tiện nhất.'],['03','Xác nhận lịch hẹn','Thanh toán tại quầy hoặc đặt cọc nhanh qua VietQR.']] as [$number, $title, $description])
                <div class="relative flex gap-4"><span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-orange-500 font-black shadow-lg">{{ $number }}</span><div><h3 class="font-bold">{{ $title }}</h3><p class="mt-1 text-sm leading-6 text-teal-100">{{ $description }}</p></div></div>
            @endforeach
        </div></div>
    </div>
</section>

<section class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
    <div class="text-center"><p class="text-xs font-black uppercase tracking-[0.18em] text-orange-600">An tâm gửi trọn yêu thương</p><h2 class="mt-2 text-3xl font-black tracking-tight text-slate-900">Cam kết từ PetStation</h2></div>
    <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach([['✓','Hàng chính hãng 100%','Nguồn gốc minh bạch, kiểm soát chất lượng chặt chẽ.','orange'],['✂','Chuyên viên Spa tận tâm','Nhẹ nhàng, thấu hiểu và chăm sóc theo nhu cầu riêng.','teal'],['♥','Gợi ý cá nhân hóa','Đề xuất sản phẩm phù hợp với hồ sơ từng bé cưng.','orange'],['▣','Thanh toán linh hoạt','An toàn và tiện lợi với COD, VietQR hoặc VNPay.','teal']] as [$icon, $title, $description, $color])
            <div class="rounded-2xl border border-stone-200/80 bg-white p-6 shadow-sm transition-all hover:-translate-y-1 hover:shadow-md"><span class="grid h-12 w-12 place-items-center rounded-xl text-xl font-black {{ $color === 'orange' ? 'bg-orange-100 text-orange-600' : 'bg-teal-100 text-teal-700' }}">{{ $icon }}</span><h3 class="mt-4 font-black text-slate-900">{{ $title }}</h3><p class="mt-2 text-sm leading-6 text-stone-500">{{ $description }}</p></div>
        @endforeach
    </div>
</section>
@endsection
