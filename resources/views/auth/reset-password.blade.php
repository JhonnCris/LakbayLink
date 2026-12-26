@extends('layouts.app')

@section('title', 'Set new password — LakbayLink')

@section('content')
<div class="lakbay-container py-12">
    <div class="mx-auto max-w-md rounded-lg border border-border-subtle bg-surface p-6 sm:p-8">
        <h1 class="font-serif text-2xl font-medium text-ink">Set a new password</h1>

        @if ($errors->any())
            <div class="mt-4 rounded-md border border-red-300 bg-red-50 p-3 text-xs text-red-800" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('password.update') }}" method="post" class="mt-5 space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div>
                <label for="email" class="mb-1 block text-xs font-semibold text-ink-muted">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required class="min-h-11 w-full rounded-md border border-border-strong bg-canvas px-3 text-sm">
            </div>
            <div>
                <label for="password" class="mb-1 block text-xs font-semibold text-ink-muted">New password</label>
                <input id="password" type="password" name="password" required class="min-h-11 w-full rounded-md border border-border-strong bg-canvas px-3 text-sm">
            </div>
            <div>
                <label for="password_confirmation" class="mb-1 block text-xs font-semibold text-ink-muted">Confirm new password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required class="min-h-11 w-full rounded-md border border-border-strong bg-canvas px-3 text-sm">
            </div>
            <button type="submit" class="min-h-11 w-full rounded-md bg-forest px-4 text-sm font-semibold text-white hover:bg-forest-hover cursor-pointer">
                Reset password
            </button>
        </form>
        <x-email-notice />
    </div>
</div>
@endsection
