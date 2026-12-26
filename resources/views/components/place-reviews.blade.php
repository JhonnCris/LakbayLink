@props(['place'])
<a href="https://www.google.com/maps/search/?api=1&amp;query={{ rawurlencode($place->mapSearchQuery()) }}"
   target="_blank" rel="noopener noreferrer"
   class="relative z-20 inline-flex min-h-10 items-center gap-1.5 text-sm font-semibold text-forest hover:underline focus-visible:underline">
    <i class="ph ph-chats-circle text-lg" aria-hidden="true"></i>
    {{ __('lakbay.explore.reviews') }}
    <span class="sr-only"> · {{ $place->official_name }} · {{ __('lakbay.explore.new_tab') }}</span>
    <i class="ph ph-arrow-up-right" aria-hidden="true"></i>
</a>
