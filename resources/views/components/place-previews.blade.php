<div x-cloak x-show="previewOpen" class="composer-shadow absolute inset-x-0 top-full z-30 mt-2 max-h-[min(48dvh,25rem)] overflow-y-auto overscroll-contain rounded-lg border border-border-strong bg-surface text-left text-sm text-ink">
    <p role="status" class="px-4 py-2 text-xs font-semibold text-ink-muted">
        <span x-show="isSearching">{{ __('lakbay.explore.searching') }}</span>
        <span x-show="!isSearching && searchFailed">{{ __('lakbay.explore.search_error') }}</span>
        <span x-show="!isSearching && !searchFailed && !places.length">{{ __('lakbay.explore.no_preview') }}</span>
        <span x-show="!isSearching && !searchFailed && places.length">{{ __('lakbay.explore.matches') }}</span>
    </p>
    <div role="listbox" id="place-previews" aria-label="{{ __('lakbay.explore.matches') }}">
        <template x-for="(place, index) in places" :key="place.url">
            <a role="option" tabindex="-1" :href="place.url" :id="'place-option-' + index"
               :aria-selected="(previewIndex === index).toString()"
               class="flex min-h-14 items-center gap-3 border-t border-border-subtle px-4 py-2.5 hover:bg-canvas aria-selected:bg-forest-soft">
                <i class="ph ph-map-pin shrink-0 text-xl text-forest" aria-hidden="true"></i>
                <span class="min-w-0 grow">
                    <span x-text="place.name" class="block font-semibold text-evergreen"></span>
                    <span x-text="place.location" class="block truncate text-xs text-ink-muted"></span>
                    <span x-text="place.summary" class="mt-1 line-clamp-2 text-xs text-ink-muted"></span>
                </span>
                <i class="ph ph-arrow-up-right shrink-0 text-forest" aria-hidden="true"></i>
            </a>
        </template>
        <template x-for="([area, url], index) in maps" :key="area">
            <a role="option" tabindex="-1" :href="url" :id="'place-option-' + index"
               :aria-selected="(previewIndex === index).toString()" target="_blank" rel="noopener noreferrer"
               class="flex min-h-12 items-center gap-2 border-t border-border-subtle px-4 py-2 font-semibold text-forest hover:bg-canvas aria-selected:bg-forest-soft">
                <i class="ph ph-map-pin" aria-hidden="true"></i>
                <span>{{ __('lakbay.explore.search_maps') }} · <span x-text="area"></span></span>
                <span class="sr-only">{{ __('lakbay.explore.new_tab') }}</span>
                <i class="ph ph-arrow-up-right ml-auto" aria-hidden="true"></i>
            </a>
        </template>
    </div>
</div>
