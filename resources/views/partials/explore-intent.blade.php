@if (!empty($intent['explicit']) || !empty($intent['soft']) || !empty($intent['exclusions']) || !empty($intent['suggestions']) || $activeFilters['cat'] || $activeFilters['area'] || $activeFilters['budget'] !== null)
    <div class="flex flex-wrap items-center gap-2 text-xs" aria-live="polite">
        @foreach ($intent['explicit'] as $chip)
            <span class="inline-flex items-center gap-1 rounded-md border border-border-strong bg-surface px-2.5 py-1 font-semibold text-ink">
                {{ $chip['label'] }}
            </span>
        @endforeach
        @foreach ($intent['exclusions'] ?? [] as $chip)
            <span class="inline-flex items-center gap-1 rounded-md border border-ink/30 bg-surface px-2.5 py-1 font-semibold text-ink">
                <i class="ph ph-prohibit text-xs" aria-hidden="true"></i>
                {{ $chip['label'] }}
            </span>
        @endforeach
        @foreach ($intent['soft'] as $chip)
            <span class="inline-flex items-center gap-1 rounded-md border border-border-subtle bg-surface-warm px-2.5 py-1 font-medium text-ink">
                {{ $chip['label'] }}
            </span>
        @endforeach

        @if (!empty($intent['suggestions']))
            <span class="ml-1 text-ink-muted">Suggested refinements:</span>
            @foreach ($intent['suggestions'] as $sug)
                @php
                    $sugKey = $sug['key'] === 'category' ? 'cat' : ($sug['key'] === 'budget' ? 'budget' : 'area');
                    $sugParams = array_merge(request()->query(), [$sugKey => $sug['value']]);
                @endphp
                <a href="{{ route('explore', $sugParams) }}" class="rounded-md bg-forest-soft px-2.5 py-1 font-semibold text-forest-soft-ink hover:underline">
                    {{ $sug['label'] }}
                </a>
            @endforeach
        @endif

        <a href="{{ route('explore') }}" class="ml-auto text-xs font-medium text-ink-muted hover:text-ink">Clear all</a>
    </div>
@endif
