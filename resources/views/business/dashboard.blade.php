@extends('layouts.app')
@section('title', __('business.title'))
@section('content')
<div class="lakbay-container space-y-7 py-8 text-ink">
    <h1 class="font-serif text-3xl">{{ __('business.title') }}</h1>
    <x-email-notice />
    @if($errors->any())<p role="alert" class="text-red-800">{{ $errors->first() }}</p>@endif
    <details class="border-y border-border-subtle py-4">
        <summary class="cursor-pointer font-semibold">{{ __('business.profile') }} · {{ $user->name }}</summary>
        <form action="{{ route('business.profile') }}" method="post" class="mt-4 flex flex-wrap items-end gap-4">
            @csrf
            @foreach(['name'=>'name','business_contact'=>'contact'] as $field=>$label)
                <label>{{ __('business.'.$label) }}<input class="block w-full rounded border p-2" name="{{ $field }}" value="{{ old($field,$user->$field) }}" maxlength="120" @required($field==='name')></label>
            @endforeach
            <button class="min-h-11 rounded border border-forest px-4">{{ __('business.save') }}</button>
        </form>
    </details>
    <section class="space-y-4">
        <form method="get" class="flex flex-wrap items-end gap-3">
            <label class="min-w-0 flex-1 font-semibold">{{ __('business.search') }}
                <input type="search" name="q" required class="mt-2 block min-h-11 w-full rounded border bg-surface px-3" value="{{ $query }}">
            </label>
            <button class="min-h-11 rounded bg-forest px-5 text-white">{{ __('business.find') }}</button>
        </form>
        @if($matches)
            @forelse($matches as $match)
                <div class="flex flex-wrap justify-between gap-2 border-b py-3">
                    <div>{{ $match->official_name }}<p class="text-sm text-ink-muted">{{ $match->address_line }}</p></div>
                    <a class="text-forest underline" href="{{ route('business.form',['id'=>$match->id,'claim'=>1]) }}">{{ __('business.claim') }}</a>
                </div>
            @empty
                <p>{{ __('business.empty') }}</p>
            @endforelse
            {{ $matches->links() }}
        @endif
        <a class="inline-block py-2 font-semibold text-forest underline" href="{{ route('business.form') }}">{{ __('business.new') }}</a>
    </section>
    <section>
        <h2 class="font-serif text-2xl">{{ __('business.mine') }}</h2>
        @forelse($listings as $listing)
            <div class="flex flex-wrap items-center justify-between gap-3 border-b py-4">
                <div><h3 class="font-semibold">{{ $listing->official_name }}</h3>
                    <p>{{ __('business.'.$listing->publication_status) }} · {{ __('business.'.$listing->verification_status) }}</p>
                    <p class="text-sm text-ink-muted">{{ __('business.views') }} · {{ $views[$listing->id]??0 }}</p>
                </div>
                @if($listing->status==='active' && $listing->publication_status==='published')
                    <a class="text-forest underline" href="{{ route('business.form',$listing->id) }}">{{ __('business.revision') }}</a>
                @else
                    {{ __('business.locked') }}
                @endif
            </div>
        @empty
            <p class="py-3">{{ __('business.empty') }}</p>
        @endforelse
        {{ $listings->links() }}
    </section>
    <section>
        <h2 class="font-serif text-2xl">{{ __('business.history') }}</h2>
        @forelse($history as $row)
            <article class="space-y-1 border-b py-4 break-words">
                <h3 class="font-semibold">{{ json_decode($row->proposal)->official_name ?? $row->official_name }} · {{ __('business.'.$row->kind) }}</h3>
                <p>{{ substr($row->created_at,0,10) }} · {{ __('business.'.($row->status==='pending'?'awaiting':$row->status)) }}</p>
                <p>{{ $row->feedback }}</p>
                @if($row->status==='changes_requested')
                    <a class="underline" href="{{ route('business.form',['id'=>$row->destination_id,'claim'=>(int)($row->kind==='claim'),'retry'=>$row->id]) }}">{{ __('business.retry') }}</a>
                @endif
            </article>
        @empty
            <p>{{ __('business.empty') }}</p>
        @endforelse
        {{ $history->links() }}
    </section>
</div>
@endsection
