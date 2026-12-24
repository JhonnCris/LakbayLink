@extends('layouts.app')

@section('title', 'My Trips — LakbayLink')

@section('content')
<div class="lakbay-container py-10" x-data="{
    savedCount: 0,
    draftTitle: '',
    init() {
        try {
            const saved = JSON.parse(localStorage.getItem('lakbay_saved_slugs') || '[]');
            this.savedCount = Array.isArray(saved) ? saved.length : 0;
            const draft = JSON.parse(localStorage.getItem('lakbay_guest_trip_draft') || 'null');
            if (draft && draft.title) this.draftTitle = draft.title;
        } catch {}
    }
}">
    <div class="mx-auto max-w-2xl rounded-xl border border-border-subtle bg-surface p-7 sm:p-9">
        <p class="text-xs font-semibold uppercase tracking-[0.08em] text-forest">{{ __('lakbay.trips.guest_kicker') }}</p>
        <h1 class="mt-2 font-serif text-3xl font-medium text-ink">{{ __('lakbay.trips.guest_title') }}</h1>
        <p class="mt-2 text-sm leading-relaxed text-ink-muted">
            {{ __('lakbay.trips.guest_body') }}
        </p>

        <template x-if="savedCount > 0 || draftTitle">
            <div class="mt-5 rounded-lg border border-forest/25 bg-forest-soft px-4 py-3 text-xs text-forest-soft-ink">
                <p class="font-semibold">{{ __('lakbay.trips.guest_preserved') }}</p>
                <p class="mt-0.5">
                    <span x-show="savedCount > 0" x-text="`${savedCount} saved place(s)`"></span>
                    <span x-show="savedCount > 0 && draftTitle"> · </span>
                    <span x-show="draftTitle" x-text="draftTitle"></span>
                </p>
            </div>
        </template>

        <div class="mt-6 flex flex-wrap items-center gap-3">
            <a href="{{ route('login', ['intended' => route('trips.index')]) }}" class="inline-flex min-h-11 items-center gap-2 rounded-md bg-forest px-5 text-sm font-semibold text-white hover:bg-forest-hover">
                <i class="ph ph-sign-in text-base" aria-hidden="true"></i>
                {{ __('lakbay.trips.sign_in_cta') }}
            </a>
            <a href="{{ route('register') }}" class="inline-flex min-h-11 items-center gap-2 rounded-md border border-border-strong bg-canvas px-5 text-sm font-semibold text-ink hover:border-forest">
                {{ __('lakbay.trips.create_account_cta') }}
            </a>
            <a href="{{ route('explore') }}" class="ml-auto text-sm font-medium text-ink-muted hover:text-ink">
                {{ __('lakbay.trips.continue_guest') }}
            </a>
        </div>
    </div>
</div>
@endsection
