@props([
    'variant' => 'default', // default | light | compact
])

@php
    $assetDir = base_path('brand-assets');
    $customSvg = is_file($assetDir . '/lakbaylink-logo.svg') && is_file(public_path('brand-assets/lakbaylink-logo.svg'));
    $customPng = is_file(public_path('brand-assets/lakbaylink-logo.png'));
    $isLight = $variant === 'light';
@endphp

@if ($customSvg)
    <img src="{{ asset('brand-assets/lakbaylink-logo.svg') }}" alt="LakbayLink" class="h-8 w-auto">
@elseif ($customPng)
    <img src="{{ asset('brand-assets/lakbaylink-logo.png') }}" alt="LakbayLink" class="h-8 w-auto">
@else
    {{-- Temporary Concept D editorial wordmark until finalized owner logo assets are placed in brand-assets/ --}}
    <span class="inline-flex items-baseline gap-1 font-serif text-[1.06rem] sm:text-[1.48rem] font-semibold tracking-tight {{ $isLight ? 'text-canvas' : 'text-evergreen' }} whitespace-nowrap">
        <span>LakbayLink</span>
        <span class="inline-block h-1.5 w-1.5 rounded-full {{ $isLight ? 'bg-terracotta' : 'bg-terracotta' }}" aria-hidden="true"></span>
    </span>
@endif
