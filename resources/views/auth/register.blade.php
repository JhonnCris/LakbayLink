@extends('layouts.app')

@section('title', __('lakbay.auth.register_title') . ' — LakbayLink')

@section('content')
<div class="relative overflow-x-clip py-12">
    <x-cartographic-bg variant="auth" />
    <div class="lakbay-container relative z-10">
        <div class="mx-auto max-w-md rounded-xl border border-border-subtle bg-surface p-6 sm:p-8 shadow-sm">
        <div class="mb-4"><x-brand-logo /></div>
        <h1 class="font-serif text-2xl font-medium text-ink">{{ __('lakbay.auth.register_title') }}</h1>
        <p class="mt-1 text-sm text-ink-muted">{{ __('lakbay.auth.register_subtitle') }}</p>

        @if ($errors->any())
            <div class="mt-4 rounded-md border border-red-300 bg-red-50 p-3 text-xs text-red-800" role="alert">
                <ul class="list-disc pl-4 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('register') }}" method="post" class="mt-5 space-y-4">
            @csrf
            <p class="text-sm text-ink-muted">{{ __('privacy.eligibility') }}
                <a class="underline" href="{{ route('info.privacy') }}">{{ __('lakbay.footer.privacy') }}</a>
                · <a class="underline" href="{{ route('info.terms') }}">{{ __('lakbay.footer.terms') }}</a>
            </p>
            <label class="flex min-h-11 items-center gap-2 text-sm">
                <input type="checkbox" name="adult" value="1" required>
                {{ __('privacy.adult') }}
            </label>
            <div>
                <label for="name" class="mb-1 block text-xs font-semibold text-ink-muted">{{ __('lakbay.auth.name') }}</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name" class="min-h-11 w-full rounded-md border border-border-strong bg-canvas px-3 text-sm">
            </div>
            <div>
                <label for="email" class="mb-1 block text-xs font-semibold text-ink-muted">{{ __('lakbay.auth.email') }}</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="min-h-11 w-full rounded-md border border-border-strong bg-canvas px-3 text-sm">
            </div>
            <div>
                <label for="password" class="mb-1 block text-xs font-semibold text-ink-muted">{{ __('lakbay.auth.password_min') }}</label>
                <input id="password" type="password" name="password" required autocomplete="new-password" class="min-h-11 w-full rounded-md border border-border-strong bg-canvas px-3 text-sm">
            </div>
            <div>
                <label for="password_confirmation" class="mb-1 block text-xs font-semibold text-ink-muted">{{ __('lakbay.auth.confirm_password') }}</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="min-h-11 w-full rounded-md border border-border-strong bg-canvas px-3 text-sm">
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="business_owner" value="1" @checked(old('business_owner'))>{{ __('business.join') }}</label>
            <button type="submit" class="min-h-11 w-full rounded-md bg-forest px-4 text-sm font-semibold text-white hover:bg-forest-hover cursor-pointer">
                {{ __('lakbay.auth.create_account') }}
            </button>
        </form>
        <x-email-notice />

        <p class="mt-5 text-center text-xs text-ink-muted">
            {{ __('lakbay.auth.already_have_account') }} <a href="{{ route('login') }}" class="font-semibold text-forest hover:underline">{{ __('lakbay.auth.sign_in_btn') }}</a>
        </p>
        </div>
    </div>
</div>
@endsection
