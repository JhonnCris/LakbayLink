@props(['items'])
<div data-inbox>
    <div class="ll-filters">
        <button type="button" aria-pressed="true" data-filter="all">All</button>
        <button type="button" aria-pressed="false" data-filter="unread">Unread</button>
        <form method="post" action="{{ route('notifications.read') }}" class="ml-auto" data-read>
            @csrf
            <button class="text-sm font-semibold text-forest" @disabled(!collect($items)->contains('unread', true))>Mark all as read</button>
        </form>
    </div>
    <div role="status" class="px-4 text-sm text-forest" data-result></div>
    @foreach(collect($items)->groupBy(fn ($item) => \Illuminate\Support\Carbon::parse($item['at'])->gt(now()->subDays(7)) ? 'This week' : 'Older', true) as $period => $rows)
        <div data-period>
            <h3 class="px-4 pt-3 text-xs font-bold uppercase tracking-wider text-ink-muted">{{ $period }}</h3>
            @foreach($rows as $key => $item)
                @php
                    $when = \Illuminate\Support\Carbon::parse($item['at']);
                    $symbol = match (Str::before($item['route'], '.')) {
                        'circles' => 'users-three', 'account' => 'shield-check', 'business' => 'storefront',
                        'trips' => 'suitcase', 'admin' => 'clipboard-text', default => 'bell',
                    };
                @endphp
                <div class="ll-notice" data-unread="{{ (int) $item['unread'] }}">
                    <a href="{{ route($item['route']) }}">
                        <i class="ph ph-{{ $symbol }}" aria-hidden="true"></i>
                        <span><strong>{{ $item['title'] }}</strong>
                            <span class="block text-ink-muted">{{ $item['message'] }}</span>
                            <time class="text-xs" title="{{ $when->timezone('Asia/Manila')->format('M j, Y g:i A') }} PHT" datetime="{{ $when->toAtomString() }}">{{ $when->diffForHumans() }}</time>
                        </span>
                    </a>
                    @if($item['unread'])
                        <form data-read method="post" action="{{ route('notifications.read') }}">@csrf
                            <input type="hidden" name="notice" value="{{ $key }}">
                            <button title="Mark as read" aria-label="Mark as read: {{ $item['title'] }}"><i class="ph ph-check"></i></button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    @endforeach
    <p class="p-5 text-center text-sm text-ink-muted" data-empty @if(count($items)) hidden @endif>No recent notifications.</p>
</div>
