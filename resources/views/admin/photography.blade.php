@extends('layouts.admin')
@section('title', 'Photography review')
@section('content')
<h1 class="text-2xl font-semibold">Photography review</h1>
<p>Check the image, subject, author and reuse terms at the source. Approval records a decision for the stated scope only. Download and publication are separate steps.</p>
@forelse ($photos as $key => $photo)
    @php($last = $history->get($key)?->first())
    <article class="my-6 space-y-3 border-t pt-4 break-words">
        <h2 class="text-lg font-semibold">{{ $photo['target'] }} ({{ $photo['scope'] }})</h2>
        <p><a class="underline" href="{{ $photo['source_url'] }}" rel="noreferrer">View photo by {{ $photo['author'] }}</a>
            · <a class="underline" href="{{ $photo['license_url'] }}" rel="noreferrer">{{ $photo['license'] }}</a></p>
        <p>{{ $photo['notes'] ?? '' }}</p>
        @if ($last)
            <p>{{ $last->action === 'photography.approve' ? 'Approved' : 'Rejected' }} on {{ $last->created_at }} — {{ json_decode($last->changes)->reason }}</p>
        @else
            <p>Awaiting review</p>
        @endif
        <form method="POST" action="{{ route('admin.photos.review', $key) }}" class="space-y-3">
            @csrf
            <input type="hidden" name="revision" value="{{ $last->id ?? 0 }}">
            <label class="block">Reason for decision<textarea class="block w-full rounded border p-2" name="reason" required maxlength="1000"></textarea></label>
            <label class="block"><input type="checkbox" name="rights" value="1"> I verified the subject, rights and attribution for this use.</label>
            <button class="rounded border px-3 py-2" name="decision" value="reject">Reject</button>
            <button class="rounded bg-forest px-3 py-2 text-white" name="decision" value="approve">Approve for review scope</button>
        </form>
    </article>
@empty
    <p>No eligible Commons entries in the local manifests.</p>
@endforelse
@endsection
