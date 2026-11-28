@props(['service', 'fit' => 'contain', 'class' => 'h-full w-full'])

<x-pet-image
    :path="$service->image"
    :alt="$service->name"
    type="spa"
    :fit="$fit"
    :class="$class"
    {{ $attributes }}
/>
