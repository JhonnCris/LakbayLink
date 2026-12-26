@extends('layouts.admin')
@section('title', 'Catalog draft')
@section('content')
<div class="max-w-2xl">
    <a href="{{ route('admin.catalog') }}" class="text-sm text-forest underline">Back to catalog</a>
    <h1 class="mt-3 font-serif text-3xl text-ink">{{ $place ? 'Edit draft' : 'New destination' }}</h1>
    <p class="mt-1 text-sm text-ink-muted">Drafts stay private until approved in the review queue.</p>
    <form method="post" action="{{ route('admin.draft.save', $place ? [$place] : []) }}" class="mt-6 grid gap-4 text-sm">
        @csrf
        @if ($place)
            <input type="hidden" name="version" value="{{ old('version', $version) }}">
        @endif
        <label class="grid gap-1">Official name and branch
            <input class="min-h-11 min-w-0 rounded-md border border-border-strong bg-surface px-3" name="official_name" required maxlength="180" value="{{ old('official_name', $place?->official_name) }}">
        </label>
        <label class="grid gap-1">Address including Davao City or Samal
            <input class="min-h-11 min-w-0 rounded-md border border-border-strong bg-surface px-3" name="address_line" required maxlength="255" value="{{ old('address_line', $place?->address_line) }}">
        </label>
        <label class="grid gap-1">Primary category
            <select name="primary_category_id" required class="min-h-11 min-w-0 rounded-md border border-border-strong bg-surface px-3">
                <option value="">Choose a category</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('primary_category_id', $place?->primary_category_id) == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="grid gap-1">Summary (optional)
            <textarea class="rounded-md border border-border-strong bg-surface p-3" name="summary" maxlength="2000" rows="3">{{ old('summary', $place?->summary) }}</textarea>
        </label>
        <label class="grid gap-1">Source, date checked and outstanding questions
            <textarea class="rounded-md border border-border-strong bg-surface p-3" name="evidence" required maxlength="1000" rows="3">{{ old('evidence') }}</textarea>
        </label>
        <button class="min-h-11 justify-self-start rounded-md bg-forest px-5 font-semibold text-white hover:bg-forest-hover">Save draft</button>
    </form>
</div>
@endsection
