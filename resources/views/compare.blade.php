@extends('layouts.app')

@section('title', 'Compare Destinations — LakbayLink')

@section('content')
<div class="lakbay-container py-8">
    <div class="mb-6 flex flex-wrap items-baseline justify-between gap-4">
        <div>
            <h1 class="font-serif text-3xl font-medium text-ink">Compare destinations</h1>
            <p class="mt-1 text-sm text-ink-muted">Compare up to three places side by side. Prices show their exact unit so different rates are never mixed.</p>
        </div>
        <a href="{{ route('explore') }}" class="inline-flex min-h-10 items-center gap-1.5 text-sm font-semibold text-forest hover:underline">
            <i class="ph ph-arrow-left text-sm" aria-hidden="true"></i>
            Back to Explore
        </a>
    </div>

    @if ($destinations->isEmpty())
        <div class="rounded-lg border border-border-subtle bg-surface p-8 text-center">
            <p class="font-serif text-xl text-ink">No destinations selected yet</p>
            <p class="mt-1 text-sm text-ink-muted">Select up to three places on the Explore page to compare them here.</p>
            <a href="{{ route('explore') }}" class="mt-4 inline-flex min-h-11 items-center rounded-md bg-forest px-5 text-sm font-semibold text-white hover:bg-forest-hover">Browse places</a>
        </div>
    @else
        <div class="overflow-x-auto rounded-lg border border-border-subtle bg-surface">
            <table class="w-full min-w-[600px] border-collapse text-left text-sm">
                <thead>
                    <tr class="border-b border-border-subtle">
                        <th class="w-40 p-4 text-xs font-semibold text-ink-muted">Detail</th>
                        @foreach ($destinations as $dest)
                            <th class="p-4 align-top">
                                <a href="{{ route('destinations.show', $dest->slug) }}" class="group block">
                                    <img src="{{ $dest->primary_image }}" alt="{{ $dest->official_name }}" class="mb-2.5 h-32 w-full rounded-md object-cover">
                                    <span class="font-serif text-lg font-medium text-ink group-hover:text-forest">{{ $dest->official_name }}</span>
                                </a>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    <tr>
                        <th class="p-4 font-medium text-ink-muted">Category</th>
                        @foreach ($destinations as $dest)
                            <td class="p-4 text-ink">{{ $dest->primaryCategory?->name }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="p-4 font-medium text-ink-muted">Location</th>
                        @foreach ($destinations as $dest)
                            <td class="p-4 text-ink">{{ $dest->city?->name }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="p-4 font-medium text-ink-muted">Estimated price</th>
                        @foreach ($destinations as $dest)
                            <td class="p-4 font-semibold text-ink">{{ $dest->formatted_price }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="p-4 font-medium text-ink-muted">Operating status</th>
                        @foreach ($destinations as $dest)
                            <td class="p-4 capitalize text-ink">{{ str_replace('_', ' ', $dest->operating_status) }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="p-4 font-medium text-ink-muted align-top">Confirmed amenities</th>
                        @foreach ($destinations as $dest)
                            <td class="p-4 align-top">
                                @php($yes = $dest->amenities->filter(fn ($a) => $a->pivot->confirmation_status === 'confirmed_yes'))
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
                    <tr>
                        <th class="p-4 font-medium text-ink-muted align-top">Unconfirmed info</th>
                        @foreach ($destinations as $dest)
                            <td class="p-4 align-top text-xs text-ink-muted">
                                @php($unk = $dest->amenities->filter(fn ($a) => $a->pivot->confirmation_status === 'unknown'))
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
