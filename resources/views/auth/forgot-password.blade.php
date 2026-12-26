@extends('layouts.app')

@section('title', 'Reset password — LakbayLink')

@section('content')
<div class="lakbay-container py-12">
    <div class="mx-auto max-w-md rounded-lg border border-border-subtle bg-surface p-6 sm:p-8">
        <h1 class="font-serif text-2xl font-medium text-ink">Forgot your password?</h1>
        <p class="mt-1 text-sm text-ink-muted">Enter your account email to request a password reset link.</p>

        @if ($errors->any())
            <div class="mt-4 rounded-md border border-red-300 bg-red-50 p-3 text-xs text-red-800" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('password.email') }}" method="post" class="mt-5 space-y-4">
            @csrf
            <div>
                <label for="email" class="mb-1 block text-xs font-semibold text-ink-muted">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="min-h-11 w-full rounded-md border border-border-strong bg-canvas px-3 text-sm">
            </div>
            <button type="submit" class="min-h-11 w-full rounded-md bg-forest px-4 text-sm font-semibold text-white hover:bg-forest-hover cursor-pointer">
                Send reset link
            </button>
        </form>
        <x-email-notice />
    </div>
</div>
@endsection
