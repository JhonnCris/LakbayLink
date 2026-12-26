@extends('layouts.app')

@section('title', 'Explore Davao City and Samal Island | LakbayLink')

@section('content')
@php
    $photos = ($hero?->media ?? collect())->sortByDesc(fn ($photo) => str_contains($photo->file_path, 'hagimit-cascades'));
    $slides = $photos->map(fn ($photo) => [
        'src' => $photo->displayUrl(true),
        'srcset' => $photo->displayUrl().' 640w, '.$photo->displayUrl(true).' 1600w',
        'alt' => $photo->alt_text,
    ])->values()->all();
@endphp
<section class="relative isolate bg-evergreen" aria-labelledby="hero-heading"
         x-data="photoGallery(@js($slides))" @touchstart.passive="beginSwipe($event)"
         @touchend.passive="endSwipe($event)" @touchcancel="start = null">
    @if($hero)
        @php($cover = $photos->first())
        <img src="{{ $cover->displayUrl(true) }}" srcset="{{ $cover->displayUrl() }} 640w, {{ $cover->displayUrl(true) }} 1600w" sizes="100vw"
             :srcset="images[idx].srcset" :src="images[idx].src" :alt="images[idx].alt"
             fetchpriority="high" alt="{{ $cover->alt_text }}" width="1600" height="780"
             class="absolute inset-0 -z-20 size-full object-cover object-center">
    @endif
    <div class="hero-shade absolute inset-0 -z-10"></div>
    <div class="lakbay-container relative py-12 sm:py-20 lg:py-24">
        <div class="max-w-2xl">
            <p class="mb-4 flex items-center gap-2 text-xs font-semibold uppercase tracking-[.18em] text-white">
                <i class="ph ph-compass text-xl" aria-hidden="true"></i> Davao Region · Philippines
            </p>
            <h1 id="hero-heading" class="text-balance font-serif text-[clamp(2.65rem,5.4vw,5.3rem)] font-medium leading-[1.02] tracking-tight text-white">
                {{ __('lakbay.home.title') }}
            </h1>
            <p class="mt-4 mb-6 max-w-lg text-base leading-relaxed text-white sm:text-lg">{{ __('lakbay.home.subtitle') }}</p>
            <x-discovery-composer :cities="$cities" />
            <a class="mt-4 inline-flex min-h-11 items-center gap-2 font-semibold text-white underline decoration-white/70 underline-offset-4 focus-visible:outline-white" href="{{ route('explore') }}">
                {{ __('lakbay.home.browse') }} <i class="ph ph-arrow-right" aria-hidden="true"></i>
            </a>
        </div>
        @if($hero)
            <div class="mt-5 flex items-center gap-3 sm:absolute sm:right-6 sm:bottom-5">
                <a class="inline-flex min-h-11 items-center gap-2 rounded-md bg-evergreen/90 px-3 text-xs text-white hover:underline focus-visible:outline-white" href="{{ route('destinations.show', $hero->slug) }}#credits">
                    <i class="ph ph-camera text-base" aria-hidden="true"></i> {{ $hero->official_name }}
                    <span class="sr-only"> · {{ __('lakbay.detail.photo_credits') }}</span>
                </a>
                @if(count($slides) > 1)
                    <x-photo-arrows compact />
                @endif
            </div>
        @endif
    </div>
</section>

<div class="lakbay-container">
    <section id="categories" class="scroll-mt-24 border-b border-border-strong py-9 sm:py-12">
        <h2 class="mb-5 font-serif text-3xl sm:text-4xl">{{ __('lakbay.home.categories') }}</h2>
        <nav aria-label="Browse by category" class="grid grid-cols-2 gap-x-4 gap-y-3 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ($categories as $category)
                <a href="{{ route('explore', ['cat' => $category->slug]) }}" class="flex min-h-12 items-center gap-2 text-sm font-semibold text-forest hover:underline">
                    <i class="ph {{ $category->icon_name ?: 'ph-map-pin' }} shrink-0 text-2xl text-terracotta-ink" aria-hidden="true"></i>
                    {{ \Illuminate\Support\Facades\Lang::has('lakbay.categories.'.$category->slug) ? __('lakbay.categories.'.$category->slug) : $category->name }}
                </a>
            @endforeach
            <a class="flex min-h-12 items-center gap-2 text-sm font-semibold text-forest hover:underline" href="{{ route('explore', ['q' => 'Mount Puting Bato']) }}"><i class="ph ph-mountains text-2xl text-terracotta-ink" aria-hidden="true"></i>Mountains &amp; hiking</a>
            <a class="flex min-h-12 items-center gap-2 text-sm font-semibold text-forest hover:underline" href="{{ route('explore', ['q' => 'Hagimit Falls']) }}"><i class="ph ph-waves text-2xl text-terracotta-ink" aria-hidden="true"></i>Waterfalls</a>
        </nav>
    </section>
    <section class="py-10">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-serif text-3xl sm:text-4xl">{{ __('lakbay.home.featured') }}</h2>
            <a href="{{ route('explore') }}" class="inline-flex min-h-10 items-center gap-2 text-sm font-semibold text-forest hover:underline">{{ __('lakbay.home.explore_all') }} <i class="ph ph-arrow-right" aria-hidden="true"></i></a>
        </div>
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @forelse($featured as $place)
                <article class="group">
                    @php($gallery = $place->media->map(fn ($photo) => ['src' => $photo->displayUrl(), 'alt' => $photo->alt_text])->values()->all())
                    <x-image-gallery :place="$place" :images="$gallery" :href="route('destinations.show', $place->slug)" aspect-class="aspect-[4/3]" />
                    <a class="block" href="{{ route('destinations.show', $place->slug) }}">
                        <p class="mt-4 text-xs font-semibold text-terracotta-ink">{{ $place->city->name }} · {{ $place->primaryCategory?->name }}</p>
                        <h3 class="mt-2 font-serif text-2xl leading-tight text-evergreen group-hover:underline">{{ $place->official_name }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-ink-muted">{{ $place->visitorSummary() }}</p>
                    </a>
                </article>
            @empty
                <p class="col-span-full text-ink-muted">{{ __('lakbay.explore.empty_catalog_title') }}</p>
            @endforelse
        </div>
    </section>
    <section class="border-t border-border-strong py-10">
        <h2 class="mb-5 font-serif text-3xl sm:text-4xl">{{ __('lakbay.home.locations') }}</h2>
        <div class="grid gap-5 sm:grid-cols-2">
            @foreach($cities as $city)
                @php($scene = $locations->get($city->id))
                <a href="{{ route('explore', ['area' => $city->slug]) }}" class="group relative isolate flex min-h-48 items-end justify-between gap-3 overflow-hidden rounded-lg bg-evergreen p-5 text-white lg:min-h-72 lg:p-7">
                    @if($scene)
                        <img loading="lazy" src="{{ $scene->media->first()->displayUrl() }}" alt="{{ $scene->media->first()->alt_text }}" width="640" height="420" class="absolute inset-0 -z-20 size-full object-cover">
                        <span class="absolute inset-0 -z-10 bg-linear-to-t from-black/85 via-black/30 to-transparent"></span>
                    @endif
                    <span class="font-serif text-3xl group-hover:underline">{{ $city->name }}</span>
                    <i class="ph ph-arrow-up-right text-3xl" aria-hidden="true"></i>
                </a>
            @endforeach
        </div>
    </section>
    @if($experiences->isNotEmpty() || $collections->isNotEmpty())
        <section class="pb-10">
            <h2 class="mb-5 font-serif text-3xl sm:text-4xl">{{ __('lakbay.home.inspiration_heading') }}</h2>
            <div class="grid gap-6 lg:grid-cols-3">
                @foreach($experiences as $place)
                    <a href="{{ route('destinations.show', $place->slug) }}" class="group flex items-start gap-4 border-t border-border-strong pt-5">
                        <img loading="lazy" src="{{ $place->media->first()->displayUrl() }}" width="104" height="120" class="h-28 w-24 shrink-0 rounded-md object-cover" alt="{{ $place->media->first()->alt_text }}">
                        <div>
                            <h3 class="font-serif text-xl leading-tight text-evergreen group-hover:underline">{{ $place->official_name }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-ink-muted">{{ $place->visitorSummary() }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
            <div class="flex flex-wrap gap-x-5">
                @foreach ($collections as $collection)
                    <a href="{{ url($collection->target_url) }}" class="inline-flex min-h-11 items-center text-sm font-medium text-forest underline underline-offset-4">{{ $collection->title }}</a>
                @endforeach
            </div>
        </section>
    @endif
    <section class="flex flex-wrap items-center justify-between gap-5 rounded-lg bg-evergreen px-6 py-8 text-white sm:px-10">
        <div class="max-w-xl">
            <h2 class="font-serif text-3xl sm:text-4xl">{{ __('lakbay.home.plan') }}</h2>
            <p class="mt-3 leading-relaxed text-canvas">{{ __('lakbay.home.trip') }}</p>
        </div>
        <a href="{{ auth()->check() ? route('trips.index') : route('trips.guest') }}" class="inline-flex min-h-12 items-center gap-3 rounded-md bg-canvas px-5 font-semibold text-evergreen hover:underline focus-visible:outline-white">
            <i class="ph ph-map-trifold text-2xl" aria-hidden="true"></i>{{ __('lakbay.nav.trips') }} <i class="ph ph-arrow-right" aria-hidden="true"></i>
        </a>
    </section>
    <section class="mt-10 max-w-2xl">
        <h2 class="font-serif text-3xl">{{ __('lakbay.footer.about') }}</h2>
        <p class="mt-3 text-ink-muted">{{ __('lakbay.home.about') }} {{ __('lakbay.home.trust') }}</p>
        <a class="mt-2 inline-flex min-h-11 items-center text-sm font-semibold text-forest underline" href="{{ route('info.recommendations') }}">{{ __('lakbay.footer.how_recommendations') }}</a>
    </section>
    <details class="mt-5 text-xs leading-relaxed text-ink-muted" id="photo-credits">
            <summary class="cursor-pointer py-3">{{ __('lakbay.detail.photo_credits') }}</summary>
            <p>{{ __('lakbay.detail.photo_resized') }}</p>
            @foreach(collect([$hero])->filter()->concat($featured)->concat($locations)->concat($experiences)->unique('id') as $place)
                <p class="py-1">{{ $place->official_name }} · {{ $place->media->pluck('attribution')->unique()->implode(', ') }} ·
                    <a class="underline" href="{{ route('destinations.show', $place->slug) }}#credits">{{ __('lakbay.detail.photo_credits') }}</a>
                </p>
            @endforeach
    </details>
</div>
@endsection
