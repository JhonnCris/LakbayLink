@extends('layouts.admin')

@section('title', 'Proposed Updates')

@section('content')
<div class="space-y-5">
    <div>
        <h1 class="text-2xl font-semibold text-ink">Proposed destination updates</h1>
        <p class="mt-1 text-sm text-ink-muted">Changes detected from registered sources never overwrite published records until approved.</p>
    </div>

    <div class="space-y-3">
        @forelse ($updates as $u)
            <article class="rounded-lg border border-border-subtle bg-surface p-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0 flex-1 space-y-2 text-xs">
                        <p class="font-semibold text-ink text-sm">{{ $u->destination?->official_name ?? "Destination #{$u->destination_id}" }}</p>
                        <p class="text-ink-muted">Field: <strong class="text-ink">{{ $u->field_name }}</strong></p>
                        <div class="grid gap-2 sm:grid-cols-2">
                            <div class="rounded border border-border-subtle bg-canvas p-2.5">
                                <span class="block text-[10px] font-semibold uppercase text-ink-muted">Current value</span>
                                <span class="text-ink">{{ $u->current_value ?: '— empty —' }}</span>
                            </div>
                            <div class="rounded border border-forest/25 bg-forest-soft p-2.5">
                                <span class="block text-[10px] font-semibold uppercase text-forest-soft-ink">Proposed value</span>
                                <span class="text-ink">{{ $u->proposed_value }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="flex gap-2 shrink-0">
                        <form action="{{ route('admin.updates.resolve', $u->id) }}" method="post">
                            @csrf
                            <input type="hidden" name="decision" value="approve">
                            <button type="submit" class="min-h-9 rounded-md bg-forest px-3.5 text-xs font-semibold text-white cursor-pointer">Approve</button>
                        </form>
                        <form action="{{ route('admin.updates.resolve', $u->id) }}" method="post">
                            @csrf
                            <input type="hidden" name="decision" value="reject">
                            <button type="submit" class="min-h-9 rounded-md border border-border-strong px-3.5 text-xs font-medium text-ink-muted hover:text-ink cursor-pointer">Reject</button>
                        </form>
                    </div>
                </div>
            </article>
        @empty
            <div class="rounded-lg border border-border-subtle bg-surface p-8 text-center text-sm text-ink-muted">
                No pending proposed updates.
            </div>
        @endforelse
    </div>
</div>
@endsection
