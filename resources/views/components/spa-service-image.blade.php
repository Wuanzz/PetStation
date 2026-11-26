@props(['service'])
@php($hasImage = $service->image && Storage::disk('public')->exists($service->image))
@if($hasImage)
    <img src="{{ Storage::url($service->image) }}" alt="{{ $service->name }}" {{ $attributes }}>
@else
    <div {{ $attributes->merge(['class' => 'bg-gradient-to-br from-teal-50 via-white to-orange-50 flex flex-col items-center justify-center text-teal-700']) }}>
        <svg viewBox="0 0 120 90" class="w-24 h-20" aria-hidden="true"><circle cx="60" cy="48" r="25" fill="#fff7ed" stroke="#f97316" stroke-width="3"/><circle cx="38" cy="22" r="9" fill="#ccfbf1"/><circle cx="57" cy="14" r="8" fill="#ccfbf1"/><circle cx="76" cy="20" r="9" fill="#ccfbf1"/><circle cx="89" cy="38" r="8" fill="#ccfbf1"/><path d="M48 52c8-11 17-11 25 0 8 12-4 22-13 17-9 5-20-6-12-17z" fill="#14b8a6"/></svg>
        <span class="text-xs font-bold">Dịch vụ Spa PetStation</span>
    </div>
@endif
