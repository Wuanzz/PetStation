@props([
    'path' => null,
    'alt' => 'Hình ảnh PetStation',
    'type' => 'product',
    'fit' => 'contain',
    'priority' => false,
    'placeholderCaption' => true,
    'class' => 'h-full min-h-36 w-full',
])

@php
    $type = in_array($type, ['product', 'category', 'spa'], true) ? $type : 'product';
    $fit = in_array($fit, ['contain', 'cover'], true) ? $fit : 'contain';
    $isPriority = filter_var($priority, FILTER_VALIDATE_BOOLEAN);
    $showPlaceholderCaption = filter_var($placeholderCaption, FILTER_VALIDATE_BOOLEAN);
    $imageUrl = \App\Support\PublicMedia::url(is_string($path) ? $path : null);
    $exists = $imageUrl !== null;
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
            width="1254"
            height="1254"
            class="{{ $imageClasses }}"
            loading="{{ $isPriority ? 'eager' : 'lazy' }}"
            @if ($isPriority) fetchpriority="high" @else decoding="async" @endif
            onerror="this.onerror=null;const fallback=this.nextElementSibling;if(fallback instanceof HTMLTemplateElement){this.replaceWith(fallback.content.cloneNode(true));fallback.remove()}else{this.remove()}"
        >
        <template data-pet-image-fallback>
            <x-pet-image-placeholder :alt="$alt" :type="$type" :theme="$theme" :show-caption="$showPlaceholderCaption" />
        </template>
    @else
        <x-pet-image-placeholder :alt="$alt" :type="$type" :theme="$theme" :show-caption="$showPlaceholderCaption" />
    @endif
</div>
