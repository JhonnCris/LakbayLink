<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('lakbay.brand') . ' — Davao & Samal Discovery')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Newsreader:opsz,wght@6..72,400;6..72,500;6..72,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-canvas text-ink antialiased">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-forest focus:px-4 focus:py-2 focus:text-white">
        Skip to main content
    </a>

    <header class="border-b border-border-subtle bg-canvas">
        <div class="lakbay-container flex min-h-16 items-center justify-between gap-1.5 sm:gap-4">
            <a href="{{ url('/') }}" class="font-serif text-[1.12rem] sm:text-[1.45rem] font-semibold tracking-tight text-ink whitespace-nowrap shrink-0">
                LakbayLink<span class="text-forest">.</span>
            </a>

            <nav aria-label="Primary Navigation" class="flex items-center gap-2 sm:gap-6 text-xs sm:text-sm font-medium text-ink-muted">
                <a href="{{ url('/') }}" class="inline-flex min-h-11 items-center hover:text-ink {{ request()->is('/') ? 'text-ink' : '' }}" @if(request()->is('/')) aria-current="page" @endif>
                    {{ __('lakbay.nav.discover') }}
                </a>
                <a href="{{ url('/explore') }}" class="inline-flex min-h-11 items-center hover:text-ink {{ request()->is('explore') ? 'text-ink' : '' }}" @if(request()->is('explore')) aria-current="page" @endif>
                    {{ __('lakbay.nav.explore') }}
                </a>
                <a href="{{ auth()->check() ? route('trips.index') : route('login') }}" class="hidden sm:inline-flex min-h-11 items-center hover:text-ink {{ request()->is('trips*') ? 'text-ink' : '' }}" @if(request()->is('trips*')) aria-current="page" @endif>
                    {{ __('lakbay.nav.trips') }}
                </a>
            </nav>

            <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                <span class="hidden md:inline-flex min-h-10 items-center gap-1.5 rounded-md border border-border-subtle px-3 text-xs font-medium text-ink-muted">
                    <i class="ph ph-globe text-sm" aria-hidden="true"></i>
                    PHP ₱ · EN
                </span>
                @auth
                    <a href="{{ route('saved.index') }}" aria-label="Saved places" class="inline-flex min-h-9 min-w-9 sm:min-h-10 sm:min-w-10 items-center justify-center rounded-md border border-border-subtle px-2 text-ink hover:border-border-strong">
                        <i class="ph ph-bookmark-simple text-base" aria-hidden="true"></i>
                    </a>
                    <a href="{{ route('account') }}" aria-label="Account settings" class="inline-flex min-h-9 min-w-9 sm:min-h-10 sm:min-w-10 items-center justify-center gap-1.5 rounded-md border border-border-subtle px-2 sm:px-3 text-sm font-medium text-ink hover:border-border-strong whitespace-nowrap">
                        <i class="ph ph-user text-base" aria-hidden="true"></i>
                        <span class="hidden sm:inline">{{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}</span>
                    </a>
                @else
                    <a href="{{ route('login') }}" aria-label="{{ __('lakbay.nav.sign_in') }}" class="inline-flex min-h-10 min-w-10 items-center justify-center gap-1.5 rounded-md border border-border-subtle px-2.5 sm:px-3 text-sm font-medium text-ink hover:border-border-strong whitespace-nowrap">
                        <i class="ph ph-user text-base" aria-hidden="true"></i>
                        <span class="hidden sm:inline">{{ __('lakbay.nav.sign_in') }}</span>
                    </a>
                @endauth
            </div>
        </div>
    </header>

    @if (session('status'))
        <div class="border-b border-forest/20 bg-forest-soft py-2.5 text-center text-sm font-medium text-forest-soft-ink" role="status">
            <div class="lakbay-container">{{ session('status') }}</div>
        </div>
    @endif

    <main id="main-content" class="flex-1">
        @yield('content')
    </main>

    <footer class="mt-14 border-t border-border-subtle py-7 text-xs text-ink-muted">
        <div class="lakbay-container flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <span>LakbayLink · Davao City &amp; Samal Island</span>
            <span>{{ __('lakbay.disclosure.footer_sample') }}</span>
        </div>
    </footer>
</body>
</html>
