@extends('layouts.app')
@section('title', 'Privacy and security — LakbayLink')
@section('content')
<section class="ll-page">
    <a href="{{ route('account') }}" class="ll-back"><i class="ph ph-arrow-left"></i> Account</a>
    <h1>Privacy and security</h1>
    <div class="ll-card divide-y divide-border-subtle">
        <p class="pb-3">Email {{ auth()->user()->hasVerifiedEmail() ? 'verified' : 'verification pending' }}</p>
        @if(DB::table('role_user')->join('roles','roles.id','=','role_user.role_id')->where('user_id', auth()->id())->whereIn('roles.name',['admin','verifier'])->exists())
            <a class="ll-entry" href="{{ route('admin.security') }}"><i class="ph ph-shield-check"></i>Two-factor authentication</a>
        @endif
        <a class="ll-entry" href="{{ route('info.privacy') }}"><i class="ph ph-lock-key"></i>Privacy notice</a>
        @if(config('circles.enabled') && auth()->user()->hasVerifiedEmail())
            <a class="ll-entry" href="{{ route('circles.index') }}"><i class="ph ph-map-pin"></i>Manage location sharing</a>
        @endif
        <a class="ll-entry" href="{{ route('notifications.index') }}"><i class="ph ph-bell"></i>Device alerts</a>
        <p class="pt-4 text-sm text-ink-muted">To reset your password, log out and choose Forgot password on the sign-in page.</p>
    </div>
</section>
@endsection
