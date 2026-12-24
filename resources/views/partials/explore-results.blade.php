@php
    $activeCurrency = session('lakbay_currency', request()->cookie('lakbay_currency', 'PHP'));
    $savedSlugs = auth()->check()
        ? \Illuminate\Support\Facades\DB::table('saved_destinations')->where('user_id', auth()->id())->pluck('destination_id')->toArray()
        : [];
@endphp

@if ($destinations->isEmpty())
    <div class="rounded-lg border border-border-subtle bg-surface p-8 text-center">
        <i class="ph ph-compass text-3xl text-ink-muted" aria-hidden="true"></i>
        <h2 class="mt-2 font-serif text-xl font-medium text-ink">{{ __('lakbay.explore.no_matches_title') }}</h2>
        <p class="mx-auto mt-1 max-w-md text-sm text-ink-muted">
            {{ __('lakbay.explore.no_matches_body') }}
        </p>
        <a href="{{ route('explore') }}" class="mt-4 inline-flex min-h-11 items-center rounded-md bg-forest px-5 text-sm font-semibold text-white hover:bg-forest-hover">
            {{ __('lakbay.explore.show_all') }}
        </a>
    </div>
@else
    <div class="grid gap-5" :class="showMap ? 'sm:grid-cols-2' : 'sm:grid-cols-2 lg:grid-cols-3'">
        @foreach ($destinations as $dest)
            @php
                $galleryImages = $dest->media->map(fn ($m) => [
                    'src' => asset($m->file_path),
                    'alt' => $m->alt_text ?: $dest->official_name,
                ])->values()->all();
                if ($galleryImages === []) {
                    $galleryImages = [['src' => $dest->primary_image, 'alt' => $dest->official_name]];
                }
                $primaryPrice = $dest->prices->first();
                $fxHint = ($activeCurrency !== 'PHP' && $primaryPrice)
                    ? \App\Domains\Shared\Support\CurrencyFormatter::estimatedConversion((float) $primaryPrice->min_amount, $primaryPrice->max_amount ? (float) $primaryPrice->max_amount : null, $activeCurrency)
                    : null;
                $isSavedInitial = auth()->check() ? in_array($dest->id, $savedSlugs, true) : false;
            @endphp

            <article class="group relative flex flex-col overflow-hidden rounded-xl border border-border-subtle bg-surface transition-all duration-200 hover:-translate-y-0.5 hover:border-forest/50 hover:shadow-md">
                <div class="relative">
                    <x-image-gallery :images="$galleryImages" aspect-class="h-48" rounded-class="rounded-none" />

                    {{-- Independent Bookmark button (top-right) --}}
                    <button
                        type="button"
                        x-data="{
                            saved: @js($isSavedInitial),
                            slug: @js($dest->slug),
                            init() {
                                @guest
                                try {
                                    const list = JSON.parse(localStorage.getItem('lakbay_saved_slugs') || '[]');
                                    this.saved = Array.isArray(list) && list.includes(this.slug);
                                } catch {}
                                @endguest
                            },
                            async toggle() {
                                @auth
                                const res = await fetch(`/api/saved/${encodeURIComponent(this.slug)}/toggle`, {
                                    method: 'POST',
                                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' }
                                });
                                if (res.ok) {
                                    const data = await res.json();
                                    this.saved = !!data.saved;
                                }
                                @else
                                try {
                                    let list = JSON.parse(localStorage.getItem('lakbay_saved_slugs') || '[]');
                                    if (!Array.isArray(list)) list = [];
                                    if (list.includes(this.slug)) {
                                        list = list.filter(s => s !== this.slug);
                                        this.saved = false;
                                    } else {
                                        list.push(this.slug);
                                        this.saved = true;
                                    }
                                    localStorage.setItem('lakbay_saved_slugs', JSON.stringify(list));
                                } catch {}
                                @endauth
                            }
                        }"
                        @click.stop.prevent="toggle()"
                        :aria-pressed="saved.toString()"
                        aria-label="Save {{ $dest->official_name }}"
                        class="lakbay-glass-pill absolute right-2.5 top-2.5 z-20 inline-flex h-9 w-9 items-center justify-center rounded-full text-ink hover:text-forest cursor-pointer"
                    >
                        <i :class="saved ? 'ph-fill ph-bookmark-simple text-forest' : 'ph ph-bookmark-simple'" class="text-base" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="flex flex-1 flex-col justify-between gap-3 p-4">
                    <div>
                        <p class="text-xs font-medium text-ink-muted">
                            {{ $dest->primaryCategory?->name }} · {{ $dest->city?->name }}
                        </p>
                        <h2 class="mt-1 font-serif text-xl font-medium leading-snug text-ink">
                            {{-- Stretched link makes the whole card cleanly navigable via click and keyboard --}}
                            <a href="{{ route('destinations.show', $dest->slug) }}" class="after:absolute after:inset-0 after:z-10 hover:text-forest focus:outline-none">
                                {{ $dest->official_name }}
                            </a>
                        </h2>
                        <p class="mt-1.5 text-sm text-ink-muted line-clamp-2">{{ $dest->summary }}</p>
                    </div>

                    <div class="space-y-2.5" x-data="{ whyOpen: false }">
                        <div class="relative z-20 rounded-md border border-border-subtle/80 bg-canvas/80 px-2.5 py-1.5 text-xs text-ink-muted">
                            <div class="flex items-start justify-between gap-2">
                                <span>{{ $dest->getAttribute('match_explanation') }}</span>
                                @if (!empty($dest->getAttribute('why_details')))
                                    <button
                                        type="button"
                                        @click.stop.prevent="whyOpen = !whyOpen"
                                        :aria-expanded="whyOpen.toString()"
                                        class="shrink-0 font-semibold text-forest underline underline-offset-2 hover:text-ink cursor-pointer"
                                    >
                                        {{ __('lakbay.explore.why') }}
                                    </button>
                                @endif
                            </div>
                            <ul x-show="whyOpen" x-cloak class="mt-2 space-y-1 border-t border-border-subtle pt-1.5 text-[11px] font-normal text-ink">
                                @foreach ($dest->getAttribute('why_details') ?? [] as $wd)
                                    <li><strong>{{ $wd['dimension'] }}:</strong> {{ $wd['detail'] }}</li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="relative z-20 flex items-center justify-between gap-2 border-t border-border-subtle pt-2.5 text-xs">
                            <div>
                                <span class="font-semibold text-ink">{{ $dest->formatted_price }}</span>
                                @if ($fxHint)
                                    <span class="block text-[11px] text-ink-muted">{{ $fxHint }}</span>
                                @endif
                            </div>
                            <button
                                type="button"
                                @click.stop.prevent="toggleCompare(@js($dest->slug))"
                                class="inline-flex min-h-9 items-center gap-1 rounded-md border border-border-subtle px-2.5 font-medium cursor-pointer"
                                :class="compareSlugs.includes(@js($dest->slug)) ? 'border-forest bg-forest-soft text-forest-soft-ink' : 'bg-surface text-ink-muted hover:border-border-strong hover:text-ink'"
                            >
                                <i class="ph ph-scales text-sm" aria-hidden="true"></i>
                                <span x-text="compareSlugs.includes(@js($dest->slug)) ? @js(__('lakbay.explore.added')) : @js(__('lakbay.explore.compare'))">{{ __('lakbay.explore.compare') }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    <div class="mt-8">
        {{ $destinations->links('components.pagination') }}
    </div>
@endif

@if (isset($needsConfirmation) && $needsConfirmation->isNotEmpty())
    <section class="mt-10 border-t border-border-subtle pt-7" aria-label="Places requiring confirmation">
        <h2 class="font-serif text-xl font-medium text-ink">May fit — needs confirmation</h2>
        <p class="mt-1 text-xs text-ink-muted">
            These published places match your general search, but one or more of your required details is not yet confirmed.
        </p>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($needsConfirmation as $item)
                <article class="flex flex-col justify-between rounded-lg border border-dashed border-border-strong bg-surface p-4">
                    <div>
                        <p class="text-xs text-ink-muted">{{ $item->primaryCategory?->name }} · {{ $item->city?->name }}</p>
                        <h3 class="mt-0.5 font-serif text-lg font-medium text-ink">
                            <a href="{{ route('destinations.show', $item->slug) }}" class="hover:text-forest">{{ $item->official_name }}</a>
                        </h3>
                        <ul class="mt-2 space-y-1 text-xs text-ink-muted">
                            @foreach ($item->getAttribute('unconfirmed_requirements') ?? [] as $note)
                                <li class="flex items-start gap-1.5">
                                    <i class="ph ph-question mt-0.5 shrink-0" aria-hidden="true"></i>
                                    <span>{{ $note }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="mt-3 flex items-center justify-between border-t border-border-subtle pt-2.5 text-xs">
                        <span class="font-semibold text-ink">{{ $item->formatted_price }}</span>
                        <a href="{{ route('destinations.show', $item->slug) }}" class="font-semibold text-forest hover:underline">View details</a>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@endif
