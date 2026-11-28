@props([
    'icon' => '🐾',
    'title',
    'description',
    'href' => null,
    'action' => null,
    'compact' => false,
])

<div {{ $attributes->class([
    'mx-auto flex max-w-xl flex-col items-center text-center',
    'px-5 py-10 sm:py-12' => ! $compact,
    'px-4 py-7' => $compact,
]) }}>
    <span class="grid place-items-center rounded-2xl bg-gradient-to-br from-orange-100 to-amber-50 shadow-sm ring-1 ring-orange-200/70 {{ $compact ? 'h-12 w-12 text-2xl' : 'h-16 w-16 text-4xl' }}" aria-hidden="true">{{ $icon }}</span>
    <h2 class="mt-4 font-black text-slate-900 {{ $compact ? 'text-base' : 'text-xl' }}">{{ $title }}</h2>
    <p class="mt-1.5 text-sm leading-6 text-stone-500">{{ $description }}</p>
    @if($href && $action)
        <a href="{{ $href }}" class="mt-5 inline-flex items-center justify-center rounded-xl bg-orange-500 px-5 py-2.5 text-sm font-black text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2">{{ $action }}</a>
    @endif
</div>
