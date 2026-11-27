@props(['category', 'class' => 'h-full w-full'])

<x-pet-image
    :path="$category->image"
    :alt="$category->name"
    type="category"
    :class="$class"
    {{ $attributes }}
/>
