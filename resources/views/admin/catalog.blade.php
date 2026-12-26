@extends('layouts.admin')

@section('title', 'Catalog')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-ink">Destination catalog</h1>
            <p class="mt-1 text-sm text-ink-muted">Manage publication states across all records.</p>
            <a href="{{ route('admin.draft.edit') }}" class="mt-2 inline-flex min-h-10 items-center rounded-md bg-forest px-3 text-sm text-white">New destination</a>
        </div>
        <form action="{{ route('admin.catalog') }}" method="get" class="flex flex-wrap gap-2">
            <input name="q" value="{{ $search }}" placeholder="Search name..." class="min-h-9 rounded-md border border-border-subtle bg-surface px-3 text-xs">
            <select name="status" aria-label="Publication status" class="min-h-9 rounded-md border border-border-subtle bg-surface px-2.5 text-xs">
                <option value="">All statuses</option>
                <option value="published" @selected($statusFilter === 'published')>Published</option>
                <option value="draft" @selected($statusFilter === 'draft')>Draft</option>
                <option value="archived" @selected($statusFilter === 'archived')>Archived</option>
            </select>
            <button type="submit" class="min-h-9 rounded-md bg-forest px-3 text-xs font-semibold text-white cursor-pointer">Filter</button>
        </form>
    </div>

    <div class="overflow-x-auto rounded-lg border border-border-subtle bg-surface">
        <table class="w-full min-w-[640px] text-left text-xs">
            <thead class="border-b border-border-subtle text-ink-muted">
                <tr>
                    <th class="px-4 py-3 font-medium">Name</th>
                    <th class="px-4 py-3 font-medium">Category</th>
                    <th class="px-4 py-3 font-medium">Location</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 font-medium text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-subtle">
                @foreach ($destinations as $d)
                    <tr>
                        <td class="px-4 py-3 font-medium text-ink">{{ $d->official_name }}</td>
                        <td class="px-4 py-3 text-ink-muted">{{ $d->primaryCategory?->name }}</td>
                        <td class="px-4 py-3 text-ink-muted">{{ $d->city?->name }}</td>
                        <td class="px-4 py-3 uppercase text-ink">{{ $d->publication_status }}</td>
                        <td class="px-4 py-3 text-right">
                            @if (in_array($d->publication_status, ['draft', 'pending_review'], true))
                                @if (!$d->is_sample_data && $d->verification_status !== 'disputed')
                                    <a href="{{ route('admin.draft.edit', $d) }}" class="me-2 font-semibold text-forest hover:underline">Edit</a>
                                @endif
                                <a href="{{ route('admin.queue') }}#review-{{ $d->id }}" class="font-semibold text-forest hover:underline">Review</a>
                            @else
                            <form data-confirm="Confirm this publication change?" action="{{ route('admin.destinations.publication', $d) }}" method="post" class="inline">
                                @csrf
                                <input type="hidden" name="to_status" value="draft">
                                <button type="submit" class="font-semibold text-forest hover:underline cursor-pointer">
                                    {{ $d->publication_status === 'published' ? 'Unpublish' : 'Return to draft' }}
                                </button>
                            </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div>{{ $destinations->links() }}</div>
</div>
@endsection
