@extends('layouts.admin')

@section('title', 'Audit Log')

@section('content')
<div class="space-y-5">
    <div>
        <h1 class="text-2xl font-semibold text-ink">Immutable audit log</h1>
        <p class="mt-1 text-sm text-ink-muted">All administrative source, publication, and duplicate actions are recorded here.</p>
    </div>

    <div class="overflow-x-auto rounded-lg border border-border-subtle bg-surface">
        <table class="w-full min-w-[600px] text-left text-xs">
            <thead class="border-b border-border-subtle text-ink-muted">
                <tr>
                    <th class="px-4 py-3 font-medium">Action</th>
                    <th class="px-4 py-3 font-medium">Entity</th>
                    <th class="px-4 py-3 font-medium">Actor ID</th>
                    <th class="px-4 py-3 font-medium">Details</th>
                    <th class="px-4 py-3 font-medium">Timestamp</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-subtle">
                @forelse ($logs as $log)
                    <tr>
                        <td class="px-4 py-2.5 font-medium text-ink">{{ $log->action }}</td>
                        <td class="px-4 py-2.5 text-ink-muted">{{ class_basename($log->entity_type) }} #{{ $log->entity_id }}</td>
                        <td class="px-4 py-2.5 text-ink-muted">{{ $log->actor_id ?? 'system' }}</td>
                        <td class="px-4 py-2.5 text-ink-muted max-w-[260px] truncate">{{ $log->changes }}</td>
                        <td class="px-4 py-2.5 text-ink-muted">{{ $log->created_at }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-ink-muted">No audit records yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $logs->links() }}</div>
</div>
@endsection
