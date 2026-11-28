@props(['product', 'fit' => 'contain', 'class' => 'h-full w-full'])

<x-pet-image
    :path="$product->thumbnail"
    :alt="$product->name"
    type="product"
    :fit="$fit"
    :class="$class"
    {{ $attributes }}
/>
