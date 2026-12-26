@extends('layouts.admin')

@section('title', 'Overview')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-semibold text-ink">Verification &amp; catalog overview</h1>
        <p class="mt-1 text-sm text-ink-muted">Actionable workload across sources, review queue, and published destinations.</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            ['label' => 'Published destinations', 'value' => $counts['published'], 'href' => route('admin.catalog', ['status' => 'published'])],
            ['label' => 'Draft destinations', 'value' => $publication['draft'] ?? 0, 'href' => route('admin.catalog',['status'=>'draft'])],
            ['label' => 'Archived destinations', 'value' => $counts['archived'], 'href' => route('admin.catalog',['status'=>'archived'])],
            ['label' => 'Pending review / draft', 'value' => $counts['pending_review'], 'href' => route('admin.queue')],
            ['label' => 'Active sources', 'value' => $counts['sources'], 'href' => route('admin.sources')],
            ['label' => 'Pending updates', 'value' => $counts['proposed_updates'], 'href' => route('admin.updates')],
            ['label' => 'Pending duplicates', 'value' => $counts['duplicates'], 'href' => route('admin.duplicates')],
        ] as $metric)
            <a href="{{ $metric['href'] }}" class="rounded-lg border border-border-subtle bg-surface p-4 hover:border-forest">
                <p class="text-xs font-medium text-ink-muted">{{ $metric['label'] }}</p>
                <p class="mt-1 text-2xl font-semibold text-ink">{{ $metric['value'] }}</p>
            </a>
        @endforeach
    </div>

    <section class="grid gap-6 border-y border-border-subtle py-5 sm:grid-cols-2">
        <div><h2 class="font-semibold">Destination verification</h2>
            @forelse($verification as $key=>$total)<p>{{ ucfirst(str_replace('_',' ', $key ?: 'Unknown')) }} · {{ $total }}</p>
            @empty<p>No destinations recorded.</p>@endforelse
        </div>
        @if(request()->attributes->get('admin_role')==='admin')
        <div><h2 class="font-semibold"><a class="underline" href="{{ route('admin.accounts') }}">Registered users · {{ $counts['users'] }}</a></h2>
            <p>Tourists · {{ $roles['traveler'] ?? 0 }}</p><p>Business owners · {{ $roles['business_owner'] ?? 0 }}</p>
            <p class="text-sm">Accounts can hold both roles.</p>
        </div>
        <div><h2 class="font-semibold">New listings and ownership claims</h2>
            @foreach(['pending','approved','rejected','changes_requested','disputed'] as $status)
                <a class="block py-2 text-forest underline" href="{{ route('admin.business',['status'=>$status]) }}">{{ ucfirst(str_replace('_',' ',$status)) }} · {{ $applications[$status] ?? 0 }}</a>
            @endforeach
        </div>
        <div><h2 class="font-semibold">Recent registrations</h2>
            @foreach($registrations as $registration)<p class="break-words py-1">{{ $registration->name }} · {{ $registration->created_at }}</p>@endforeach
        </div>
        @endif
    </section>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <a href="{{ route('admin.analytics', ['range' => 'today']) }}" class="rounded-lg border border-border-subtle bg-surface p-4 hover:border-forest">
            <p class="text-xs font-medium text-ink-muted">Today's page views</p>
            <p class="mt-1 text-xl font-semibold text-ink">{{ $todayMetrics['page_views'] }}</p>
            <p class="mt-0.5 text-[11px] text-ink-muted">~{{ $todayMetrics['unique_visitors_est'] }} est. unique</p>
        </a>
        <a href="{{ route('admin.analytics', ['range' => 'today']) }}" class="rounded-lg border border-border-subtle bg-surface p-4 hover:border-forest">
            <p class="text-xs font-medium text-ink-muted">New registrations (today)</p>
            <p class="mt-1 text-xl font-semibold text-ink">{{ $todayMetrics['new_registrations'] }}</p>
            <p class="mt-0.5 text-[11px] text-ink-muted">{{ $todayMetrics['total_users'] }} total accounts</p>
        </a>
        <a href="{{ route('admin.resources') }}" class="rounded-lg border border-border-subtle bg-surface p-4 hover:border-forest">
            <p class="text-xs font-medium text-ink-muted">Resource warnings</p>
            <p class="mt-1 text-xl font-semibold text-ink">{{ count($resourceSummary['warnings']) }}</p>
            <p class="mt-0.5 text-[11px] text-ink-muted">DB: {{ $resourceSummary['database']['size_mb'] !== null ? $resourceSummary['database']['size_mb'] . ' MB' : 'unavailable' }}</p>
        </a>
        <a href="{{ route('admin.resources') }}" class="rounded-lg border border-border-subtle bg-surface p-4 hover:border-forest">
            <p class="text-xs font-medium text-ink-muted">Configured monthly cost</p>
            <p class="mt-1 text-xl font-semibold text-ink">₱{{ number_format($resourceSummary['cost']['configured_monthly_php'], 2) }}</p>
            <p class="mt-0.5 text-[11px] text-ink-muted">Target free tier (unverified billing)</p>
        </a>
    </div>

    <section class="rounded-lg border border-border-subtle bg-surface">
        <div class="border-b border-border-subtle px-5 py-3.5 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-ink">Recent administrative activity</h2>
            <a href="{{ route('admin.audit') }}" class="text-xs font-medium text-forest hover:underline">View all</a>
        </div>
        <div class="overflow-x-auto" role="region" aria-label="Recent administrative activity table" tabindex="0">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-border-subtle text-ink-muted">
                    <tr>
                        <th class="px-5 py-2.5 font-medium">Action</th>
                        <th class="px-5 py-2.5 font-medium">Entity</th>
                        <th class="px-5 py-2.5 font-medium">Timestamp</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle">
                    @forelse ($recentLogs as $log)
                        <tr>
                            <td class="px-5 py-2.5 font-medium text-ink">{{ $log->action }}</td>
                            <td class="px-5 py-2.5 text-ink-muted">{{ class_basename($log->entity_type) }} #{{ $log->entity_id }}</td>
                            <td class="px-5 py-2.5 text-ink-muted">{{ $log->created_at }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-5 py-6 text-center text-ink-muted">No administrative actions recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
