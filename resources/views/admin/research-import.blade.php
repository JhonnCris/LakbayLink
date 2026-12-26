@extends('layouts.admin')
@section('title', 'Import drafts')
@section('content')
<h1 class="text-2xl font-semibold">Import research drafts</h1>
<p class="my-4">Upload a JSON file up to 256 KB with schema_version "2.0" and up to 100 records. Include name, category slug, address with Davao City or Samal, and a sources list of up to five public URLs. Only these fields transfer. Existing matches stay unchanged.</p>
<form method="POST" action="{{ route('admin.research.preview') }}" enctype="multipart/form-data" class="flex flex-wrap gap-3">
    @csrf
    <label>Dataset <input class="block max-w-full" type="file" accept=".json" name="dataset" required></label>
    <button class="rounded bg-forest px-4 py-2 text-white">Preview drafts</button>
</form>
@isset($report)
    <h2 class="mt-6 text-xl font-semibold">Preview only. Nothing saved.</h2>
    <p>Projected drafts {{ $report['inserted'] }} · Existing matches {{ $report['duplicates_prevented'] }} · Invalid {{ $report['invalid_records'] }}. Repeated names may reduce the final count.</p>
    @foreach ($report['errors'] as $error)<p role="alert">{{ $error }}</p>@endforeach
    @foreach ($report['skipped_leads'] as $skip)<p>{{ $skip['name'] }} — {{ $skip['reason'] }}</p>@endforeach
    <ol class="my-4 list-decimal pl-6 break-words">
        @foreach ($rows as $row)
            <li>{{ $row['name'] }} ({{ $row['category'] }}) — {{ $row['address'] }}<br>{{ implode(', ', $row['sources']) }}</li>
        @endforeach
    </ol>
    @if ($report['inserted'] && ! $report['invalid_records'])
        <form method="POST" action="{{ route('admin.research.confirm') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label><input type="checkbox" name="confirm" required> I reviewed these entries for private intake.</label>
            <button class="rounded bg-forest px-4 py-2 text-white">Create new drafts</button>
        </form>
    @endif
@endisset
@endsection
