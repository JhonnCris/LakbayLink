@extends('layouts.admin')

@section('title', 'Verification queue — LakbayLink Admin')

@section('content')
<div class="mb-6 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="font-serif text-3xl font-medium text-ink">Verification &amp; approval queue</h1>
        <p class="mt-1 text-sm text-ink-muted">Drafts and pending reviews remain hidden from public discovery until explicitly approved here.</p>
    </div>
    <span class="rounded-full border border-border-subtle bg-surface px-3 py-1 text-xs font-medium text-ink-muted">
        {{ $items->count() }} awaiting review
    </span>
</div>

@if ($items->isEmpty())
    <div class="rounded-lg border border-border-subtle bg-surface p-8 text-center">
        <i class="ph ph-check-circle text-3xl text-forest" aria-hidden="true"></i>
        <p class="mt-2 font-medium text-ink">Queue is clear.</p>
        <p class="mt-1 text-sm text-ink-muted">All collected destinations have been reviewed.</p>
    </div>
@else
    <div class="space-y-4">
        @foreach ($items as $item)
            @php
                $primaryPrice = $item->primary_price;
                $latestVerification = $item->verificationRecords->first();
                $latestObservation = isset($observationsByDestination) ? ($observationsByDestination[$item->id][0] ?? null) : null;
                $hasEvidence = (bool) ($latestVerification?->evidence_notes || $latestObservation?->source_url);
                $missing = array_filter([
                    ! $hasEvidence ? 'Review evidence' : null,
                    $item->media->isEmpty() ? 'Photo' : null,
                    ! $primaryPrice ? 'Price' : null,
                    (! $item->latitude || ! $item->longitude) ? 'Coordinates' : null,
                    ! $item->safe_website_url ? 'Website' : null,
                ]);
            @endphp
            <div id="review-{{ $item->id }}" class="flex flex-col justify-between gap-4 rounded-lg border border-border-subtle bg-surface p-5 lg:flex-row lg:items-start">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 font-semibold text-amber-800 uppercase">{{ str_replace('_', ' ', $item->publication_status) }}</span>
                        @if ($item->is_sample_data)
                            <span class="rounded-full bg-surface-warm px-2.5 py-0.5 font-medium text-ink-muted">Sample fixture</span>
                        @endif
                        <span class="text-ink-muted">{{ $item->primaryCategory?->name ?? 'Uncategorized' }} · {{ $item->city?->name ?? 'Davao Region' }}</span>
                        <span class="text-ink-muted">· Updated {{ $item->updated_at?->diffForHumans() }}</span>
                    </div>
                    <h2 class="mt-1.5 font-serif text-xl font-medium text-ink">
                        {{ $item->official_name }}
                    </h2>
                    <p class="mt-1 text-sm text-ink-muted">{{ $item->summary ?: 'No summary recorded.' }}</p>

                    <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1.5 text-xs text-ink-muted">
                        @if ($item->address_line)
                            <span class="inline-flex items-center gap-1"><i class="ph ph-map-pin" aria-hidden="true"></i>{{ $item->address_line }}</span>
                        @endif
                        @if ($primaryPrice)
                            <span class="inline-flex items-center gap-1"><i class="ph ph-tag" aria-hidden="true"></i>{{ $item->formatted_price }}</span>
                        @endif
                        @if (preg_match('~^https?://~i', (string) $item->official_website_url))
                            <a href="{{ $item->official_website_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-forest hover:underline">
                                <i class="ph ph-globe" aria-hidden="true"></i>Source link
                            </a>
                        @endif
                        @if ($item->contact_phone)
                            <span class="inline-flex items-center gap-1"><i class="ph ph-phone" aria-hidden="true"></i>{{ $item->contact_phone }}</span>
                        @endif
                    </div>

                    @if ($latestVerification?->evidence_notes || preg_match('~^https?://~i', (string) ($latestObservation?->source_url ?? '')))
                        <div class="mt-2.5 rounded-md border border-border-subtle bg-canvas px-3 py-2 text-xs text-ink-muted">
                            <span class="font-semibold text-ink">Evidence:</span>
                            @if ($latestVerification?->evidence_notes)
                                {{ $latestVerification->evidence_notes }}
                            @endif
                            @if (preg_match('~^https?://~i', (string) ($latestObservation?->source_url ?? '')))
                                @if ($latestVerification?->evidence_notes) · @endif
                                <a href="{{ $latestObservation->source_url }}" target="_blank" rel="noopener noreferrer" class="text-forest hover:underline">
                                    Source observation
                                </a>
                            @endif
                        </div>
                    @endif

                    @php($photoLeads = json_decode($latestObservation?->extracted_payload ?? '{}', true)['photo_candidates'] ?? [])
                    @if(is_array($photoLeads) && count($photoLeads))
                        <details class="my-2 text-sm">
                            <summary class="cursor-pointer py-2">Photo leads · verify identity and reuse rights</summary>
                            @foreach($photoLeads as $lead)
                                @if(is_array($lead) && is_string($lead['url'] ?? null))
                                    <p class="wrap-anywhere py-1">{{ $lead['url'] }} · {{ is_string($lead['author'] ?? null) ? $lead['author'] : 'Author unknown' }} · {{ is_string($lead['license'] ?? null) ? $lead['license'] : 'License unknown' }}</p>
                                @endif
                            @endforeach
                        </details>
                    @endif
                    @if (! empty($missing))
                        <p class="mt-2 text-xs text-terracotta-ink">
                            <i class="ph ph-warning-circle" aria-hidden="true"></i>
                            Unconfirmed / missing: {{ implode(', ', $missing) }}
                        </p>
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-2 lg:w-80 lg:shrink-0">
                    <form data-confirm="Confirm this publication change?" method="post" class="w-full space-y-2 text-xs" action="{{ route('admin.destinations.publication', $item) }}">
                        @csrf
                        <input type="hidden" name="to_status" value="published">
                        <p>Operating status · {{ str_replace('_', ' ', $item->operating_status) }}</p>
                        <label class="block">Review evidence for {{ $item->official_name }}
                            <textarea name="reason" maxlength="500" required class="mt-1 block w-full rounded border border-border-strong p-2" placeholder="Source, date and findings"></textarea>
                        </label>
                        <label class="flex items-start gap-2">
                            <input type="checkbox" required name="verified" value="1">
                            I checked identity, category, location and duplicates, and confirmed this place is open to visitors.
                        </label>
                        <button type="submit" class="inline-flex min-h-10 items-center gap-1.5 rounded-md bg-forest px-4 text-xs font-semibold text-white hover:bg-forest-hover cursor-pointer">
                            <i class="ph ph-check" aria-hidden="true"></i> Approve &amp; publish
                        </button>
                    </form>
                    @if ($item->publication_status === 'pending_review')
                        <form data-confirm="Confirm this publication change?" method="post" action="{{ route('admin.destinations.publication', $item) }}">
                            @csrf
                            <input type="hidden" name="to_status" value="draft">
                            <input type="hidden" name="reason" value="Returned to draft for further research.">
                            <button type="submit" class="inline-flex min-h-10 items-center gap-1.5 rounded-md border border-border-subtle px-3 text-xs font-medium text-ink-muted hover:text-ink cursor-pointer">
                                Needs research
                            </button>
                        </form>
                    @endif
                    <form data-confirm="Confirm this publication change?" method="post" action="{{ route('admin.destinations.publication', $item) }}">
                        @csrf
                        <input type="hidden" name="to_status" value="archived">
                        <input type="hidden" name="reason" value="Archived from review queue.">
                        <button type="submit" class="inline-flex min-h-10 items-center gap-1.5 rounded-md border border-border-subtle px-3 text-xs font-medium text-ink-muted hover:text-ink cursor-pointer">
                            Archive
                        </button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
