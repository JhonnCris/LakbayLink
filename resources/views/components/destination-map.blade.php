<dialog x-data="destinationMap" x-ref="dialog" data-explore="{{ route('explore', [], false) }}"
        data-preview="{{ route('api.destinations.preview', ['slug' => '__slug__'], false) }}"
        data-trip="{{ __('lakbay.trips.weekend') }}" data-day="{{ __('lakbay.trips.day_name') }}"
        @click.window="fromClick($event)" @open-map.window="open($event.detail)"
        @popstate.window="historyChanged($event)" @cancel.prevent="back()"
        aria-label="{{ __('lakbay.explore.map_view') }}" id="destination-map"
        class="m-auto h-dvh max-h-dvh w-full max-w-none overflow-hidden bg-surface text-ink backdrop:bg-ink/50 sm:h-[92dvh] sm:max-w-[min(94vw,74rem)] sm:rounded-2xl">
    <div class="flex h-full min-h-0 flex-col">
        <div class="flex flex-wrap items-center gap-2 border-b border-border-subtle p-2 sm:p-3">
            <button type="button" x-ref="back" @click="back()" class="map-action">
                <i class="ph ph-arrow-left" aria-hidden="true"></i>{{ __('lakbay.map.back') }}
            </button>
            <select :value="category" @change="filter($event.target.value)" class="map-action min-w-0 flex-1 sm:max-w-60"
                    aria-label="{{ __('lakbay.map.category') }}">
                <option value="">{{ __('lakbay.map.category') }}</option>
                <template x-for="name in categories" :key="name">
                    <option :value="name" x-text="name"></option>
                </template>
            </select>
            <select x-ref="selector" @change="if ($event.target.value) select($event.target.value)"
                    aria-label="{{ __('lakbay.map.places') }}" class="map-action min-w-0 grow basis-full sm:basis-56">
                <option value="" :selected="!filtered.some(p => p.slug === selected)" disabled>{{ __('lakbay.map.choose') }}</option>
                <template x-for="item in filtered" :key="item.slug">
                    <option :value="item.slug" :selected="item.slug === selected" x-text="item.name"></option>
                </template>
            </select>
        </div>
        <div class="grid min-h-0 grow grid-rows-[minmax(10rem,40%)_1fr] overflow-y-auto lg:grid-cols-[1fr_23rem] lg:grid-rows-1">
            <section class="relative isolate flex min-w-0 flex-col bg-forest-soft" aria-label="{{ __('lakbay.explore.map_view') }}">
                <div class="relative min-h-0 grow">
                    <div x-ref="canvas" role="region" class="absolute inset-0 z-0" :inert="failedMap" aria-label="{{ __('lakbay.explore.map_view') }}"></div>
                    <p x-show="loadingMap || failedMap || !points.length" role="status"
                       class="absolute inset-0 flex items-center justify-center bg-forest-soft p-5 text-center text-sm text-forest"
                       x-text="loadingMap ? @js(__('lakbay.map.load')) : (failedMap ? @js(__('lakbay.map.failed')) : @js(__('lakbay.explore.map_empty')))"></p>
                </div>
                <div x-show="!loadingMap && !failedMap && points.length" class="flex flex-wrap gap-1 bg-surface p-1 text-xs">
                    <button type="button" class="map-action grow" @click="draw(true)">
                        <i class="ph ph-crosshair" aria-hidden="true"></i>{{ __('lakbay.map.center') }}
                    </button>
                    <button type="button" class="map-action grow" @click="locate()" :disabled="locating">
                        <i class="ph ph-navigation-arrow" aria-hidden="true"></i>{{ __('lakbay.map.locate') }}
                    </button>
                    <span role="status" x-show="locationError" class="w-full text-center">{{ __('lakbay.map.geo') }}</span>
                </div>
            </section>
            <section class="min-h-0 overflow-y-auto overscroll-contain border-t border-border-subtle p-4 lg:border-t-0 lg:border-l"
                     x-ref="panel" aria-label="{{ __('lakbay.map.places') }}" tabindex="0">
                <div role="status" aria-live="polite">
                    <p x-show="loading">{{ __('lakbay.map.load') }}</p>
                    <p x-show="!selected && points.length">{{ __('lakbay.map.pin') }}</p>
                    <p x-show="!selected && !loadingMap && !points.length && !failedMap">{{ __('lakbay.map.back') }} · {{ __('lakbay.explore.refine_results') }}</p>
                    <p x-show="failed">{{ __('lakbay.map.unavailable') }}</p>
                    <span class="sr-only" x-text="place?.name"></span>
                </div>
                <button type="button" class="map-action" x-show="failed" @click="select(selected)">{{ __('lakbay.map.retry') }}</button>
                <template x-if="place">
                    <div class="space-y-3 text-sm leading-relaxed">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-terracotta-ink" x-text="place.category"></p>
                            <h2 class="mt-1 font-serif text-2xl leading-tight text-evergreen" x-text="place.name"></h2>
                            <p class="mt-1 text-ink-muted" x-text="place.address || place.location"></p>
                            <p class="mt-1 font-medium text-forest" x-show="!place.point || place.point.kind !== 'point'"
                               x-text="!place.point ? @js(__('lakbay.map.unknown')) : (place.point.kind === 'venue' ? @js(__('lakbay.map.venue')) : @js(__('lakbay.map.area')))"></p>
                        </div>
                        <div class="relative flex items-center justify-center overflow-hidden rounded-lg bg-forest-soft text-forest">
                            <i x-show="!place.photos.length || imageFailed" class="ph-fill ph-map-pin py-4 text-4xl" aria-hidden="true"></i>
                            <template x-if="place.photos.length && !imageFailed">
                                <img :src="place.photos[photo].src" :alt="place.photos[photo].alt" x-on:error="imageFailed = true" class="h-36 w-full object-cover">
                            </template>
                            <template x-if="place.photos.length > 1"><x-photo-arrows /></template>
                        </div>
                        <a x-show="place.photos.length" class="block break-words text-xs text-ink-muted underline" :href="place.detail_url + '#credits'"
                           x-text="place.photos[photo]?.credit || @js(__('lakbay.detail.photo_credits'))"></a>
                        <p x-text="place.summary"></p>
                        <p class="font-semibold" x-text="place.price"></p>
                        <div class="flex flex-wrap gap-2">
                            <a class="map-action grow" :href="place.detail_url">{{ __('lakbay.map.details') }}</a>
                            @guest
                                <button class="map-action grow" type="button" @click="chooseDay()">{{ __('lakbay.map.trip') }}</button>
                            @endguest
                            <button class="map-action grow" type="button" @click="routing = !routing" :aria-expanded="routing.toString()">
                                <i class="ph ph-path" aria-hidden="true"></i>{{ __('lakbay.detail.directions') }}
                            </button>
                        </div>
                        <div x-show="tripStatus === 'choosing'" class="flex flex-wrap gap-1">
                            <select class="map-action min-w-0 flex-1" x-model.number="tripDay" aria-label="{{ __('lakbay.map.trip') }}">
                                <template x-for="(day, index) in tripDays" :key="index"><option :value="index" x-text="day.label"></option></template>
                            </select>
                            <button type="button" class="map-action" @click="add()">{{ __('lakbay.map.save') }}</button>
                        </div>
                        <div role="status">
                            <span x-show="tripStatus === 'added'">{{ __('lakbay.map.added') }}</span>
                            <span x-show="tripStatus === 'duplicate'">{{ __('lakbay.map.duplicate') }}</span>
                            <span x-show="tripStatus === 'error'">{{ __('lakbay.trips.storage_error') }}</span>
                        </div>
                        <div x-show="routing" class="space-y-2">
                            <label class="block">{{ __('lakbay.map.origin') }}
                                <input x-ref="origin" x-model="origin" type="text" maxlength="140" autocomplete="off" class="map-action w-full" placeholder="{{ __('lakbay.map.start') }}">
                            </label>
                            <select x-model="mode" class="map-action w-full" aria-label="{{ __('lakbay.map.mode') }}">
                                <option value="">{{ __('lakbay.map.mode') }}</option>
                                @foreach(['driving', 'walking', 'transit'] as $mode)
                                    <option value="{{ $mode }}">{{ __('lakbay.map.'.$mode) }}</option>
                                @endforeach
                            </select>
                            <p class="text-xs text-ink-muted">{{ __('lakbay.map.route') }}</p>
                        </div>
                    </div>
                </template>
                <a x-show="target" :href="target || null" target="_blank" rel="noopener noreferrer"
                   class="my-3 flex min-h-11 items-center justify-center gap-2 rounded-lg bg-forest px-3 text-sm font-semibold text-white hover:bg-forest-hover">
                    {{ __('lakbay.map.maps') }} <i class="ph ph-arrow-up-right" aria-hidden="true"></i>
                    <span class="sr-only">{{ __('lakbay.explore.new_tab') }}</span>
                </a>
                <template x-if="place">
                    <div class="space-y-2 text-sm text-ink-muted">
                        <template x-if="place.hours.length">
                            <details><summary class="cursor-pointer font-semibold">{{ __('business.hours') }}</summary>
                                <template x-for="hours in place.hours"><p x-text="hours"></p></template>
                            </details>
                        </template>
                        <p class="break-words" x-text="[place.phone, place.email].filter(Boolean).join(' · ')"></p>
                        <a class="block underline" x-show="place.website" :href="place.website" target="_blank" rel="noopener noreferrer">{{ __('lakbay.map.website') }}</a>
                        <template x-for="(url,i) in place.sources" :key="url"><a class="block break-all underline" :href="url" target="_blank" rel="noopener noreferrer" x-text="new URL(url).hostname + ' (' + (i+1) + ')'"></a></template>
                        <template x-if="place.point?.source"><a class="block underline" :href="'https://www.openstreetmap.org/' + place.point.source" target="_blank" rel="noopener noreferrer">{{ __('lakbay.map.source') }} · OpenStreetMap</a></template>
                    </div>
                </template>
            </section>
        </div>
    </div>
</dialog>
