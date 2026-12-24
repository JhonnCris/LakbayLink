@php
    $activeCurrency = session('lakbay_currency', request()->cookie('lakbay_currency', 'PHP'));
    if (! in_array($activeCurrency, \App\Domains\Shared\Support\CurrencyFormatter::SUPPORTED_CURRENCIES, true)) {
        $activeCurrency = 'PHP';
    }
    $activeSymbol = \App\Domains\Shared\Support\CurrencyFormatter::CURRENCY_META[$activeCurrency]['symbol'] ?? '₱';
    $fxBundle = $activeCurrency !== 'PHP' ? \App\Domains\Shared\Support\CurrencyFormatter::referenceRates() : null;
@endphp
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

    <header class="border-b border-border-subtle bg-canvas/95 backdrop-blur-sm sticky top-0 z-30">
        <div class="lakbay-container flex min-h-16 items-center justify-between gap-1 sm:gap-4">
            <a href="{{ url('/') }}" class="shrink-0 py-1">
                <x-brand-logo />
            </a>

            <nav aria-label="Primary Navigation" class="flex items-center gap-2 sm:gap-6 text-[11px] sm:text-sm font-medium text-ink-muted">
                <a href="{{ url('/') }}" class="inline-flex min-h-11 items-center hover:text-ink {{ request()->is('/') ? 'text-ink font-semibold' : '' }}" @if(request()->is('/')) aria-current="page" @endif>
                    {{ __('lakbay.nav.discover') }}
                </a>
                <a href="{{ url('/explore') }}" class="inline-flex min-h-11 items-center hover:text-ink {{ request()->is('explore') ? 'text-ink font-semibold' : '' }}" @if(request()->is('explore')) aria-current="page" @endif>
                    {{ __('lakbay.nav.explore') }}
                </a>
                <a href="{{ auth()->check() ? route('trips.index') : route('trips.guest') }}" class="hidden sm:inline-flex min-h-11 items-center hover:text-ink {{ request()->is('trips*') || request()->is('my-trips') ? 'text-ink font-semibold' : '' }}" @if(request()->is('trips*') || request()->is('my-trips')) aria-current="page" @endif>
                    {{ __('lakbay.nav.trips') }}
                </a>
            </nav>

            <div class="flex items-center gap-1 sm:gap-2 shrink-0" x-data="{ prefsOpen: false }" @keydown.escape.window="prefsOpen = false">
                <div class="relative">
                    <button
                        type="button"
                        @click="prefsOpen = !prefsOpen"
                        :aria-expanded="prefsOpen.toString()"
                        aria-controls="currency-language-popover"
                        aria-label="Currency and language preferences"
                        class="inline-flex min-h-9 sm:min-h-10 items-center gap-1 rounded-md border border-border-subtle bg-surface px-1.5 sm:px-3 text-xs font-medium text-ink hover:border-border-strong cursor-pointer whitespace-nowrap"
                    >
                        <i class="ph ph-globe text-sm text-forest shrink-0" aria-hidden="true"></i>
                        <span class="sm:hidden">{{ $activeSymbol }}</span>
                        <span class="hidden sm:inline">{{ $activeCurrency }} {{ $activeSymbol }} · EN</span>
                        <i class="ph ph-caret-down text-[10px] text-ink-muted shrink-0 hidden sm:inline" aria-hidden="true"></i>
                    </button>

                    <!-- Anchored desktop popover / Mobile bottom sheet -->
                    <div
                        x-show="prefsOpen"
                        x-cloak
                        @click.outside="prefsOpen = false"
                        id="currency-language-popover"
                        role="dialog"
                        aria-label="Currency and language settings"
                        class="composer-shadow fixed inset-x-0 bottom-0 z-50 rounded-t-2xl border border-border-strong bg-surface p-5 sm:absolute sm:inset-x-auto sm:bottom-auto sm:right-0 sm:top-[calc(100%+8px)] sm:w-80 sm:rounded-lg"
                    >
                        <div class="mb-3 flex items-center justify-between">
                            <h2 class="text-sm font-semibold text-ink">Display preferences</h2>
                            <button type="button" @click="prefsOpen = false" class="inline-flex min-h-8 min-w-8 items-center justify-center rounded text-ink-muted hover:text-ink cursor-pointer" aria-label="Close preferences">
                                <i class="ph ph-x text-sm" aria-hidden="true"></i>
                            </button>
                        </div>

                        <form method="post" action="{{ route('preferences.update') }}" class="space-y-4 text-xs">
                            @csrf
                            <div>
                                <label for="pref-currency" class="mb-1 block font-semibold text-ink-muted">Currency display</label>
                                <select id="pref-currency" name="currency" class="min-h-10 w-full rounded-md border border-border-strong bg-canvas px-3 text-xs text-ink">
                                    @foreach (\App\Domains\Shared\Support\CurrencyFormatter::CURRENCY_META as $code => $meta)
                                        <option value="{{ $code }}" @selected($activeCurrency === $code)>{{ $meta['label'] }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1.5 text-[11px] leading-snug text-ink-muted">
                                    @if ($activeCurrency === 'PHP')
                                        Showing original establishment PHP (₱) prices.
                                    @elseif ($fxBundle)
                                        Reference conversion via ECB ({{ $fxBundle['date'] }}) shown alongside native PHP (₱) prices.
                                    @else
                                        Reference exchange rates unavailable offline — displaying original PHP (₱) prices.
                                    @endif
                                </p>
                            </div>

                            <div>
                                <label for="pref-locale" class="mb-1 block font-semibold text-ink-muted">Interface language</label>
                                <select id="pref-locale" name="locale" class="min-h-10 w-full rounded-md border border-border-strong bg-canvas px-3 text-xs text-ink">
                                    <option value="en" selected>English (EN — Full interface)</option>
                                </select>
                                <p class="mt-1.5 text-[11px] leading-snug text-ink-muted">
                                    Interface text is in English. Natural-language search understands English, Filipino, and Bisaya.
                                </p>
                            </div>

                            <div class="flex items-center justify-end gap-2 border-t border-border-subtle pt-3">
                                <button type="button" @click="prefsOpen = false" class="min-h-9 rounded-md px-3 font-medium text-ink-muted hover:text-ink cursor-pointer">Cancel</button>
                                <button type="submit" class="min-h-9 rounded-md bg-forest px-4 font-semibold text-white hover:bg-forest-hover cursor-pointer">Save</button>
                            </div>
                        </form>
                    </div>
                </div>

                @auth
                    <a href="{{ route('saved.index') }}" aria-label="Saved places" class="inline-flex min-h-9 min-w-9 sm:min-h-10 sm:min-w-10 items-center justify-center rounded-md border border-border-subtle bg-surface px-2 text-ink hover:border-border-strong">
                        <i class="ph ph-bookmark-simple text-base" aria-hidden="true"></i>
                    </a>
                    <a href="{{ route('account') }}" aria-label="Account settings" class="inline-flex min-h-9 min-w-9 sm:min-h-10 sm:min-w-10 items-center justify-center gap-1.5 rounded-md border border-border-subtle bg-surface px-2 sm:px-3 text-sm font-medium text-ink hover:border-border-strong whitespace-nowrap">
                        <i class="ph ph-user text-base" aria-hidden="true"></i>
                        <span class="hidden sm:inline">{{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}</span>
                    </a>
                @else
                    <a href="{{ route('login') }}" aria-label="{{ __('lakbay.nav.sign_in') }}" class="inline-flex min-h-10 min-w-10 items-center justify-center gap-1.5 rounded-md border border-border-subtle bg-surface px-2.5 sm:px-3 text-sm font-medium text-ink hover:border-border-strong whitespace-nowrap">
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

    <main id="main-content" class="relative flex-1">
        @yield('content')
    </main>

    <footer class="relative mt-16 overflow-hidden bg-evergreen py-9 text-xs text-canvas/85">
        <x-cartographic-bg variant="footer" />
        <div class="lakbay-container relative z-10 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="space-y-1">
                <x-brand-logo variant="light" />
                <p class="text-canvas/75">Davao City &amp; Island Garden City of Samal · Preference-based tourism discovery</p>
            </div>
            <div class="space-y-1 sm:text-right">
                <p>{{ __('lakbay.disclosure.footer_sample') }}</p>
                <p class="text-canvas/65">Interface: English · Search: EN / Filipino / Bisaya</p>
            </div>
        </div>
    </footer>
</body>
</html>
