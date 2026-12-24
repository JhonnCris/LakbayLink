@extends('layouts.admin')

@section('title', 'MFA Verification')

@section('content')
<div class="mx-auto max-w-md rounded-lg border border-border-subtle bg-surface p-6 space-y-4">
    <div>
        <h1 class="text-xl font-semibold text-ink">Verify your identity</h1>
        <p class="mt-1 text-xs text-ink-muted">Enter the 6-digit code from your authenticator app or a one-time recovery code.</p>
    </div>

    <form action="{{ route('admin.mfa.verify') }}" method="post" class="space-y-4">
        @csrf
        <div>
            <label for="mfa-code" class="mb-1 block text-xs font-semibold text-ink-muted">Authentication or recovery code</label>
            <input id="mfa-code" name="code" required autofocus autocomplete="one-time-code" class="min-h-11 w-full rounded-md border border-border-strong bg-canvas px-3 text-sm tracking-wider">
        </div>
        <button type="submit" class="min-h-11 w-full rounded-md bg-forest px-4 text-sm font-semibold text-white hover:bg-forest-hover cursor-pointer">
            Verify &amp; continue
        </button>
    </form>
</div>
@endsection
