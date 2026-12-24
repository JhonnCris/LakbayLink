@extends('layouts.app')

@section('title', 'LakbayLink — Find your kind of escape')

@section('content')
<div class="lakbay-container">
    <section class="pt-8 pb-4 sm:pt-10" aria-label="Search and discovery">
        <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="max-w-xl min-w-0">
                <p class="mb-1.5 text-xs font-semibold uppercase tracking-[0.08em] text-ink-muted">
                    {{ __('lakbay.home.kicker') }}
                </p>
                <h1 class="font-serif text-[clamp(1.9rem,3.4vw,2.7rem)] font-medium leading-[1.12] tracking-tight text-ink">
                    {{ __('lakbay.home.title') }}
                </h1>
                <p class="mt-2 text-[0.96rem] text-ink-muted">
                    {{ __('lakbay.home.subtitle') }}
                </p>
            </div>

            <div class="flex flex-col items-start gap-1 sm:items-end">
                <label for="region-context" class="text-xs text-ink-muted">{{ __('lakbay.home.exploring') }}</label>
                <form action="{{ route('explore') }}" method="get" class="inline-flex items-center gap-1.5 rounded-md border border-border-subtle bg-surface px-3 min-h-11">
                    <i class="ph ph-map-pin text-sm text-forest" aria-hidden="true"></i>
                    <select id="region-context" name="area" onchange="if(this.value) this.form.submit()" class="bg-transparent text-sm font-semibold text-ink focus:outline-none cursor-pointer">
                        <option value="">Davao Region (All)</option>
                        @foreach ($cities as $city)
                            <option value="{{ $city->slug }}">{{ $city->name }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>

        <x-discovery-composer />

        <nav aria-label="Browse by category" class="mt-4 flex gap-6 overflow-x-auto border-b border-border-subtle">
            <a href="{{ route('explore') }}" class="inline-flex min-h-11 shrink-0 items-center border-b-2 border-forest text-sm font-medium text-ink">
                {{ __('lakbay.categories.all') }}
            </a>
            @foreach ($categories as $category)
                <a href="{{ route('explore', ['cat' => $category->slug]) }}" class="inline-flex min-h-11 shrink-0 items-center gap-1.5 border-b-2 border-transparent text-sm font-medium text-ink-muted hover:text-ink">
                    @if ($category->icon_name)
                        <i class="ph {{ $category->icon_name }} text-base" aria-hidden="true"></i>
                    @endif
                    <span>{{ $category->name }}</span>
                </a>
            @endforeach
        </nav>
    </section>

    @if ($leadCollection || $sideCollections->isNotEmpty())
        <section class="pt-8" aria-label="Featured inspiration">
            <div class="mb-4 flex items-baseline justify-between gap-4">
                <h2 class="font-serif text-2xl font-medium text-ink">{{ __('lakbay.home.inspiration_heading') }}</h2>
                <a href="{{ route('explore') }}" class="inline-flex min-h-11 items-center gap-1 text-sm font-semibold text-forest hover:underline">
                    <span>{{ __('lakbay.home.explore_all') }}</span>
                    <i class="ph ph-arrow-up-right text-sm" aria-hidden="true"></i>
                </a>
            </div>

            <div class="grid gap-5 lg:grid-cols-[1.35fr_1fr]">
                @if ($leadCollection)
                    <a href="{{ url($leadCollection->target_url) }}" class="group relative block min-h-[290px] overflow-hidden rounded-lg bg-surface-warm lg:min-h-[410px]">
                        <img src="{{ asset($leadCollection->cover_image_path) }}" alt="{{ $leadCollection->cover_alt_text }}" loading="eager" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.02]">
                        <div class="absolute inset-x-3 bottom-3 rounded-md bg-canvas/95 p-4 sm:inset-x-auto sm:left-5 sm:bottom-5 sm:max-w-sm">
                            @if ($leadCollection->kicker)
                                <span class="text-[0.72rem] font-semibold uppercase tracking-[0.06em] text-forest">{{ $leadCollection->kicker }}</span>
                            @endif
                            <h3 class="mt-1 font-serif text-xl font-medium text-ink">{{ $leadCollection->title }}</h3>
                            <p class="mt-0.5 text-sm text-ink-muted">{{ $leadCollection->summary }}</p>
                        </div>
                    </a>
                @endif

                <div class="grid gap-5">
                    @foreach ($sideCollections as $col)
                        <a href="{{ url($col->target_url) }}" class="group grid gap-2.5">
                            <div class="h-40 overflow-hidden rounded-lg bg-surface-warm">
                                <img src="{{ asset($col->cover_image_path) }}" alt="{{ $col->cover_alt_text }}" loading="lazy" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.02]">
                            </div>
                            <div>
                                <h3 class="text-base font-semibold text-ink">{{ $col->title }}</h3>
                                <p class="text-sm text-ink-muted">{{ $col->summary }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($experienceCollections->isNotEmpty())
        <section class="pt-10" aria-label="Explore by experience">
            <h2 class="mb-4 font-serif text-2xl font-medium text-ink">{{ __('lakbay.home.experience_heading') }}</h2>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($experienceCollections as $col)
                    <a href="{{ url($col->target_url) }}" class="group grid gap-2.5">
                        <div class="h-48 overflow-hidden rounded-lg bg-surface-warm">
                            <img src="{{ asset($col->cover_image_path) }}" alt="{{ $col->cover_alt_text }}" loading="lazy" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.02]">
                        </div>
                        <div>
                            <h3 class="text-base font-semibold text-ink">{{ $col->title }}</h3>
                            <p class="text-sm text-ink-muted">{{ $col->summary }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
