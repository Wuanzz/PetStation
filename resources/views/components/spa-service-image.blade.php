@props(['service', 'class' => 'h-full w-full'])

<x-pet-image
    :path="$service->image"
    :alt="$service->name"
    type="spa"
    :class="$class"
    {{ $attributes }}
/>
