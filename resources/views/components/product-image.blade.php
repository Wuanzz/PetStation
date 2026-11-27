@props(['product', 'class' => 'h-full w-full'])

<x-pet-image
    :path="$product->thumbnail"
    :alt="$product->name"
    type="product"
    :class="$class"
    {{ $attributes }}
/>
