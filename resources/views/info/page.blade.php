@extends('layouts.app')

@section('title', $title . ' — LakbayLink')

@section('content')
<div class="relative overflow-x-clip py-10 sm:py-12">
    <x-cartographic-bg variant="heading" />
    <div class="lakbay-container relative z-10">
        <div class="mx-auto max-w-3xl rounded-xl border border-border-subtle bg-surface p-6 sm:p-9 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-[0.08em] text-terracotta-ink">{{ $kicker }}</p>
            <h1 class="mt-2 font-serif text-3xl font-medium text-ink">{{ $title }}</h1>
            <div class="mt-5 space-y-4 text-sm leading-relaxed text-ink-muted">
                @foreach ($paragraphs as $p)
                    <p>{{ $p }}</p>
                @endforeach
            </div>
            <div class="mt-7 border-t border-border-subtle pt-4">
                <a href="{{ route('explore') }}" class="inline-flex min-h-10 items-center gap-1.5 text-sm font-semibold text-forest hover:underline">
                    <span>{{ __('lakbay.compare.browse_places') }}</span>
                    <i class="ph ph-arrow-right text-sm" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
