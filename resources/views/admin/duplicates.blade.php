@extends('layouts.admin')

@section('title', 'Duplicates')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-ink">Duplicate candidate review</h1>
            <p class="mt-1 text-sm text-ink-muted">Separate branches are never merged automatically.</p>
        </div>
        <form action="{{ route('admin.duplicates.scan') }}" method="post">
            @csrf
            <button type="submit" class="min-h-9 rounded-md bg-forest px-4 text-xs font-semibold text-white cursor-pointer">Scan catalog</button>
        </form>
    </div>

    @forelse ($candidates as $c)
        <div class="rounded-lg border border-border-subtle bg-surface p-4 flex flex-wrap items-center justify-between gap-4 text-xs">
            <div>
                <p class="font-semibold text-ink">{{ $c->a?->official_name }} &harr; {{ $c->b?->official_name }}</p>
                <p class="mt-0.5 text-ink-muted">{{ $c->similarity_reason }}</p>
            </div>
            <div class="flex gap-2">
                <form action="{{ route('admin.duplicates.resolve', $c->id) }}" method="post">
                    @csrf
                    <input type="hidden" name="resolution" value="separate">
                    <button type="submit" class="min-h-8 rounded border border-border-strong px-3 font-medium cursor-pointer">Keep separate</button>
                </form>
                <form action="{{ route('admin.duplicates.resolve', $c->id) }}" method="post">
                    @csrf
                    <input type="hidden" name="resolution" value="merged">
                    <button type="submit" class="min-h-8 rounded bg-forest px-3 font-semibold text-white cursor-pointer">Mark resolved</button>
                </form>
            </div>
        </div>
    @empty
        <div class="rounded-lg border border-border-subtle bg-surface p-8 text-center text-sm text-ink-muted">
            No pending duplicate candidates.
        </div>
    @endforelse
</div>
@endsection
