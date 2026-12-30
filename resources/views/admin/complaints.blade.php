@extends('layouts.admin')
@section('title', 'Private reports')
@section('content')
<div class="space-y-5">
    <h1 class="text-2xl font-semibold">Private reports</h1>
    <p>Review oldest reports first. Details expire after 90 days. Treat all claims and email addresses as unverified. Verify identity or rights independently before disclosing data or changing a listing.</p>
    <p>Complete any action and reply through an approved private channel before closing. Closing only records the outcome and erases the report. It does not send email or remove photos.</p>
    @forelse ($reports as $report)
        <article class="space-y-3 rounded-lg border bg-surface p-4 [overflow-wrap:anywhere]">
            <h2 class="font-semibold">#{{ $report->id }} · {{ $report->topic === 'photo' ? 'Photo infringement' : 'Privacy request' }}</h2>
            <p>Received {{ $report->created_at }} · {{ $report->content['reply'] ?? 'No reply address' }}</p>
            <p class="whitespace-pre-wrap">{{ $report->content['details'] }}</p>
            <form method="post" action="{{ route('admin.complaints.resolve', $report->id) }}" class="space-y-3">
                @csrf
                <label class="block">Review outcome
                    <select class="block min-h-11 max-w-full rounded border p-2" name="outcome" required>
                        <option value="">Select outcome</option>
                        <option value="action_taken">Action completed</option>
                        <option value="no_action">No action warranted</option>
                        <option value="duplicate">Duplicate report</option>
                    </select>
                </label>
                <label class="block"><input type="checkbox" name="confirmed" required> Review complete. Delete the message and reply address.</label>
                <button class="min-h-11 rounded bg-forest px-4 text-white">Close report #{{ $report->id }}</button>
            </form>
        </article>
    @empty
        <p>No open reports.</p>
    @endforelse
    {{ $reports->links() }}
</div>
@endsection
