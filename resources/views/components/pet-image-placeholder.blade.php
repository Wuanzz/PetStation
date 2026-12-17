@props(['alt', 'type', 'theme', 'showCaption' => true])

@php
    $showCaption = filter_var($showCaption, FILTER_VALIDATE_BOOLEAN);
@endphp

<div
    class="flex h-full min-h-0 w-full flex-col items-center justify-center gap-3 p-4 text-center sm:p-5"
    role="img"
    aria-label="{{ $alt }}"
>
    @if ($type === 'spa')
        <svg class="h-16 w-20 drop-shadow-sm" viewBox="0 0 96 72" fill="none" aria-hidden="true">
            <path d="M32 46c6-13 26-17 35-5 9 12-1 25-14 22-13 6-28-4-21-17Z" fill="currentColor" opacity=".22"/>
            <path d="M39 44c6-8 16-8 22 0M44 52c3 3 9 3 12 0" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
            <circle cx="27" cy="24" r="8" fill="#fdba74"/><circle cx="45" cy="15" r="7" fill="#5eead4"/><circle cx="64" cy="20" r="9" fill="#fdba74"/><path d="M75 7v10M70 12h10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
        </svg>
    @elseif ($type === 'category')
        <svg class="h-16 w-20 drop-shadow-sm" viewBox="0 0 96 72" fill="none" aria-hidden="true">
            <path d="M26 31h44l-4 30H30l-4-30Z" fill="currentColor" opacity=".18"/><path d="M22 31h52M35 31c0-15 26-15 26 0" stroke="currentColor" stroke-width="4" stroke-linecap="round"/>
            <circle cx="39" cy="45" r="4" fill="#fb923c"/><circle cx="57" cy="45" r="4" fill="#14b8a6"/><path d="M43 54c4 3 8 3 12 0" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
        </svg>
    @else
        <svg class="h-16 w-20 drop-shadow-sm" viewBox="0 0 96 72" fill="none" aria-hidden="true">
            <path d="M31 40c8-11 27-11 35 0 9 13-3 27-17 21-14 6-27-8-18-21Z" fill="currentColor" opacity=".2"/>
            <circle cx="25" cy="25" r="8" fill="#fb923c"/><circle cx="43" cy="16" r="8" fill="#fbbf24"/><circle cx="63" cy="20" r="8" fill="#2dd4bf"/><circle cx="75" cy="35" r="7" fill="#fb923c"/>
            <path d="M41 44c4-5 12-5 16 0M45 52c3 2 6 2 9 0" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
        </svg>
    @endif

    @if ($showCaption)
        <div class="max-w-full">
            <span class="inline-flex rounded-full px-3 py-1 text-[10px] font-bold uppercase tracking-[0.16em] ring-1 {{ $theme['badge'] }}">
                {{ $theme['label'] }}
            </span>
            <p class="mt-2 line-clamp-2 text-sm font-semibold leading-snug text-stone-700">{{ $alt }}</p>
        </div>
    @endif
</div>
