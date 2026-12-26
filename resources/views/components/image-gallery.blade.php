@props([
    'images' => [], // [['src' => ?string, 'alt' => string, 'attribution' => ?string]]
    'eager' => false,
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
    x-data="{
        images: @js($normalized),
        idx: 0,
        failed: {},
        timer: null,
        touchStartX: null,
        prefersReduced: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
        preloadNext() {
            if (this.images.length <= 1) return;
            const nextIdx = (this.idx + 1) % this.images.length;
            const img = new Image();
            img.src = this.images[nextIdx].src;
        },
        startPreview() {
            if (this.images.length <= 1 || this.prefersReduced || this.timer) return;
            this.preloadNext();
            this.timer = setInterval(() => {
                this.idx = (this.idx + 1) % this.images.length;
                this.preloadNext();
            }, 2200);
        },
        stopPreview() {
            if (this.timer) {
                clearInterval(this.timer);
                this.timer = null;
            }
            this.idx = 0;
        },
        next() {
            if (this.images.length <= 1) return;
            this.idx = (this.idx + 1) % this.images.length;
            this.preloadNext();
        },
        prev() {
            if (this.images.length <= 1) return;
            this.idx = (this.idx - 1 + this.images.length) % this.images.length;
            this.preloadNext();
        },
        onTouchStart(e) {
            if (this.images.length <= 1) return;
            this.touchStartX = e.changedTouches[0]?.clientX ?? null;
        },
        onTouchEnd(e) {
            if (this.touchStartX === null || this.images.length <= 1) return;
            const dx = (e.changedTouches[0]?.clientX ?? 0) - this.touchStartX;
            this.touchStartX = null;
            if (Math.abs(dx) > 36) {
                dx < 0 ? this.next() : this.prev();
            }
        }
    }"
    @mouseenter="startPreview()"
    @mouseleave="stopPreview()"
    @touchstart.passive="onTouchStart($event)"
    @touchend.passive="onTouchEnd($event)"
    class="relative overflow-hidden bg-surface-warm {{ $aspectClass }} {{ $roundedClass }}"
>
    <img
        x-show="!failed[idx]"
        x-on:error="failed[idx] = true"
        :src="images[idx].src"
        :alt="images[idx].alt"
        loading="{{ $eager ? 'eager' : 'lazy' }}"
        class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]"
    >
    <p x-cloak x-show="failed[idx]" role="status" class="flex h-full items-center justify-center px-10 text-center text-xs text-ink-muted">
        {{ __('lakbay.detail.photo_failed') }}
    </p>

    @if ($count > 1)
        <div class="pointer-events-none absolute inset-x-0 bottom-0 h-14 bg-gradient-to-t from-ink/40 to-transparent"></div>

        <button
            type="button"
            @click.stop.prevent="prev()"
            aria-label="Previous photo"
            class="lakbay-glass-pill absolute left-2 top-1/2 z-20 -translate-y-1/2 inline-flex h-8 w-8 items-center justify-center rounded-full text-ink opacity-85 sm:opacity-0 sm:group-hover:opacity-100 focus:opacity-100 transition-opacity cursor-pointer"
        >
            <i class="ph ph-caret-left text-xs" aria-hidden="true"></i>
        </button>

        <button
            type="button"
            @click.stop.prevent="next()"
            aria-label="Next photo"
            class="lakbay-glass-pill absolute right-2 top-1/2 z-20 -translate-y-1/2 inline-flex h-8 w-8 items-center justify-center rounded-full text-ink opacity-85 sm:opacity-0 sm:group-hover:opacity-100 focus:opacity-100 transition-opacity cursor-pointer"
        >
            <i class="ph ph-caret-right text-xs" aria-hidden="true"></i>
        </button>

        <div class="absolute bottom-2.5 left-1/2 z-20 flex -translate-x-1/2 items-center gap-1.5" role="group" aria-label="Image gallery indicators">
            <template x-for="(img, i) in images" :key="i">
                <button
                    type="button"
                    @click.stop.prevent="idx = i"
                    :aria-label="`Show photo ${i + 1}`"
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
