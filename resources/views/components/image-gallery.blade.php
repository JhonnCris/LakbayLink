@props([
    'images' => [], // [['src' => ?string, 'alt' => string, 'attribution' => ?string]]
    'eager' => false,
    'href' => null,
    'aspectClass' => 'h-48',
    'roundedClass' => 'rounded-lg',
])

@php
    $normalized = collect($images)
        ->filter(fn ($item) => ! empty($item['src']))
        ->values()
        ->all();
    $count = count($normalized);
@endphp

@if ($count === 0)
    <div class="relative flex flex-col items-center justify-center gap-1.5 overflow-hidden bg-surface-warm/80 text-ink-muted {{ $aspectClass }} {{ $roundedClass }}">
        <i class="ph ph-image text-2xl text-sage" aria-hidden="true"></i>
        <span class="px-3 text-center text-[11px] font-medium">{{ __('lakbay.detail.photo_unavailable') }}</span>
    </div>
@else
<div
    x-data="photoGallery(@js($normalized))"
    @touchstart.passive="beginSwipe($event)"
    @touchend.passive="endSwipe($event)"
    @touchcancel="start = null"
    class="relative overflow-hidden bg-surface-warm {{ $aspectClass }} {{ $roundedClass }}"
>
    @if ($href)
        <a href="{{ $href }}" class="relative z-[11] block h-full focus-visible:outline-offset-[-4px]" x-show="!failed[idx]">
    @endif
    <img
        x-show="!failed[idx]"
        x-init="if ($el.complete && !$el.naturalWidth) failed[idx] = true"
        x-on:load="failed[idx] = false"
        x-on:error="failed[idx] = true"
        src="{{ $normalized[0]['src'] }}" alt="{{ $normalized[0]['alt'] }}"
        :src="images[idx].src"
        :alt="images[idx].alt"
        loading="{{ $eager ? 'eager' : 'lazy' }}"
        class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]"
    >
    @if ($href)
        </a>
    @endif
    <p x-cloak x-show="failed[idx]" role="status" class="flex h-full items-center justify-center px-10 text-center text-xs text-ink-muted">
        {{ __('lakbay.detail.photo_failed') }}
    </p>

    @if ($count > 1)
        <div class="pointer-events-none absolute inset-x-0 bottom-0 h-14 bg-gradient-to-t from-ink/40 to-transparent"></div>

        <x-photo-arrows />

        <div class="absolute bottom-2.5 left-1/2 z-20 flex -translate-x-1/2 items-center gap-1.5" role="group" aria-label="{{ __('lakbay.detail.photos') }}">
            <template x-for="(img, i) in images" :key="i">
                <button
                    type="button"
                    @click.stop.prevent="idx = i"
                    :aria-label="`{{ __('lakbay.detail.show_photo') }} ${i + 1}`"
                    :aria-pressed="idx === i"
                    class="grid size-6 place-items-center cursor-pointer"
                >
                    <span class="h-1.5 rounded-full transition-all"
                          :class="idx === i ? 'w-4 bg-terracotta' : 'w-1.5 bg-white/75 hover:bg-white'"></span>
                </button>
            </template>
        </div>
    @endif
</div>
@endif
