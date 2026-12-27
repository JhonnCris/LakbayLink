@extends('layouts.app')

@section('title', 'Account — LakbayLink')

@section('content')
<div class="lakbay-container py-10">
    <div class="mx-auto max-w-xl space-y-6">
        <div class="rounded-lg border border-border-subtle bg-surface p-6">
            <h1 class="font-serif text-2xl font-medium text-ink">Account settings</h1>
            <div class="mt-4 divide-y divide-border-subtle">
                <a href="{{ route('profile.show') }}" class="ll-entry"><x-avatar /> {{ $user->name }}</a>
                <a href="{{ route('account.security') }}" class="ll-entry"><i class="ph ph-lock-key"></i>Privacy and security</a>
                <a href="{{ route('notifications.index') }}" class="ll-entry"><i class="ph ph-bell"></i>Notifications and preferences</a>
            </div>
            @unless ($user->hasVerifiedEmail())
                <p class="mt-3 text-sm">Verify your email to use saved places, private trips and business tools. You can still browse destinations.</p>
                <form method="post" action="{{ route('verification.send') }}" class="mt-4">
                    @csrf
                    <button type="submit" class="min-h-11 text-forest underline">{{ __('lakbay.auth.resend_verification') }}</button>
                </form>
                <x-email-notice />
            @endunless

        </div>

        <section class="ll-card space-y-3">
            <h2 class="font-serif text-xl">{{ __('business.title') }}</h2>
            @if ($user->business_suspended_at)
            <p>{{ __('business.suspended') }}</p>
            @elseif (\App\Domains\Business\BusinessAccess::enrolled($user->id))
            <a href="{{ route('business.index') }}" class="map-action">{{ __('business.manage') }}</a>
            @else
            <form method="post" action="{{ route('business.join') }}">@csrf
            <button class="min-h-11 text-forest underline">{{ __('business.join') }}</button></form>
            @endif

        </section>
        <details class="rounded-lg border border-red-200 bg-surface p-6" @if($errors->any()) open @endif>
            <summary class="cursor-pointer font-semibold text-red-800">Delete account</summary>
            <p class="mt-1 text-xs text-ink-muted">Permanently removes your account, saved places, private itineraries, shared positions and circles you own. Transfer ownership before deleting to keep a circle.</p>
            <form action="{{ route('account.destroy') }}" method="post" class="mt-4 flex flex-wrap items-end gap-3" onsubmit="return confirm('Delete your account and all private trips permanently?')">
                @csrf
                @method('DELETE')
                <div class="min-w-0 basis-48 flex-1">
                    <label for="del-pass" class="mb-1 block text-xs font-medium text-ink-muted">Confirm password</label>
                    <input id="del-pass" type="password" name="password" required class="min-h-10 w-full rounded-md border border-border-strong bg-canvas px-3 text-sm">
                </div>
                <button type="submit" class="min-h-10 rounded-md border border-red-300 px-4 text-xs font-semibold text-red-700 hover:bg-red-50 cursor-pointer">Delete account</button>
            </form>
        </details>
    </div>
</div>

@endsection
