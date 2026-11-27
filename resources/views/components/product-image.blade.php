@props(['product', 'class' => 'w-full h-full object-cover'])

@php
    $hasImage = $product->thumbnail && \Illuminate\Support\Facades\Storage::disk('public')->exists($product->thumbnail);
@endphp

@if($hasImage)
    <img src="{{ \Illuminate\Support\Facades\Storage::url($product->thumbnail) }}"
         alt="{{ $product->name }}"
         {{ $attributes->merge(['class' => $class]) }}>
@else
    <div {{ $attributes->merge(['class' => 'w-full h-full min-h-40 bg-gradient-to-br from-orange-50 via-amber-50 to-teal-50 flex flex-col items-center justify-center text-center p-5']) }}>
        <svg class="w-16 h-16 text-orange-300" viewBox="0 0 64 64" fill="none" aria-hidden="true">
            <path d="M21 29c4-5 18-5 22 0 5 6 4 18-3 22-5 3-11-1-16 0-7 1-13-8-9-15 1-3 3-5 6-7Z" fill="currentColor" opacity=".55"/>
            <circle cx="18" cy="18" r="6" fill="currentColor"/><circle cx="31" cy="13" r="6" fill="currentColor"/><circle cx="45" cy="18" r="6" fill="currentColor"/>
        </svg>
        <span class="mt-2 text-xs font-semibold text-orange-500">Ảnh sản phẩm đang được cập nhật</span>
    </div>
@endif
