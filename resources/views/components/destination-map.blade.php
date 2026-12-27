<dialog x-data="destinationMap" x-ref="dialog" data-explore="{{ route('explore', [], false) }}"
        data-preview="{{ route('api.destinations.preview', ['slug' => '__slug__'], false) }}"
        data-turns="{{ json_encode(['start' => __('lakbay.map.depart'), 'straight' => __('lakbay.map.straight'), 'left' => __('lakbay.map.left'), 'right' => __('lakbay.map.right'), 'reverse' => __('lakbay.map.reverse')]) }}"
        data-trip="{{ __('lakbay.trips.weekend') }}" data-day="{{ __('lakbay.trips.day_name') }}"
        @click.window="fromClick($event)" @circle-points.window="updateMembers($event.detail)" @open-map.window="open($event.detail)"
        @popstate.window="historyChanged($event)" @cancel.prevent="back()"
        aria-label="{{ __('lakbay.explore.map_view') }}" id="destination-map"
        class="m-auto h-dvh max-h-dvh w-full max-w-none overflow-hidden bg-surface text-ink backdrop:bg-ink/50 sm:h-[92dvh] sm:max-w-[min(94vw,74rem)] sm:rounded-2xl">
    <div class="flex h-full min-h-0 flex-col">
        <div class="flex flex-wrap items-center gap-2 border-b border-border-subtle p-2 sm:p-3">
            <button type="button" x-ref="back" @click="back()" class="map-action" aria-label="{{ __('lakbay.map.back') }}">
                <i class="ph ph-arrow-left" aria-hidden="true"></i><span x-show="!circle">{{ __('lakbay.map.back') }}</span>
            </button>
            <template x-if="circle">
                <div class="flex min-w-0 flex-1 items-center gap-2">
                    <div class="min-w-0 grow">
                        <strong class="block truncate" x-text="circleName"></strong>
                        <span class="block text-xs text-ink-muted" x-text="roster.length + (roster.length === 1 ? ' member' : ' members')"></span>
                    </div>
                    <span x-show="sharing" class="rounded-full bg-forest-soft px-2 py-1 text-xs font-semibold text-forest" x-text="fresh ? Math.ceil(sharing?.remaining / 60) + ' min left' : 'Check status'"></span>
                    <button class="map-action" @click="fitMembers()" aria-label="Fit members"><i class="ph ph-crosshair"></i></button>
                    <button class="map-action" @click="layersOpen=!layersOpen" :aria-expanded="layersOpen" aria-label="Map layers"><i class="ph ph-stack"></i></button>
                </div>
            </template>
            <select x-show="!circle || layersOpen" :value="category" @change="filter($event.target.value)" class="map-action min-w-0 flex-1 sm:max-w-60"
                    aria-label="{{ __('lakbay.map.category') }}">
                <option value="">{{ __('lakbay.map.category') }}</option>
                <template x-if="circle"><option value="@destinations">Destinations only</option></template>
                <template x-for="name in categories" :key="name">
                    <option :value="name" x-text="name"></option>
                </template>
            </select>
            <select x-show="!circle || layersOpen" x-ref="selector" @change="if ($event.target.value) select($event.target.value)"
                    aria-label="{{ __('lakbay.map.places') }}" class="map-action min-w-0 grow basis-full sm:basis-56">
                <option value="" :selected="!filtered.some(p => p.slug === selected)" disabled>{{ __('lakbay.map.choose') }}</option>
                <template x-for="item in filtered" :key="item.slug">
                    <option :value="item.slug" :selected="item.slug === selected" x-text="item.name"></option>
                </template>
            </select>
        </div>
        <div class="grid min-h-0 grow overflow-y-auto" :class="collapsed ? 'grid-rows-1' : circle && !place ? 'grid-rows-[minmax(9rem,1fr)_minmax(0,auto)] lg:grid-cols-[1fr_22rem] lg:grid-rows-1' : 'grid-rows-[minmax(9rem,40%)_1fr] lg:grid-cols-[1fr_25rem] lg:grid-rows-1'">
            <section class="relative isolate flex min-w-0 flex-col bg-forest-soft" aria-label="{{ __('lakbay.explore.map_view') }}">
                <div class="relative min-h-0 grow">
                    <div x-ref="canvas" :class="{ 'cursor-crosshair!': picking }" role="region" class="absolute inset-0 z-0" :inert="failedMap" aria-label="{{ __('lakbay.explore.map_view') }}"></div>
                    <p x-show="loadingMap || failedMap || !points.length" role="status"
                       class="absolute inset-0 flex items-center justify-center bg-forest-soft p-5 text-center text-sm text-forest"
                       x-text="loadingMap ? @js(__('lakbay.map.load')) : (failedMap ? @js(__('lakbay.map.failed')) : @js(__('lakbay.explore.map_empty')))"></p>
                </div>
                <div x-show="!circle && !loadingMap && !failedMap && points.length" class="flex flex-wrap gap-1 bg-surface p-1 text-xs">
                    <button type="button" class="map-action grow" @click="recenter()">
                        <i class="ph ph-crosshair" aria-hidden="true"></i>{{ __('lakbay.map.center') }}
                    </button>
                    <button type="button" class="map-action grow" @click="collapsed = !collapsed" :aria-expanded="(!collapsed).toString()" aria-controls="place-panel">
                        <i class="ph" :class="collapsed ? 'ph-caret-up' : 'ph-caret-down'" aria-hidden="true"></i>
                        <span x-text="collapsed ? @js(__('lakbay.map.show')) : @js(__('lakbay.map.hide'))"></span>
                    </button>
                </div>
            </section>
            <section class="min-h-0 overflow-y-auto overscroll-contain border-t border-border-subtle p-4 lg:border-t-0 lg:border-l"
                     id="place-panel" :class="circle && !place ? 'max-h-[36dvh] lg:max-h-none' : ''" x-show="!collapsed" x-ref="panel" aria-label="{{ __('lakbay.map.places') }}" tabindex="0">
                <template x-if="circle && !place">
                    <div class="divide-y divide-border-subtle">
                        <template x-for="person in circleRows" :key="person.id">
                            <button type="button" class="flex min-h-14 w-full items-center gap-3 py-2 text-left text-sm enabled:hover:bg-forest-soft"
                                :disabled="!person.point" @click="category='Circle members'; select(person.point.slug)">
                                <span class="grid size-8 shrink-0 place-items-center rounded-full font-semibold text-white" :style="{backgroundColor:memberColor(person.id)}" x-text="Array.from(person.name)[0]?.toUpperCase()"></span>
                                <span class="min-w-0 grow">
                                    <strong class="block truncate" x-text="person.own ? 'You' : person.name"></strong>
                                    <span class="block text-xs text-ink-muted" x-text="person.status"></span>
                                </span>
                                <span class="shrink-0 text-xs text-ink-muted" x-text="person.own && person.point ? 'Your position' : person.distance"></span>
                            </button>
                        </template>
                        <p class="pt-2 text-xs text-ink-muted" x-show="mine && companions.length > 1">Straight-line distances from your shared position</p>
                    </div>
                </template>
                <button type="button" x-show="circle && place" class="map-action mb-2" @click="memberList()">All members</button>
                <div role="status" aria-live="polite">
                    <p x-show="loading">{{ __('lakbay.map.load') }}</p>
                    <p x-show="!circle && !selected && points.length">{{ __('lakbay.map.pin') }}</p>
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
                            <p class="mt-1 font-medium text-forest" x-show="!place.member && (!place.point || !['point','entrance'].includes(place.point.kind))"
                               x-text="!place.point ? @js(__('lakbay.map.unknown')) : (place.point.kind === 'venue' ? @js(__('lakbay.map.venue')) : @js(__('lakbay.map.area')))"></p>
                            <p class="text-xs text-forest" x-show="place.point?.kind === 'entrance'">{{ __('lakbay.map.entrance') }}</p>
                        </div>
                        <template x-if="place.member">
                            <div class="space-y-1">
                                <p x-text="straightLine"></p>
                                <p x-show="place.point.own" x-text="Math.ceil(place.point.remaining / 60) + ' min remaining'"></p>
                                <p x-show="plan" x-text="'Route generated at ' + routeTime + ' to position reported at ' + new Date(routeSample).toLocaleTimeString()"></p>
                                <p x-show="plan && routeSample !== place.point.sample">A newer position is available.</p>
                                <button class="map-action" x-show="plan" @click="calculate()">Refresh route</button>
                            </div>
                        </template>
                        <div class="space-y-2" x-show="place.point && !failedMap && !loadingMap && points.length">
                            <div class="flex flex-wrap gap-1.5">
                                <button type="button" class="map-action grow" @click="if (routing) resetRoute(true); routing = !routing" :aria-expanded="routing.toString()">
                                    <i class="ph ph-path" aria-hidden="true"></i>
                                    <span x-text="routing ? @js(__('lakbay.map.close_directions')) : @js(__('lakbay.detail.directions'))"></span>
                                </button>
                                <button type="button" class="inline-flex min-h-11 grow items-center justify-center gap-1 rounded-lg bg-forest px-3 font-semibold text-white hover:bg-forest-hover"
                                        @click="locate()" :disabled="locating" aria-describedby="location-privacy">
                                    <i class="ph ph-navigation-arrow" aria-hidden="true"></i>{{ __('lakbay.map.locate') }}
                                </button>
                            </div>
                            <p id="location-privacy" class="text-xs leading-relaxed text-ink-muted">
                                <span x-show="!place.member">{{ __('lakbay.map.privacy') }}</span>
                                <span x-show="place.member">Routes use the last reported position and are calculated on this device. Tiles load for the visible area.</span>
                            </p>
                            <div x-show="routing" class="space-y-2 rounded-lg bg-forest-soft p-3">
                                <div class="flex flex-wrap gap-1">
                                    <select :value="mode" @change="mode=$event.target.value; calculate()" :disabled="locating || picking"
                                            class="map-action grow" aria-label="{{ __('lakbay.map.mode') }}">
                                        @foreach(['driving', 'walking'] as $mode)
                                            <option value="{{ $mode }}">{{ __('lakbay.map.'.$mode) }}</option>
                                        @endforeach
                                    </select>
                                    <button type="button" class="map-action grow" @click="pick()" x-show="!picking"
                                            x-text="start ? @js(__('lakbay.map.change')) : @js(__('lakbay.map.pick'))"></button>
                                    <button type="button" class="map-action grow" @click="pickCenter()" x-show="picking">{{ __('lakbay.map.use_center') }}</button>
                                </div>
                                <div role="status" class="space-y-1">
                                    <p x-show="locationError">{{ __('lakbay.map.geo') }}</p>
                                    <p x-show="picking">{{ __('lakbay.map.tap') }}</p>
                                    <p x-show="locating || routeStatus === 'loading'">{{ __('lakbay.map.load') }}</p>
                                    <p x-show="routeStatus === 'missing'">{{ __('lakbay.map.missing') }}</p>
                                    <p x-show="routeStatus === 'failed'">{{ __('lakbay.map.error_route') }}</p>
                                    <p x-show="start" x-text="(gps ? @js(__('lakbay.map.gps')) : @js(__('lakbay.map.pin_start'))) + ' → ' + place.name"></p>
                                    <p x-show="plan" class="text-lg font-semibold text-forest" x-text="plan && distance(plan.meters) + ' · ~' + Math.ceil(plan.seconds/60) + ' min'"></p>
                                </div>
                                <button type="button" x-show="routeStatus === 'failed'" @click="calculate()" class="map-action">{{ __('lakbay.map.retry') }}</button>
                                <template x-if="plan">
                                    <div class="space-y-2">
                                        <p class="text-xs">{{ __('lakbay.map.gap') }} · <span x-text="distance(plan.startGap) + ' / ' + distance(plan.endGap)"></span></p>
                                        <p class="text-xs">{{ __('lakbay.map.route') }}</p>
                                        <details>
                                            <summary class="cursor-pointer py-1 font-semibold text-forest">{{ __('lakbay.map.steps') }}</summary>
                                            <ol class="list-decimal space-y-2 pl-5">
                                                <template x-for="(item,index) in plan.steps" :key="index">
                                                    <li>
                                                        <strong x-text="turns[item.action]"></strong> ·
                                                        <span x-text="item.stairs ? @js(__('lakbay.map.stairs')) : item.name || @js(__('lakbay.map.road'))"></span>
                                                        · <span x-text="distance(item.meters)"></span>
                                                    </li>
                                                </template>
                                            </ol>
                                        </details>
                                        <p class="text-xs">© <a class="underline" href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap contributors · ODbL</a>
                                            <span x-text="plan.date"></span> · <a :href="roadAsset" download class="underline">{{ __('lakbay.map.data') }}</a>
                                        </p>
                                    </div>
                                </template>
                            </div>
                        </div>
                        <div x-show="!place.member" class="space-y-3">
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
                        <details x-show="place.description && place.description !== place.summary">
                            <summary class="cursor-pointer font-semibold text-forest">{{ __('lakbay.map.about_place') }}</summary>
                            <p x-text="place.description"></p>
                        </details>
                        <p class="font-semibold" x-text="place.price"></p>
                        <div class="flex flex-wrap gap-2">
                            <a class="map-action grow" :href="place.detail_url">{{ __('lakbay.map.details') }}</a>
                            @guest
                                <button class="map-action grow" type="button" @click="chooseDay()">{{ __('lakbay.map.trip') }}</button>
                            @endguest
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
                        <label class="block" x-show="!start && (routing || !place.point || failedMap)">
                            {{ __('lakbay.map.origin') }}
                            <input x-model="origin" type="text" maxlength="140" autocomplete="off" class="map-action w-full" placeholder="{{ __('lakbay.map.start') }}">
                        </label>
                        </div>
                    </div>
                </template>
                <a x-show="target" :href="target || null" target="_blank" rel="noopener noreferrer"
                   class="my-3 flex min-h-11 items-center justify-center gap-2 rounded-lg bg-forest px-3 text-sm font-semibold text-white hover:bg-forest-hover">
                    {{ __('lakbay.map.maps') }} <i class="ph ph-arrow-up-right" aria-hidden="true"></i>
                    <span class="sr-only">{{ __('lakbay.explore.new_tab') }}</span>
                </a>
                <template x-if="place && !place.member">
                    <div class="space-y-2 text-sm text-ink-muted">
                        <a x-show="areaUrl" class="block py-1 underline" :href="areaUrl || null" target="_blank" rel="noopener noreferrer">{{ __('lakbay.map.around') }} ↗</a>
                        <a class="block py-1 underline" :href="place.google_place" target="_blank" rel="noopener noreferrer">{{ __('lakbay.map.reviews') }} ↗</a>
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
        <template x-if="circle">
            <div class="border-t border-border-subtle p-3">
                <button x-show="sharing || !fresh" class="min-h-11 w-full rounded-lg border border-red-300 font-semibold text-red-700" @click="$dispatch('stop-circle',circle); back()">Stop sharing my location</button>
                <button x-show="!sharing && fresh" class="min-h-11 w-full rounded-lg bg-forest font-semibold text-white" @click="openConsent()">Share my location</button>
            </div>
        </template>
    </div>
</dialog>
