@extends('layouts.app')

@isset($notice)
    @php
        $title = __('lakbay.footer.'.$notice);
        $kicker = __('privacy.'.$notice.'_kicker');
        $paragraphs = __('privacy.'.$notice);
    @endphp
@endisset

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
                @if(request()->routeIs('info.privacy', 'info.report', 'info.terms'))
                    @if(config('app.privacy_controller'))
                        <p>{{ __('privacy.controller') }} &mdash; {{ config('app.privacy_controller') }}</p>
                    @endif
                    @if(filter_var(config('app.privacy_email'), FILTER_VALIDATE_EMAIL))
                        <p>{{ __('privacy.email') }}
                            <a class="break-all underline" href="mailto:{{ config('app.privacy_email') }}">{{ config('app.privacy_email') }}</a>.
                            </p>
                    @endif
                @endif
                @if(request()->routeIs('info.terms', 'info.privacy'))
                    <a class="inline-flex min-h-11 items-center underline" href="{{ route('info.report') }}#private-report">{{ __('privacy.link') }}</a>
                @endif
                @if(request()->routeIs('info.report'))
                    <form id="private-report" class="space-y-4 rounded-lg bg-forest-soft p-4" method="post" action="{{ route('info.complaints.store') }}" autocomplete="off">
                        @csrf
                        <h2 class="text-xl font-semibold text-forest">{{ __('privacy.form') }}</h2>
                        <p>{{ __('privacy.help') }}</p>
                        @if ($errors->any())
                            <p role="alert" class="text-red-800">{{ __('privacy.invalid') }}</p>
                        @endif
                        <label class="block">{{ __('privacy.topic') }}
                            <select name="topic" required class="block min-h-11 w-full rounded border bg-surface px-2">
                                <option value="">{{ __('privacy.select') }}</option>
                                <option value="privacy">{{ __('privacy.request') }}</option>
                                <option value="photo">{{ __('privacy.photo') }}</option>
                            </select>
                        </label>
                        <label class="block">{{ __('privacy.details') }}
                            <textarea name="details" required minlength="10" maxlength="2000" rows="5" class="block w-full rounded border bg-surface p-2"></textarea>
                        </label>
                        <label class="block">{{ __('privacy.reply') }}
                            <input name="reply" type="email" maxlength="254" class="block min-h-11 w-full rounded border bg-surface px-2">
                        </label>
                        <button class="min-h-11 rounded bg-forest px-4 text-white">{{ __('privacy.submit') }}</button>
                    </form>
                    <a class="inline-flex min-h-11 items-center gap-2 font-semibold text-forest underline" href="https://github.com/JhonnCris/LakbayLink/issues/new" rel="noreferrer">
                        {{ __('privacy.github') }} <i class="ph ph-arrow-square-out" aria-hidden="true"></i>
                    </a>
                    @unless(config('app.browse_only'))
                        <p>{{ __('privacy.owner') }} <a class="underline" href="{{ route('account') }}">{{ __('privacy.account') }}</a> to claim your listing. {{ __('privacy.review') }}</p>
                    @endunless
                @endif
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
