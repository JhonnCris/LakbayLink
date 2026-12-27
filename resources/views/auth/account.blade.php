@extends('layouts.app')

@section('title', 'Account — LakbayLink')

@section('content')
<div class="lakbay-container py-10">
    <div class="mx-auto max-w-xl space-y-6">
        <div class="rounded-lg border border-border-subtle bg-surface p-6">
            <h1 class="font-serif text-2xl font-medium text-ink">Account settings</h1>
            @if(config('circles.enabled'))
            <a class="map-action mt-4" href="{{ route('circles.index') }}"><i class="ph ph-users-three" aria-hidden="true"></i> Travel Circles</a>
            @endif
            <dl class="mt-4 divide-y divide-border-subtle text-sm">
                <div class="flex justify-between py-2.5">
                    <dt class="text-ink-muted">Name</dt>
                    <dd class="font-medium text-ink">{{ $user->name }}</dd>
                </div>
                <div class="flex justify-between py-2.5">
                    <dt class="text-ink-muted">Email</dt>
                    <dd class="text-ink">{{ $user->email }}</dd>
                </div>
            </dl>
            <a href="{{ route('notifications.index') }}" class="inline-flex min-h-11 items-center text-sm text-forest underline">Notifications and preferences</a>
            @unless ($user->hasVerifiedEmail())
                <p class="mt-3 text-sm">Verify your email to use saved places, private trips and business tools. You can still browse destinations.</p>
                <form method="post" action="{{ route('verification.send') }}" class="mt-4">
                    @csrf
                    <button type="submit" class="min-h-11 text-forest underline">{{ __('lakbay.auth.resend_verification') }}</button>
                </form>
                <x-email-notice />
            @endunless
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('trips.index') }}" class="inline-flex min-h-10 items-center rounded-md border border-border-strong px-4 text-sm font-medium text-ink hover:border-forest">My trips</a>
                <a href="{{ route('saved.index') }}" class="inline-flex min-h-10 items-center rounded-md border border-border-strong px-4 text-sm font-medium text-ink hover:border-forest">Saved places</a>
                <form action="{{ route('logout') }}" method="post" class="ml-auto">
                    @csrf
                    <button type="submit" class="inline-flex min-h-10 items-center rounded-md border border-border-subtle px-4 text-sm font-medium text-ink-muted hover:text-ink cursor-pointer">Sign out</button>
                </form>
            </div>
        </div>

        <div class="rounded-lg border border-red-200 bg-surface p-6">
            <h2 class="text-base font-semibold text-ink">Delete account</h2>
            <p class="mt-1 text-xs text-ink-muted">Permanently removes your account, saved places, private itineraries, shared positions and circles you own. Transfer ownership before deleting to keep a circle.</p>
            <form action="{{ route('account.destroy') }}" method="post" class="mt-4 flex flex-wrap items-end gap-3" onsubmit="return confirm('Delete your account and all private trips permanently?')">
                @csrf
                @method('DELETE')
                <div class="min-w-[200px] flex-1">
                    <label for="del-pass" class="mb-1 block text-xs font-medium text-ink-muted">Confirm password</label>
                    <input id="del-pass" type="password" name="password" required class="min-h-10 w-full rounded-md border border-border-strong bg-canvas px-3 text-sm">
                </div>
                <button type="submit" class="min-h-10 rounded-md border border-red-300 px-4 text-xs font-semibold text-red-700 hover:bg-red-50 cursor-pointer">Delete account</button>
            </form>
        </div>
    </div>
</div>
<section class="lakbay-container mb-10">
<h2 class="font-serif text-xl">{{ __('business.title') }}</h2>
@if ($user->business_suspended_at)
<p>{{ __('business.suspended') }}</p>
@elseif (\App\Domains\Business\BusinessAccess::enrolled($user->id))
<a href="{{ route('business.index') }}" class="text-forest underline">{{ __('business.manage') }}</a>
@else
<form method="post" action="{{ route('business.join') }}">@csrf
<button class="min-h-11 text-forest underline">{{ __('business.join') }}</button></form>
@endif
</section>
@endsection
