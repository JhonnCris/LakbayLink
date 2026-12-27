@extends('layouts.app')
@section('title', 'Notifications — LakbayLink')
@section('content')
<div class="lakbay-container py-8">
    <div class="mx-auto max-w-2xl">
        <h1 class="font-serif text-3xl">Notifications</h1>
        <section class="my-5 rounded-lg border border-border-subtle bg-surface p-4">
            <h2 class="font-semibold">Notification preferences</h2>
            <p class="mt-1 text-sm text-ink-muted">Enable alerts to receive updates even when LakbayLink is closed on supported devices. Firebase Cloud Messaging uses a device token to deliver alerts. Your inbox remains available with alerts off.</p>
            <button type="button" data-alert-setting hidden class="mt-2 min-h-11 text-sm font-semibold text-forest underline">Enable device alerts</button>
            <p role="status" data-alert-status class="text-sm text-ink-muted"></p>
        </section>
        <x-inbox :items="$items" />
    </div>
</div>
@endsection
