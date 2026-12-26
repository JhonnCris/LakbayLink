@extends('layouts.admin')

@section('title', 'Sources')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-semibold text-ink">Information source registry</h1>
        <p class="mt-1 text-sm text-ink-muted">Only public, permitted HTTP/HTTPS URLs are accepted (SSRF protection active).</p>
    </div>

    <form action="{{ route('admin.sources.store') }}" method="post" class="rounded-lg border border-border-subtle bg-surface p-5">
        @csrf
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <label class="grid gap-1 text-xs">Source name
                <input name="name" required class="min-h-10 min-w-0 rounded-md border border-border-subtle bg-canvas px-3 text-xs">
            </label>
            <label class="grid gap-1 text-xs">Feed URL
                <input name="base_url" type="url" required placeholder="https://example.gov.ph/tourism" class="min-h-10 min-w-0 rounded-md border border-border-subtle bg-canvas px-3 text-xs">
            </label>
            <label class="grid gap-1 text-xs">Source type
            <select name="source_type" class="min-h-10 min-w-0 rounded-md border border-border-subtle bg-canvas px-2 text-xs">
                <option value="official_tourism">Official tourism</option>
                <option value="lgu">LGU tourism office</option>
                <option value="official_website">Official website</option>
                <option value="licensed_dataset">Licensed dataset</option>
                <option value="secondary">Secondary source</option>
                <option value="admin_submission">Admin submission</option>
            </select>
            </label>
            <label class="grid gap-1 text-xs">Reliability
            <select name="reliability_tier" class="min-h-10 min-w-0 rounded-md border border-border-subtle bg-canvas px-2 text-xs">
                <option value="authoritative">Authoritative</option>
                <option value="high">High</option>
                <option value="standard" selected>Standard</option>
                <option value="low">Low</option>
            </select>
            </label>
        </div>
        <div class="mt-3 flex justify-end">
            <button type="submit" class="min-h-9 rounded-md bg-forest px-4 text-xs font-semibold text-white cursor-pointer">Register source</button>
        </div>
    </form>

    <div class="overflow-x-auto rounded-lg border border-border-subtle bg-surface" tabindex="0" role="region" aria-label="Research sources">
        <table class="w-full min-w-[600px] text-left text-xs">
            <thead class="border-b border-border-subtle text-ink-muted">
                <tr>
                    <th class="px-4 py-3 font-medium">Name</th>
                    <th class="px-4 py-3 font-medium">Type</th>
                    <th class="px-4 py-3 font-medium">URL</th>
                    <th class="px-4 py-3 font-medium">Tier</th>
                    <th class="px-4 py-3 font-medium text-right">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-subtle">
                @forelse ($sources as $s)
                    <tr>
                        <td class="px-4 py-3 font-medium text-ink">{{ $s->name }}</td>
                        <td class="px-4 py-3 text-ink-muted">{{ str_replace('_', ' ', $s->source_type) }}</td>
                        <td class="px-4 py-3 text-ink-muted truncate max-w-[220px]">{{ $s->base_url }}</td>
                        <td class="px-4 py-3 capitalize text-ink">{{ $s->reliability_tier }}</td>
                        <td class="px-4 py-3 text-right space-x-3 whitespace-nowrap">
                            @if ($s->is_active && $s->base_url)
                                <form action="{{ route('admin.sources.collect', $s->id) }}" method="post" class="inline">
                                    @csrf
                                    <button type="submit" class="font-semibold text-ink hover:underline cursor-pointer">Run collection</button>
                                </form>
                            @endif
                            <form action="{{ route('admin.sources.toggle', $s->id) }}" method="post" class="inline">
                                @csrf
                                <button type="submit" class="font-semibold text-forest hover:underline cursor-pointer">
                                    {{ $s->is_active ? 'Disable' : 'Enable' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-ink-muted">No sources registered yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
