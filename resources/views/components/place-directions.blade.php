@props(['place', 'overlay' => false, 'thumbnail' => false])
@php
    $destination = $place->hasUsableCoordinates()
        ? $place->latitude.','.$place->longitude
        : $place->mapSearchQuery();
    $label = __('lakbay.detail.directions');
@endphp
<a href="https://www.google.com/maps/dir/?api=1&amp;destination={{ rawurlencode($destination) }}"
   target="_blank" rel="noopener noreferrer"
   aria-label="{{ $label }} · {{ $place->official_name }} · Google Maps · {{ __('lakbay.explore.new_tab') }}"
   title="{{ $label }} · Google Maps"
   @class([
       'group/pin z-20 flex items-center justify-center text-evergreen focus-visible:outline-2 focus-visible:outline-offset-[-3px] focus-visible:outline-forest',
       'absolute left-3 top-3 min-h-11 gap-1.5 rounded-full bg-white/95 px-3 text-xs font-semibold shadow-sm hover:bg-white' => $overlay,
       'relative h-full w-full flex-col gap-2 overflow-hidden bg-forest-soft hover:bg-surface-warm' => ! $overlay,
   ])>
    @if ($thumbnail && $place->primary_image)
        <img src="{{ $place->primary_image }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover">
    @elseif (! $overlay && ! $thumbnail)
        <x-cartographic-bg variant="heading" />
    @endif
    <svg aria-hidden="true" viewBox="0 0 32 40" fill="currentColor"
         @class(['relative shrink-0 text-forest', 'h-5 w-4' => $overlay, 'h-12 w-10' => ! $overlay && ! $thumbnail,
                 'h-9 w-9 rounded-full bg-white p-1.5' => $thumbnail])>
        <path fill-rule="evenodd" d="M16 0a15 15 0 0 0-15 15c0 9 11 21 15 25 4-4 15-16 15-25A15 15 0 0 0 16 0Zm0 9a6 6 0 1 0 0 12 6 6 0 0 0 0-12Z"/>
    </svg>
    @unless ($thumbnail)
        <span class="relative inline-flex items-center gap-1 text-sm font-semibold group-hover/pin:underline">
            {{ $label }} <i class="ph ph-arrow-up-right" aria-hidden="true"></i>
        </span>
    @endunless
</a>
