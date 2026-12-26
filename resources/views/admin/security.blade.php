@extends('layouts.admin')

@section('title', 'Security & MFA')

@section('content')
<div class="max-w-2xl space-y-6">
    <div>
        <h1 class="text-2xl font-semibold text-ink">Administrator security &amp; MFA</h1>
        <p class="mt-1 text-sm text-ink-muted">Protect administrative publishing controls with RFC 6238 TOTP two-factor authentication.</p>
    </div>

    @if (session('recovery_codes'))
        <div class="rounded-lg border border-amber-300 bg-amber-50 p-5 text-xs text-amber-950">
            <p class="font-semibold text-sm">Save your one-time recovery codes</p>
            <p class="mt-1">Store these securely offline. They will not be displayed again.</p>
            <div class="mt-3 grid grid-cols-2 gap-2 font-mono text-xs">
                @foreach (session('recovery_codes') as $rc)
                    <span class="rounded bg-white px-2.5 py-1.5 border border-amber-200">{{ $rc }}</span>
                @endforeach
            </div>
        </div>
    @endif

    <div class="rounded-lg border border-border-subtle bg-surface p-6 space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-base font-semibold text-ink">Two-factor authentication (TOTP)</h2>
                <p class="text-xs text-ink-muted">
                    Status:
                    <strong class="{{ $user->mfa_enabled ? 'text-forest' : 'text-amber-800' }}">
                        {{ $user->mfa_enabled ? 'Enabled' : 'Not enabled' }}
                    </strong>
                </p>
            </div>
        </div>

        @if (! $user->mfa_enabled && $pendingSecret)
            <div class="rounded-md border border-border-subtle bg-canvas p-4 text-xs space-y-2">
                <p class="font-medium text-ink">1. Add this setup key to your authenticator app (Google Authenticator, Authy, 1Password, etc.):</p>
                <p class="font-mono text-sm font-semibold tracking-wider text-ink select-all">{{ $pendingSecret }}</p>
                <p class="text-ink-muted break-all">OTP URI: <code>{{ $provisioningUri }}</code></p>
            </div>

            <form action="{{ route('admin.security.enable') }}" method="post" class="flex flex-wrap items-end gap-3">
                @csrf
                <div>
                    <label for="totp-code" class="mb-1 block text-xs font-semibold text-ink-muted">2. Enter 6-digit code to confirm</label>
                    <input id="totp-code" name="code" inputmode="numeric" maxlength="6" required placeholder="123456" class="min-h-10 w-40 rounded-md border border-border-strong bg-canvas px-3 text-sm tracking-widest">
                </div>
                <button type="submit" class="min-h-10 rounded-md bg-forest px-4 text-xs font-semibold text-white hover:bg-forest-hover cursor-pointer">
                    Enable MFA
                </button>
            </form>
        @elseif (app()->environment('production'))
            <p class="text-sm text-ink-muted">Two-factor authentication is required for production administration.</p>
        @else
            <form action="{{ route('admin.security.disable') }}" method="post" class="flex flex-wrap items-end gap-3 border-t border-border-subtle pt-4" onsubmit="return confirm('Disable TOTP MFA for this administrator account?')">
                @csrf
                <div>
                    <label for="disable-pw" class="mb-1 block text-xs font-semibold text-ink-muted">Confirm password to disable MFA</label>
                    <input id="disable-pw" type="password" name="password" required class="min-h-10 rounded-md border border-border-strong bg-canvas px-3 text-sm">
                </div>
                <button type="submit" class="min-h-10 rounded-md border border-red-300 px-4 text-xs font-semibold text-red-700 hover:bg-red-50 cursor-pointer">
                    Disable MFA
                </button>
            </form>
        @endif
    </div>
</div>
@endsection
