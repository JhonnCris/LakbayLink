@extends('layouts.admin')

@section('title', 'Verification Queue')

@section('content')
<div class="space-y-5">
    <div>
        <h1 class="text-2xl font-semibold text-ink">Verification &amp; publication queue</h1>
        <p class="mt-1 text-sm text-ink-muted">Unreviewed destinations remain hidden from public discovery until approved.</p>
    </div>

    <div class="space-y-3">
        @forelse ($items as $item)
            <article class="rounded-lg border border-border-subtle bg-surface p-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2 text-xs text-ink-muted">
                            <span class="rounded bg-surface-warm px-2 py-0.5 font-medium uppercase text-ink">{{ $item->publication_status }}</span>
                            <span>{{ $item->primaryCategory?->name }} · {{ $item->city?->name }}</span>
                            @if ($item->is_sample_data) <span class="text-amber-800">Sample data</span> @endif
                        </div>
                        <h2 class="mt-1 text-base font-semibold text-ink">{{ $item->official_name }}</h2>
                        <p class="mt-1 text-xs text-ink-muted">{{ $item->summary }}</p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <form action="{{ route('admin.destinations.publication', $item) }}" method="post">
                            @csrf
                            <input type="hidden" name="to_status" value="published">
                            <button type="submit" class="min-h-9 rounded-md bg-forest px-3.5 text-xs font-semibold text-white hover:bg-forest-hover cursor-pointer">
                                Approve &amp; publish
                            </button>
                        </form>
                        <form action="{{ route('admin.destinations.publication', $item) }}" method="post">
                            @csrf
                            <input type="hidden" name="to_status" value="archived">
                            <button type="submit" class="min-h-9 rounded-md border border-border-strong px-3.5 text-xs font-medium text-ink-muted hover:text-ink cursor-pointer">
                                Archive
                            </button>
                        </form>
                    </div>
                </div>
            </article>
        @empty
            <div class="rounded-lg border border-border-subtle bg-surface p-8 text-center text-sm text-ink-muted">
                All discovered records have been reviewed.
            </div>
        @endforelse
    </div>
</div>
@endsection
