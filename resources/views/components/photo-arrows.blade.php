@props(['compact' => false])

<div @class([
    'flex items-center gap-2',
    'pointer-events-none absolute inset-x-2 top-1/2 z-20 -translate-y-1/2 justify-between' => ! $compact,
]) @keydown.left.prevent.stop="step(-1)" @keydown.right.prevent.stop="step(1)">
    @foreach ([-1 => 'previous_photo', 1 => 'next_photo'] as $direction => $label)
        <button type="button" @click.stop.prevent="step({{ $direction }})"
                aria-label="{{ __('lakbay.detail.'.$label) }}"
                class="pointer-events-auto grid size-11 shrink-0 cursor-pointer place-items-center rounded-full border border-ink/20 bg-white/95 text-evergreen shadow-sm hover:bg-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white focus-visible:ring-2 focus-visible:ring-evergreen">
            <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5">
                <path d="{{ $direction < 0 ? 'M15 5l-7 7 7 7' : 'M9 5l7 7-7 7' }}" />
            </svg>
        </button>
    @endforeach
    <span class="sr-only" aria-live="polite" aria-atomic="true" x-text="(idx + 1) + ' / ' + images.length + ' · ' + images[idx].alt"></span>
</div>
