@props(['category'])

@php
    $hasImage = $category->image && \Illuminate\Support\Facades\Storage::disk('public')->exists($category->image);
@endphp

@if($hasImage)
    <img src="{{ \Illuminate\Support\Facades\Storage::url($category->image) }}" alt="{{ $category->name }}" {{ $attributes }}>
@else
    <div {{ $attributes->merge(['class' => 'bg-gradient-to-br from-orange-100 to-amber-50 flex items-center justify-center text-2xl']) }} aria-label="Danh mục chưa có ảnh">🐾</div>
@endif
