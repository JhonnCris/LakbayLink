@extends('layouts.app')

@section('title', $destination->official_name . ' — LakbayLink')

@section('content')
<div class="relative overflow-x-clip">
    <x-cartographic-bg variant="heading" />
    <div class="lakbay-container relative z-10 py-6 sm:py-8">
    <nav aria-label="Breadcrumb" class="mb-4 flex flex-wrap items-center gap-1.5 text-xs text-ink-muted">
        <a href="{{ route('home') }}" class="hover:text-ink">Discover</a>
        <i class="ph ph-caret-right text-[10px]" aria-hidden="true"></i>
        <a href="{{ route('explore', ['area' => $destination->city?->slug]) }}" class="hover:text-ink">{{ $destination->city?->name }}</a>
        <i class="ph ph-caret-right text-[10px]" aria-hidden="true"></i>
        <span aria-current="page" class="text-ink">{{ $destination->official_name }}</span>
    </nav>

    <div class="mb-5">
        <div class="flex flex-wrap items-center gap-2 text-xs font-semibold text-forest">
            <span>{{ $destination->primaryCategory?->name }}</span>
            @foreach ($destination->categories->where('id', '!=', $destination->primary_category_id) as $extraCat)
                <span class="text-ink-muted">· {{ $extraCat->name }}</span>
            @endforeach
        </div>
        <h1 class="mt-1 font-serif text-[clamp(1.85rem,3vw,2.55rem)] font-medium leading-tight text-ink">
            {{ $destination->official_name }}
        </h1>
        <p class="mt-1 flex items-center gap-1.5 text-sm text-ink-muted">
            <i class="ph ph-map-pin text-base text-forest" aria-hidden="true"></i>
            <span>{{ $destination->address_line ?? $destination->city?->name }}</span>
        </p>
    </div>

    @include('business.public-details')
    <!-- Responsive Shared Photo Gallery -->
    @php
        $detailGallery = $destination->media->map(fn ($m) => [
            'src' => $m->displayUrl(detail: true),
            'alt' => $m->alt_text ?: $destination->official_name,
        ])->values()->all();
        foreach ($businessPhotos as $image) {
            $detailGallery[] = [
                'src' => route('business.photo', $image->id),
                'alt' => json_decode($image->proposal)->caption ?? $destination->official_name,
            ];
        }
        if ($detailGallery === []) {
            $detailGallery = [['src' => $destination->primary_image, 'alt' => $destination->official_name]];
        }
    @endphp
    <div class="mb-8">
        <x-image-gallery :images="$detailGallery" :eager="true" aspect-class="h-64 sm:h-80 lg:h-[410px]" rounded-class="rounded-xl" />

    </div>

    <div class="grid gap-8 lg:grid-cols-[1.55fr_1fr] lg:items-start">
        <div class="space-y-8 min-w-0">
            <section class="border-b border-border-subtle pb-6">
                <h2 class="font-serif text-xl font-medium text-ink">{{ __('lakbay.detail.overview') }}</h2>
                <p class="mt-2 text-[0.95rem] leading-relaxed text-ink">{{ $destination->visitorDescription() }}</p>
            </section>

            @php($details = collect($destination->category_attributes)->except(['services','social']))
            @if ($details->isNotEmpty())
                <section class="border-b border-border-subtle pb-6">
                    <h2 class="font-serif text-xl font-medium text-ink">Good to know</h2>
                    <dl class="mt-3 grid gap-3 sm:grid-cols-2">
                        @foreach ($details as $label => $value)
                            <div class="rounded-md border border-border-subtle bg-surface px-3.5 py-2.5">
                                <dt class="text-xs font-medium text-ink-muted capitalize">{{ str_replace('_', ' ', $label) }}</dt>
                                <dd class="mt-0.5 text-sm font-semibold text-ink">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endif

            @if ($destination->amenities->isNotEmpty())
                <section class="border-b border-border-subtle pb-6">
                    <h2 class="font-serif text-xl font-medium text-ink">Facilities &amp; amenities</h2>
                    <ul class="mt-3 grid gap-2.5 sm:grid-cols-2 text-sm">
                        @foreach ($destination->amenities as $amenity)
                            @php($status = $amenity->pivot->confirmation_status)
                            <li class="flex items-center gap-2 rounded-md border border-border-subtle bg-surface px-3 py-2">
                                @if ($status === 'confirmed_yes')
                                    <i class="ph-fill ph-check-circle text-forest shrink-0" aria-hidden="true"></i>
                                    <span class="font-medium text-ink">{{ $amenity->name }}</span>
                                    <span class="ml-auto text-xs text-forest">Available</span>
                                @elseif ($status === 'confirmed_no')
                                    <i class="ph ph-x-circle text-ink-muted shrink-0" aria-hidden="true"></i>
                                    <span class="text-ink-muted">{{ $amenity->name }}</span>
                                    <span class="ml-auto text-xs text-ink-muted">Unavailable</span>
                                @else
                                    <i class="ph ph-question text-ink-muted shrink-0" aria-hidden="true"></i>
                                    <span class="text-ink-muted">{{ $amenity->name }}</span>
                                    <span class="ml-auto text-xs text-ink-muted">Unconfirmed</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($destination->accessibility_notes)
                <section class="border-b border-border-subtle pb-6">
                    <h2 class="font-serif text-xl font-medium text-ink">{{ __('lakbay.detail.access_notes') }}</h2>
                    <p class="mt-2 text-sm text-ink-muted">{{ $destination->accessibility_notes }}</p>
                </section>
            @endif

            @if ($destination->policies)
                <section class="border-b border-border-subtle pb-6">
                    <h2 class="font-serif text-xl font-medium text-ink">{{ rtrim(__('lakbay.detail.policies'), ':') }}</h2>
                    <p class="mt-2 text-sm text-ink-muted">{{ $destination->policies }}</p>
                </section>
            @endif

            @if ($destination->transportation_guidance)
                <section class="border-b border-border-subtle pb-6">
                    <h2 class="font-serif text-xl font-medium text-ink">{{ rtrim(__('lakbay.detail.transportation'), ':') }}</h2>
                    <p class="mt-2 text-sm text-ink-muted">{{ $destination->transportation_guidance }}</p>
                </section>
            @endif


        </div>

        <aside class="min-w-0 rounded-lg border border-border-subtle bg-surface p-5 space-y-4 lg:sticky lg:top-6" aria-label="Essential details">
            <h2 class="font-serif text-lg font-medium text-ink">Key details</h2>
            <dl class="divide-y divide-border-subtle text-sm">
                <div class="flex flex-wrap justify-between gap-2 py-2.5">
                    <dt class="text-ink-muted">Estimated price</dt>
                    <dd class="font-semibold text-ink text-right">{{ $destination->formatted_price }}</dd>
                </div>
                <div class="flex flex-wrap justify-between gap-2 py-2.5">
                    <dt class="text-ink-muted">Status</dt>
                    <dd class="font-medium text-ink capitalize">{{ str_replace('_', ' ', $destination->operating_status) }}</dd>
                </div>
                <div class="flex flex-wrap justify-between gap-2 py-2.5">
                    <dt class="text-ink-muted">Area</dt>
                    <dd class="text-ink text-right">{{ $destination->city?->name }}</dd>
                </div>
                @foreach(['contact_phone','contact_email'] as $contact)
                    @if($destination->$contact)
                        <div class="flex flex-wrap justify-between gap-2 py-2.5">
                            <dt>{{ __('business.'.$contact) }}</dt><dd class="min-w-0 break-all">{{ $destination->$contact }}</dd>
                        </div>
                    @endif
                @endforeach
                @if($destination->verification_status!=='disputed' && $destination->operatingHours->isNotEmpty())
                    <div class="py-2.5"><dt>{{ __('business.hours') }}</dt>
                    <dd>@foreach($destination->operatingHours->sortBy('day_of_week') as $hours)
                        @if($hours->is_closed || $hours->is_24_hours || ($hours->opens_at && $hours->closes_at))
                            <div class="flex justify-between gap-2"><span>{{ explode(',',__('business.days'))[$hours->day_of_week] }}</span>
                            <span>{{ $hours->is_closed ? __('business.closed') : ($hours->is_24_hours?'24h':substr($hours->opens_at,0,5).'–'.substr($hours->closes_at,0,5)) }}</span></div>
                        @endif
                    @endforeach</dd></div>
                @else
                    <div class="py-3 text-ink-muted"><dt>Hours</dt><dd>Opening hours not yet available</dd></div>
                @endif
                @if ($destination->safe_website_url)
                    <div class="flex justify-between gap-4 py-2.5">
                        <dt class="text-ink-muted">Website</dt>
                        <dd>
                            <a href="{{ $destination->safe_website_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-medium text-forest hover:underline">
                                Visit official website <i class="ph ph-arrow-square-out text-xs" aria-hidden="true"></i>
                            </a>
                        </dd>
                    </div>
                @endif
            </dl>

            <div class="space-y-2.5">
                <button
                    type="button"
                    x-data="savePlace(@js($destination->slug), @js(auth()->check()), @js($isSaved))"
                    @click="toggle()"
                    :aria-pressed="saved.toString()"
                    class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-md bg-forest px-4 text-sm font-semibold text-white hover:bg-forest-hover cursor-pointer"
                >
                    <i class="text-base" :class="saved ? 'ph-fill ph-bookmark-simple' : 'ph ph-bookmark-simple'" aria-hidden="true"></i>
                    <span x-text="saved ? 'Saved to shortlist' : 'Save place'">Save place</span>
                </button>
                @guest
                    <p class="text-xs leading-relaxed text-ink-muted">Saved places stay in this tab until you close it.
                        @unless(config('app.browse_only'))
                            <a class="underline text-forest" href="{{ route('login', ['intended' => route('destinations.show', $destination->slug)]) }}">Sign in</a> to save places across devices.
                        @endunless
                    </p>
                @endguest
                <a href="{{ route('compare', ['items' => $destination->slug]) }}" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-md border border-border-strong bg-canvas px-4 text-sm font-semibold text-ink hover:border-forest">
                    <i class="ph ph-scales text-base" aria-hidden="true"></i>
                    Compare with others
                </a>
            </div>
        </aside>
    </div>

    @if ($related->isNotEmpty())
        <section class="mt-12 border-t border-border-subtle pt-8" aria-label="Related destinations">
            <h2 class="mb-4 font-serif text-2xl font-medium text-ink">Nearby &amp; related</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($related as $item)
                    <a href="{{ route('destinations.show', $item->slug) }}" class="flex min-w-0 items-center gap-3 rounded-lg border border-border-subtle bg-surface p-2.5 hover:border-border-strong">
                        @if ($item->primary_image)
                            <img src="{{ $item->primary_image }}" alt="{{ $item->official_name }}" loading="lazy" class="h-16 w-20 shrink-0 rounded-md object-cover">
                        @else
                            <div class="flex h-16 w-20 shrink-0 items-center justify-center rounded-md bg-surface-warm text-sage">
                                <i class="ph ph-image text-lg" aria-hidden="true"></i>
                            </div>
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-ink">{{ $item->official_name }}</p>
                            <p class="truncate text-xs text-ink-muted">{{ $item->city?->name }} · {{ $item->formatted_price }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
    <section id="credits" class="mt-12 scroll-mt-24 border-t border-border-strong pt-6 text-sm leading-relaxed text-ink-muted">
        <h2 class="mb-2 font-serif text-xl text-ink">{{ __('lakbay.detail.source_evidence') }}</h2>
        <p class="max-w-3xl">LakbayLink is an independent travel guide. We summarize information from tourism offices, operators and other sources. Hours, fees and availability can change. Confirm details with the destination before visiting.</p>
        @if($destination->verification_status === 'disputed')
            <p class="mt-2 font-semibold">Some details are in dispute. Contact the destination before making plans.</p>
        @elseif($destination->last_verified_at)
            <p class="mt-2">Information last checked {{ $destination->last_verified_at->format('j F Y') }}</p>
        @endif
        <ul class="flex flex-wrap gap-x-5">
            @foreach($sources as $source)
                <li><a class="inline-flex min-h-10 items-center underline" rel="noreferrer" href="{{ $source }}">{{ parse_url($source, PHP_URL_HOST) }} ({{ $loop->iteration }})</a></li>
            @endforeach
        </ul>
        @if ($destination->media->isNotEmpty())
            <details open class="mt-2 text-xs leading-relaxed text-ink-muted">
                <summary class="cursor-pointer py-2 font-medium text-forest">{{ __('lakbay.detail.photo_credits') }}</summary>
                @if ($destination->media->contains(fn ($photo) => str_ends_with($photo->displayUrl(true), '.details.webp')))
                    <p>{{ __('lakbay.detail.photo_resized') }}</p>
                @endif
                <ol class="list-decimal space-y-2 ps-5 wrap-anywhere">
                    @foreach ($destination->media as $photo)
                        @php($license = $licenses->get($photo->media_license_id))
                        <li>
                            {{ $photo->attribution }}
                            @if (filter_var($photo->source_url, FILTER_VALIDATE_URL) && str_starts_with($photo->source_url, 'https://'))
                                <a class="underline" href="{{ $photo->source_url }}" rel="noreferrer">{{ __('lakbay.detail.photo_source') }}</a>
                            @endif
                            @if (filter_var($license?->license_url, FILTER_VALIDATE_URL) && str_starts_with($license->license_url, 'https://'))
                                <a class="underline" href="{{ $license->license_url }}" rel="noreferrer">{{ $license->name }}</a>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </details>
        @endif
    </section>
    </div>
</div>
@endsection
