@props([
    'variant' => 'default', // default | light | compact
])

@php
    $assetFile = match ($variant) {
        'light' => 'brand-assets/lakbaylink-logo-white.png',
        'compact' => 'brand-assets/lakbaylink-mark.png',
        default => 'brand-assets/lakbaylink-logo.png',
    };
    $svgFallback = match ($variant) {
        'light' => 'brand-assets/lakbaylink-logo-white.svg',
        'compact' => 'brand-assets/lakbaylink-mark.svg',
        default => 'brand-assets/lakbaylink-logo.svg',
    };
    $resolved = is_file(public_path($assetFile))
        ? $assetFile
        : (is_file(public_path($svgFallback)) ? $svgFallback : null);
    $isLight = $variant === 'light';
    $sizeClass = $variant === 'compact' ? 'h-8 w-8' : 'h-6 sm:h-9 w-auto';
@endphp

@if ($resolved)
    <img src="{{ asset($resolved) }}" alt="LakbayLink" class="{{ $sizeClass }} object-contain select-none">
@else
    <span class="inline-flex items-baseline gap-1 font-serif text-[1.06rem] sm:text-[1.48rem] font-semibold tracking-tight {{ $isLight ? 'text-canvas' : 'text-evergreen' }} whitespace-nowrap">
        <span>LakbayLink</span>
        <span class="inline-block h-1.5 w-1.5 rounded-full bg-terracotta" aria-hidden="true"></span>
    </span>
@endif
