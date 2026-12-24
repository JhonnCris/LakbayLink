@extends('layouts.app')

@section('title', 'Sign in — LakbayLink')

@section('content')
<div class="relative overflow-x-clip py-12">
    <x-cartographic-bg variant="auth" />
    <div class="lakbay-container relative z-10">
        <div class="mx-auto max-w-md rounded-xl border border-border-subtle bg-surface p-6 sm:p-8 shadow-sm">
        <h1 class="font-serif text-2xl font-medium text-ink">Sign in to LakbayLink</h1>
        <p class="mt-1 text-sm text-ink-muted">Access your saved places and private trip itineraries.</p>

        @if ($errors->any())
            <div class="mt-4 rounded-md border border-red-300 bg-red-50 p-3 text-xs text-red-800" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('login') }}" method="post" class="mt-5 space-y-4">
            @csrf
            <div>
                <label for="email" class="mb-1 block text-xs font-semibold text-ink-muted">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="min-h-11 w-full rounded-md border border-border-strong bg-canvas px-3 text-sm">
            </div>
            <div>
                <label for="password" class="mb-1 block text-xs font-semibold text-ink-muted">Password</label>
                <input id="password" type="password" name="password" required autocomplete="current-password" class="min-h-11 w-full rounded-md border border-border-strong bg-canvas px-3 text-sm">
            </div>
            <button type="submit" class="min-h-11 w-full rounded-md bg-forest px-4 text-sm font-semibold text-white hover:bg-forest-hover cursor-pointer">
                Sign in
            </button>
        </form>

        <p class="mt-5 text-center text-xs text-ink-muted">
            <a href="{{ route('password.request') }}" class="font-medium text-ink-muted hover:text-ink hover:underline">Forgot password?</a>
            · New to LakbayLink? <a href="{{ route('register') }}" class="font-semibold text-forest hover:underline">Create an account</a>
        </p>
        </div>
    </div>
</div>
@endsection
