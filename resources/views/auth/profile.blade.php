@extends('layouts.app')
@section('title', 'Profile — LakbayLink')
@section('content')
@php($editing = request()->routeIs('profile.edit'))
<section class="ll-page">
    <a href="{{ route('account') }}" class="ll-back"><i class="ph ph-arrow-left"></i> Account</a>
    <h1>{{ $editing ? 'Edit profile' : 'My profile' }}</h1>
    <div class="ll-card">
        <div class="flex items-center gap-4">
            <x-avatar />
            <div class="min-w-0">
                <h2 class="text-lg font-bold">{{ auth()->user()->name }}</h2>
                <p class="text-sm text-ink-muted">{{ auth()->user()->email }}</p>
            </div>
        </div>
        @if($editing)
            <form method="post" action="{{ route('profile.update') }}" class="mt-6 grid gap-3">
                @csrf @method('PATCH')
                <label for="display-name" class="font-semibold">Display name</label>
                <input id="display-name" name="name" autocomplete="name" maxlength="120" required class="ll-input" value="{{ old('name',auth()->user()->name) }}">
                @error('name')<p role="alert">{{ $message }}</p>@enderror
                <p class="text-sm text-ink-muted">Your circle members can see this name.</p>
                <div class="flex flex-wrap gap-3"><button class="ll-primary">Save changes</button>
                    <a class="map-action" href="{{ route('profile.show') }}">Cancel</a>
                </div>
            </form>
        @else
            <a class="ll-primary mt-6" href="{{ route('profile.edit') }}">Edit profile</a>
        @endif
    </div>
</section>
@endsection
