@extends('layouts.app')

@php($heading = $recent ? 'Recently viewed' : 'Saved places')
@section('title', $heading.' — LakbayLink')

@section('content')
<div class="lakbay-container py-8" x-data="{ query: '', city: '' }">
    <div class="mb-6 flex flex-wrap items-baseline justify-between gap-3">
        <div>
            <h1 class="font-serif text-3xl font-medium text-ink">{{ $heading }}</h1>
            <p class="mt-1 text-sm text-ink-muted">{{ $recent ? 'The last 20 places you opened in this signed-in session. Clearing this list keeps your saved places.' : 'Your private shortlist of destinations across Davao & Samal.' }}</p>
        </div>
        <a href="{{ route('explore') }}" class="text-sm font-semibold text-forest hover:underline">Explore more</a>
    </div>

    <nav class="mb-5 flex flex-wrap items-center gap-3" aria-label="Place lists">
        @foreach(['saved.index'=>'Saved places', 'recent.index'=>'Recently viewed'] as $route=>$label)
            <a href="{{ route($route) }}" class="{{ request()->routeIs($route) ? 'll-primary' : 'map-action' }}" @if(request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
        @if($recent && $destinations->isNotEmpty())
            <form method="post" class="ml-auto" data-confirm="Clear your recently viewed list?" action="{{ route('recent.destroy') }}">
                @csrf @method('DELETE')
                <button class="min-h-11 text-sm font-semibold text-red-800">Clear history</button>
            </form>
        @endif
    </nav>
    @if ($destinations->isEmpty())
        <div class="rounded-lg border border-border-subtle bg-surface p-8 text-center">
            <i class="ph ph-bookmark-simple text-3xl text-ink-muted" aria-hidden="true"></i>
            <p class="mt-2 font-serif text-xl text-ink">{{ $recent ? 'No recently viewed places' : 'No saved places yet' }}</p>
            <p class="mt-1 text-sm text-ink-muted">{{ $recent ? 'Open a destination to find it here again.' : 'Tap the bookmark icon on any destination to save it here.' }}</p>
            <a href="{{ route('explore') }}" class="mt-4 inline-flex min-h-11 items-center rounded-md bg-forest px-5 text-sm font-semibold text-white hover:bg-forest-hover">Browse places</a>
        </div>
    @else
        <div class="mb-5 grid gap-3 sm:grid-cols-[1fr_auto]">
            <input type="search" class="ll-input" x-model.trim="query" aria-label="Search places" placeholder="Search by place or category">
            <select class="ll-input" x-model="city" aria-label="Filter by area"><option value="">All areas</option>
                @foreach($destinations->pluck('city.name')->filter()->unique() as $city)<option>{{ $city }}</option>@endforeach
            </select>
        </div>
        <p class="mb-3 text-sm font-medium text-forest" data-place-result role="status"></p>
        <div class="ll-results grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($destinations as $dest)
                <article data-label="{{ $dest->official_name }} {{ $dest->primaryCategory?->name }}" data-area="{{ $dest->city?->name }}" x-show="(!city || city === $el.dataset.area) && $el.dataset.label.toLowerCase().includes(query.toLowerCase())" class="group flex flex-col overflow-hidden rounded-xl border border-border-subtle bg-surface shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:border-sage hover:shadow-md">
                    <x-image-gallery :place="$dest" :images="[['src' => $dest->primary_image, 'alt' => $dest->official_name]]"
                        :href="route('destinations.show', $dest->slug)" aspect-class="h-44" rounded-class="rounded-none" />
                    <div class="flex flex-1 flex-col justify-between gap-3 p-4">
                        <div>
                            <p class="text-xs text-ink-muted">{{ $dest->primaryCategory?->name }} · {{ $dest->city?->name }}</p>
                            <h2 class="mt-0.5 font-serif text-lg font-medium text-ink">
                                <a href="{{ route('destinations.show', $dest->slug) }}" class="hover:text-forest">{{ $dest->official_name }}</a>
                            </h2>
                            @if ($dest->publication_status !== 'published')
                                <p class="mt-1 text-xs font-medium text-amber-800">No longer available in public discovery.</p>
                            @endif
                        </div>
                        <div class="flex items-center justify-between border-t border-border-subtle pt-2.5 text-xs">
                            <span class="font-semibold text-ink">{{ $dest->formatted_price }}</span>
                            <form data-remove-place action="{{ $recent ? route('recent.destroy', $dest->id) : route('saved.destroy', $dest->slug) }}" method="post">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="map-action text-red-800!">Remove</button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
            <p class="ll-no-matches col-span-full py-6" role="status">No matching places. <button class="underline" @click="query='';city=''">Clear filters</button></p>
        </div>
    @endif
</div>
@endsection
