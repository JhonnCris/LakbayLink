@extends('layouts.admin')
@section('title','Email and maintenance')
@section('content')
<h1 class="text-2xl font-semibold">Email and maintenance</h1>
<p class="my-3 text-sm">Accepted means Mailjet received the submission. Check Mailjet for bounces and final delivery. Only runs through the maintenance command appear here.</p>
<form class="flex flex-wrap items-end gap-3" method="get">
<label>Event<input type="search" name="q" value="{{ $q }}" class="block min-h-11 rounded border px-3"></label>
<label>Service<select name="type" class="block min-h-11 rounded border px-2"><option value="">All</option>
@foreach(['mailjet','maintenance'] as $type)<option @selected(request('type')===$type) value="{{ $type }}">{{ ucfirst($type) }}</option>@endforeach</select></label>
<button class="min-h-11 rounded bg-forest px-4 text-white">Filter events</button></form>
<table class="my-5 w-full table-fixed text-left text-sm"><thead><tr><th>Time (UTC)</th><th>Event</th></tr></thead><tbody>
@forelse($events as $event)<tr class="border-t"><td class="py-3">{{ $event->created_at }}</td><td class="break-words">{{ str_replace(['.','-'],' ', $event->action) }}</td></tr>
@empty<tr><td colspan="2" class="py-4">No recorded events match this view.</td></tr>@endforelse
</tbody></table>
{{ $events->links() }}
@endsection
