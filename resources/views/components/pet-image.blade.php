@props([
    'path' => null,
    'alt' => 'Hình ảnh PetStation',
    'type' => 'product',
    'fit' => 'contain',
    'class' => 'h-full min-h-36 w-full',
])

@php
    $type = in_array($type, ['product', 'category', 'spa'], true) ? $type : 'product';
    $fit = in_array($fit, ['contain', 'cover'], true) ? $fit : 'contain';
    $normalizedPath = is_string($path) ? trim(str_replace('\\', '/', $path)) : null;

    if (filled($normalizedPath)) {
        // Accept database values in all forms used by imports/admin screens:
        // products/a.png, /storage/products/a.png, storage/app/public/products/a.png,
        // and an absolute URL whose path starts with /storage/.
        if (filter_var($normalizedPath, FILTER_VALIDATE_URL)) {
            $normalizedPath = parse_url($normalizedPath, PHP_URL_PATH);
        }

        $normalizedPath = ltrim((string) $normalizedPath, '/');
        $normalizedPath = preg_replace('#^(?:public/)?storage/app/public/#i', '', $normalizedPath);
        $normalizedPath = preg_replace('#^(?:public/)?storage/#i', '', $normalizedPath);
    }

    $exists = filled($normalizedPath)
        && str_ends_with(strtolower($normalizedPath), '.png')
        && \Illuminate\Support\Facades\Storage::disk('public')->exists($normalizedPath);
    $imageUrl = $exists
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($normalizedPath)
        : null;
    $imageWidth = null;
    $imageHeight = null;

    if ($exists) {
        $imageSize = getimagesize(\Illuminate\Support\Facades\Storage::disk('public')->path($normalizedPath));
        $imageWidth = $imageSize[0] ?? null;
        $imageHeight = $imageSize[1] ?? null;
    }

    $imageClasses = $fit === 'contain'
        ? 'absolute left-1/2 top-1/2 h-full w-full -translate-x-1/2 -translate-y-1/2 object-contain object-center p-1.5 sm:p-2'
        : 'absolute left-1/2 top-1/2 h-full w-full -translate-x-1/2 -translate-y-1/2 object-cover object-center';
    $themes = [
        'product' => [
            'label' => 'Sản phẩm PetStation',
            'wrapper' => 'from-orange-50 via-amber-50 to-stone-100 text-orange-700',
            'badge' => 'bg-white/80 text-orange-700 ring-orange-200',
        ],
        'category' => [
            'label' => 'Danh mục thú cưng',
            'wrapper' => 'from-amber-50 via-orange-50 to-teal-50 text-amber-700',
            'badge' => 'bg-white/80 text-amber-700 ring-amber-200',
        ],
        'spa' => [
            'label' => 'Dịch vụ Spa',
            'wrapper' => 'from-teal-50 via-white to-orange-50 text-teal-700',
            'badge' => 'bg-white/80 text-teal-700 ring-teal-200',
        ],
    ];
    $theme = $themes[$type];
@endphp

<div {{ $attributes->merge(['class' => 'relative isolate overflow-hidden '.($exists && $fit === 'contain' ? 'bg-stone-50/80' : 'bg-gradient-to-br '.$theme['wrapper']).' '.$class]) }}>
    @if ($exists)
        <img
            src="{{ $imageUrl }}"
            alt="{{ $alt }}"
            @if ($imageWidth) width="{{ $imageWidth }}" @endif
            @if ($imageHeight) height="{{ $imageHeight }}" @endif
            class="{{ $imageClasses }}"
            @if ($imageWidth && $imageHeight) style="max-width: {{ $imageWidth }}px; max-height: {{ $imageHeight }}px" @endif
            loading="lazy"
            decoding="async"
            onerror="this.onerror=null;const fallback=this.nextElementSibling;if(fallback instanceof HTMLTemplateElement){this.replaceWith(fallback.content.cloneNode(true));fallback.remove()}else{this.remove()}"
        >
        <template data-pet-image-fallback>
            <x-pet-image-placeholder :alt="$alt" :type="$type" :theme="$theme" />
        </template>
    @else
        <x-pet-image-placeholder :alt="$alt" :type="$type" :theme="$theme" />
    @endif
</div>
