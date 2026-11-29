@props([
    'value' => 0,
    'count' => null,
    'showValue' => false,
    'size' => 'sm',
])

@php
    $reviewCount = $count === null ? null : max(0, (int) $count);
    $rating = $reviewCount === 0 ? 0.0 : min(5, max(0, (float) $value));
    $visualRating = round($rating * 2) / 2;
    $sizes = ['xs' => 'h-3.5 w-3.5', 'sm' => 'h-4 w-4', 'md' => 'h-5 w-5', 'lg' => 'h-6 w-6'];
    $starSize = $sizes[$size] ?? $sizes['sm'];
    $label = $reviewCount === 0
        ? 'Chưa có đánh giá'
        : number_format($rating, 1, ',', '.').' trên 5 sao'.($reviewCount !== null ? ' từ '.$reviewCount.' đánh giá' : '');
    $uid = 'rating-'.substr(md5($attributes->get('id', '').'-'.$rating.'-'.$reviewCount.'-'.uniqid('', true)), 0, 10);
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5']) }} role="img" aria-label="{{ $label }}">
    <span class="inline-flex gap-0.5" aria-hidden="true">
        @foreach(range(1, 5) as $star)
            @php
                $fill = min(1, max(0, $visualRating - ($star - 1))) * 100;
                $gradientId = $uid.'-'.$star;
            @endphp
            <svg class="{{ $starSize }} shrink-0" viewBox="0 0 20 20" aria-hidden="true">
                <defs>
                    <linearGradient id="{{ $gradientId }}" x1="0%" x2="100%" y1="0%" y2="0%">
                        <stop offset="{{ $fill }}%" stop-color="#fbbf24" />
                        <stop offset="{{ $fill }}%" stop-color="#e7e5e4" />
                    </linearGradient>
                </defs>
                <path fill="url(#{{ $gradientId }})" d="m10 1.6 2.55 5.17 5.71.83-4.13 4.03.98 5.69L10 14.63l-5.11 2.69.98-5.69L1.74 7.6l5.71-.83L10 1.6Z" />
            </svg>
        @endforeach
    </span>
    @if($reviewCount === 0)
        <span class="font-semibold text-stone-500">Chưa có đánh giá</span>
    @elseif($showValue)
        <span class="font-bold text-stone-700">{{ $reviewCount === 0 ? 'Chưa có đánh giá' : number_format($rating, 1, ',', '.') }}</span>
    @endif
</span>
