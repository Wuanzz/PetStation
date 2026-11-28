@props(['category', 'fit' => 'contain', 'class' => 'h-full w-full'])

<x-pet-image
    :path="$category->image"
    :alt="$category->name"
    type="category"
    :fit="$fit"
    :class="$class"
    {{ $attributes }}
/>
