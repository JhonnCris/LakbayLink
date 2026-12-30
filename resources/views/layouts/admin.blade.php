<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <title>@yield('title', 'Admin') — LakbayLink Operations</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen ll-operations bg-canvas text-ink antialiased">
    <div class="min-h-screen md:grid md:grid-cols-[230px_minmax(0,1fr)]">
        <aside x-data="{ expanded: false }" class="border-b border-border-subtle bg-surface p-4 md:border-b-0 md:border-r">
            <a href="{{ route('admin.overview') }}" class="block">
                <x-brand-logo />
                <span class="mt-1 block font-sans text-[11px] font-medium uppercase tracking-wider text-ink-muted">Admin &amp; Verification</span>
            </a>

            <button type="button" aria-controls="admin-navigation" :aria-expanded="expanded" @click="expanded = !expanded" class="mt-3 min-h-11 rounded border border-border-strong px-3 md:hidden">Admin menu</button>
            <nav id="admin-navigation" aria-label="Admin Navigation" :class="expanded ? 'flex' : 'hidden'" class="mt-6 flex-wrap gap-1 md:flex md:flex-col text-sm">
                <p class="hidden px-3 pb-1 pt-2 text-[10px] font-semibold uppercase tracking-wider text-ink-muted md:block">Overview</p>
                @foreach ([
                    ['route' => 'admin.overview', 'label' => 'Dashboard', 'icon' => 'ph-squares-four'],
                    ...(request()->attributes->get('admin_role')==='admin' ? [
                        ['route'=>'admin.accounts','label'=>'Accounts','icon'=>'ph-users'],
                        ['route'=>'admin.operations','label'=>'Email & maintenance','icon'=>'ph-clock'],
                    ] : []),
                    ['route' => 'admin.analytics', 'label' => 'Visitor Analytics', 'icon' => 'ph-chart-line-up'],
                    ['route' => 'admin.resources', 'label' => 'Resource Usage', 'icon' => 'ph-gauge'],
                ] as $item)
                    <a
                        href="{{ route($item['route']) }}" @if(request()->routeIs($item['route'])) aria-current="page" @endif
                        class="inline-flex min-h-11 items-center gap-2 rounded-lg px-3 font-medium {{ request()->routeIs($item['route']) ? 'bg-forest-soft text-forest-soft-ink' : 'text-ink-muted hover:bg-canvas hover:text-ink' }}"
                    >
                        <i class="ph {{ $item['icon'] }} text-base shrink-0" aria-hidden="true"></i>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach

                <p class="hidden px-3 pb-1 pt-3 text-[10px] font-semibold uppercase tracking-wider text-ink-muted md:block">Tourism Management</p>
                @foreach ([
                    ['route' => 'admin.research', 'label' => 'Research & Data', 'icon' => 'ph-clipboard-text'],
                    ['route' => 'admin.catalog', 'label' => 'Destination Catalog', 'icon' => 'ph-database'],
                    ...(request()->attributes->get('admin_role')==='admin' ? [['route'=>'admin.business','label'=>'Businesses','icon'=>'ph-storefront'], ['route'=>'admin.complaints','label'=>'Private reports','icon'=>'ph-lock']] : []),
                    ['route' => 'admin.queue', 'label' => 'Review Queue', 'icon' => 'ph-check-square-offset'],
                    ['route' => 'admin.updates', 'label' => 'Proposed Updates', 'icon' => 'ph-git-diff'],
                    ['route' => 'admin.duplicates', 'label' => 'Duplicate Candidates', 'icon' => 'ph-copy'],
                ] as $item)
                    <a
                        href="{{ route($item['route']) }}" @if(request()->routeIs($item['route'])) aria-current="page" @endif
                        class="inline-flex min-h-11 items-center gap-2 rounded-lg px-3 font-medium {{ request()->routeIs($item['route']) ? 'bg-forest-soft text-forest-soft-ink' : 'text-ink-muted hover:bg-canvas hover:text-ink' }}"
                    >
                        <i class="ph {{ $item['icon'] }} text-base shrink-0" aria-hidden="true"></i>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach

                <p class="hidden px-3 pb-1 pt-3 text-[10px] font-semibold uppercase tracking-wider text-ink-muted md:block">System Operations</p>
                @foreach ([
                    ['route' => 'admin.sources', 'label' => 'Information Sources', 'icon' => 'ph-globe'],
                    ['route' => 'admin.audit', 'label' => 'Audit Logs', 'icon' => 'ph-clock-counter-clockwise'],
                    ['route' => 'admin.security', 'label' => 'Security & MFA', 'icon' => 'ph-shield-check'],
                ] as $item)
                    <a
                        href="{{ route($item['route']) }}" @if(request()->routeIs($item['route'])) aria-current="page" @endif
                        class="inline-flex min-h-11 items-center gap-2 rounded-lg px-3 font-medium {{ request()->routeIs($item['route']) ? 'bg-forest-soft text-forest-soft-ink' : 'text-ink-muted hover:bg-canvas hover:text-ink' }}"
                    >
                        <i class="ph {{ $item['icon'] }} text-base shrink-0" aria-hidden="true"></i>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="mt-6 border-t border-border-subtle pt-4 text-xs">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 font-medium text-ink-muted hover:text-ink">
                    <i class="ph ph-arrow-left text-xs" aria-hidden="true"></i>
                    Back to public site
                </a>
            </div>
        </aside>

        <main class="min-w-0 p-4 sm:p-6 xl:p-8">
            @unless(config('app.browse_only'))
                <div class="relative z-40 mb-5 flex items-center justify-end gap-2 border-b border-border-subtle pb-3">
                    <x-notification-bell />
                    <x-profile-menu />
                </div>
            @endunless
            @if(config('app.browse_only'))
                <form method="post" action="{{ route('logout') }}" class="mb-4 text-right">
                    @csrf
                    <button class="min-h-11 underline" type="submit">Sign out</button>
                </form>
            @endif
            @if (session('status'))
                <div class="mb-5 rounded-md border border-forest/25 bg-forest-soft px-4 py-2.5 text-sm font-medium text-forest-soft-ink" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-5 rounded-md border border-red-300 bg-red-50 px-4 py-2.5 text-sm text-red-800" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</body>
</html>
