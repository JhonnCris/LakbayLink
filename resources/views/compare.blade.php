@extends('layouts.app')

@section('title', 'Compare Destinations — LakbayLink')

@section('content')
<div class="lakbay-container py-8">
    <div class="mb-6 flex flex-wrap items-baseline justify-between gap-4">
        <div>
            <h1 class="font-serif text-3xl font-medium text-ink">{{ __('lakbay.compare.title') }}</h1>
            <p class="mt-1 text-sm text-ink-muted">{{ __('lakbay.compare.subtitle') }}</p>
        </div>
        <a href="{{ route('explore') }}" class="inline-flex min-h-10 items-center gap-1.5 text-sm font-semibold text-forest hover:underline">
            <i class="ph ph-arrow-left text-sm" aria-hidden="true"></i>
            {{ __('lakbay.compare.back_to_explore') }}
        </a>
    </div>

    @if ($destinations->isEmpty())
        <div class="rounded-lg border border-border-subtle bg-surface p-8 text-center">
            <p class="font-serif text-xl text-ink">{{ __('lakbay.compare.empty_title') }}</p>
            <p class="mt-1 text-sm text-ink-muted">{{ __('lakbay.compare.empty_body') }}</p>
            <a href="{{ route('explore') }}" class="mt-4 inline-flex min-h-11 items-center rounded-md bg-forest px-5 text-sm font-semibold text-white hover:bg-forest-hover">{{ __('lakbay.compare.browse_places') }}</a>
        </div>
    @else
        @php
            $allSlugs = $destinations->pluck('slug')->all();
        @endphp
        <div class="overflow-x-auto rounded-xl border border-border-strong bg-surface shadow-sm">
            <table class="w-full min-w-[640px] border-collapse text-left text-sm">
                <thead>
                    <tr class="border-b border-border-strong bg-surface">
                        <th class="sticky left-0 z-10 w-44 border-r border-border-strong bg-surface p-4 text-xs font-semibold uppercase tracking-wider text-ink-muted">
                            Attribute
                        </th>
                        @foreach ($destinations as $dest)
                            @php
                                $remainingSlugs = array_values(array_filter($allSlugs, fn ($s) => $s !== $dest->slug));
                            @endphp
                            <th class="min-w-[210px] border-r border-border-subtle last:border-r-0 p-4 align-top">
                                <div class="mb-2 flex items-center justify-end">
                                    <a
                                        href="{{ route('compare', $remainingSlugs ? ['items' => implode(',', $remainingSlugs)] : []) }}"
                                        class="inline-flex items-center gap-1 rounded px-2 py-0.5 text-[11px] font-medium text-ink-muted hover:bg-canvas hover:text-ink"
                                        aria-label="Remove {{ $dest->official_name }} from comparison"
                                    >
                                        <i class="ph ph-x text-xs" aria-hidden="true"></i>
                                        Remove
                                    </a>
                                </div>
                                <a href="{{ route('destinations.show', $dest->slug) }}" class="group block">
                                    @if ($dest->primary_image)
                                        <img src="{{ $dest->primary_image }}" alt="{{ $dest->official_name }}" class="mb-2.5 h-32 w-full rounded-lg object-cover">
                                    @else
                                        <div class="mb-2.5 flex h-32 w-full items-center justify-center rounded-lg bg-surface-warm text-ink-muted">
                                            <i class="ph ph-image text-xl text-sage" aria-hidden="true"></i>
                                        </div>
                                    @endif
                                    <span class="font-serif text-lg font-medium text-ink group-hover:text-forest">{{ $dest->official_name }}</span>
                                </a>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    <tr class="odd:bg-surface even:bg-canvas/50">
                        <th class="sticky left-0 z-10 border-r border-border-strong bg-inherit p-4 font-medium text-ink-muted">Category</th>
                        @foreach ($destinations as $dest)
                            <td class="border-r border-border-subtle last:border-r-0 p-4 text-ink">{{ $dest->primaryCategory?->name }}</td>
                        @endforeach
                    </tr>
                    <tr class="odd:bg-surface even:bg-canvas/50">
                        <th class="sticky left-0 z-10 border-r border-border-strong bg-inherit p-4 font-medium text-ink-muted">Location</th>
                        @foreach ($destinations as $dest)
                            <td class="border-r border-border-subtle last:border-r-0 p-4 text-ink">{{ $dest->city?->name }}</td>
                        @endforeach
                    </tr>
                    <tr class="odd:bg-surface even:bg-canvas/50">
                        <th class="sticky left-0 z-10 border-r border-border-strong bg-inherit p-4 font-medium text-ink-muted">Estimated price</th>
                        @foreach ($destinations as $dest)
                            <td class="border-r border-border-subtle last:border-r-0 p-4 font-semibold text-ink">{{ $dest->formatted_price }}</td>
                        @endforeach
                    </tr>
                    <tr class="odd:bg-surface even:bg-canvas/50">
                        <th class="sticky left-0 z-10 border-r border-border-strong bg-inherit p-4 font-medium text-ink-muted">Operating status</th>
                        @foreach ($destinations as $dest)
                            <td class="border-r border-border-subtle last:border-r-0 p-4 capitalize text-ink">{{ str_replace('_', ' ', $dest->operating_status) }}</td>
                        @endforeach
                    </tr>
                    <tr class="odd:bg-surface even:bg-canvas/50">
                        <th class="sticky left-0 z-10 border-r border-border-strong bg-inherit p-4 font-medium text-ink-muted align-top">Confirmed amenities</th>
                        @foreach ($destinations as $dest)
                            <td class="border-r border-border-subtle last:border-r-0 p-4 align-top">
                                @php
                                    $yes = $dest->amenities->filter(fn ($a) => $a->pivot->confirmation_status === 'confirmed_yes');
                                @endphp
                                @if ($yes->isEmpty())
                                    <span class="text-xs text-ink-muted">None confirmed</span>
                                @else
                                    <ul class="space-y-1 text-xs text-ink">
                                        @foreach ($yes as $a)
                                            <li class="flex items-center gap-1.5"><i class="ph-fill ph-check-circle text-forest" aria-hidden="true"></i>{{ $a->name }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                    <tr class="odd:bg-surface even:bg-canvas/50">
                        <th class="sticky left-0 z-10 border-r border-border-strong bg-inherit p-4 font-medium text-ink-muted align-top">Unconfirmed info</th>
                        @foreach ($destinations as $dest)
                            <td class="border-r border-border-subtle last:border-r-0 p-4 align-top text-xs text-ink-muted">
                                @php
                                    $unk = $dest->amenities->filter(fn ($a) => $a->pivot->confirmation_status === 'unknown');
                                @endphp
                                {{ $unk->isEmpty() ? 'None noted' : $unk->pluck('name')->implode(', ') }}
                            </td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
