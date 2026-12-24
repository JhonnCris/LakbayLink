@extends('layouts.app')

@section('title', 'Saved places — LakbayLink')

@section('content')
<div class="lakbay-container py-8">
    <div class="mb-6 flex flex-wrap items-baseline justify-between gap-3">
        <div>
            <h1 class="font-serif text-3xl font-medium text-ink">Saved places</h1>
            <p class="mt-1 text-sm text-ink-muted">Your private shortlist of destinations across Davao &amp; Samal.</p>
        </div>
        <a href="{{ route('explore') }}" class="text-sm font-semibold text-forest hover:underline">Explore more</a>
    </div>

    @if ($destinations->isEmpty())
        <div class="rounded-lg border border-border-subtle bg-surface p-8 text-center">
            <i class="ph ph-bookmark-simple text-3xl text-ink-muted" aria-hidden="true"></i>
            <p class="mt-2 font-serif text-xl text-ink">No saved places yet</p>
            <p class="mt-1 text-sm text-ink-muted">Tap the bookmark icon on any destination to save it here.</p>
            <a href="{{ route('explore') }}" class="mt-4 inline-flex min-h-11 items-center rounded-md bg-forest px-5 text-sm font-semibold text-white hover:bg-forest-hover">Browse places</a>
        </div>
    @else
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($destinations as $dest)
                <article class="group flex flex-col overflow-hidden rounded-xl border border-border-subtle bg-surface shadow-xs transition-all duration-200 hover:-translate-y-0.5 hover:border-sage hover:shadow-md">
                    <a href="{{ route('destinations.show', $dest->slug) }}" class="block h-44 overflow-hidden bg-surface-warm">
                        @if ($dest->primary_image)
                            <img src="{{ $dest->primary_image }}" alt="{{ $dest->official_name }}" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]">
                        @else
                            <div class="flex h-full w-full flex-col items-center justify-center gap-1 text-ink-muted">
                                <i class="ph ph-image text-2xl text-sage" aria-hidden="true"></i>
                                <span class="text-[11px] font-medium">{{ __('lakbay.detail.photo_unavailable') }}</span>
                            </div>
                        @endif
                    </a>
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
                            <form action="{{ route('saved.destroy', $dest->slug) }}" method="post">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="font-medium text-ink-muted hover:text-red-700 cursor-pointer">Remove</button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
@endsection
