@php
    $activeCurrency = session('lakbay_currency', request()->cookie('lakbay_currency', 'PHP'));
    if (! in_array($activeCurrency, \App\Domains\Shared\Support\CurrencyFormatter::SUPPORTED_CURRENCIES, true)) {
        $activeCurrency = 'PHP';
    }
    $activeLocale = app()->getLocale();
    $activeLocaleBadge = strtoupper($activeLocale);
    $activeSymbol = \App\Domains\Shared\Support\CurrencyFormatter::CURRENCY_META[$activeCurrency]['symbol'] ?? '₱';
    $fxBundle = $activeCurrency !== 'PHP' ? \App\Domains\Shared\Support\CurrencyFormatter::referenceRates() : null;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $activeLocale) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#17372C">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <title>@yield('title', __('lakbay.brand') . ' — Davao & Samal Discovery')</title>
    @if(config('app.public_access') && request()->routeIs('home', 'explore', 'destinations.show'))
        @php
            $canonical = rtrim(config('app.url'), '/').route(request()->route()->getName(), request()->route()->parameters(), false);
            $description = \Illuminate\Support\Str::limit(strip_tags(($destination ?? null)?->visitorSummary() ?? 'Explore destinations in Davao City and the Island Garden City of Samal. Compare costs, check visitor information and plan a trip.'), 160);
        @endphp
        <link rel="canonical" href="{{ $canonical }}">
        <meta name="description" content="{{ $description }}">
        <meta property="og:title" content="@yield('title', 'LakbayLink — Davao & Samal Discovery')">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="LakbayLink">
        <meta property="og:url" content="{{ $canonical }}">
        <meta property="og:description" content="{{ $description }}">
        <meta property="og:image" content="{{ ($hero ?? $destination ?? null)?->media->first()?->displayUrl(true) ?? asset('favicon.png') }}">
    @else
        <meta name="robots" content="noindex, nofollow">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Newsreader:opsz,wght@6..72,400;6..72,500;6..72,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-canvas text-ink antialiased">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-forest focus:px-4 focus:py-2 focus:text-white">
        {{ __('lakbay.nav.skip_to_content') }}
    </a>

    <header x-data="{ menu: false }" @keydown.escape.window="menu = false" @click.outside="menu = false" class="border-b border-border-subtle bg-canvas/95 backdrop-blur-sm sticky top-0 z-30">
        <div class="lakbay-container flex min-h-16 items-center justify-between gap-1 sm:gap-4">
            <a href="{{ url('/') }}" class="shrink-0 py-1">
                <x-brand-logo />
            </a>

            <nav aria-label="Primary Navigation" class="hidden lg:flex items-center gap-2 sm:gap-6 text-[11px] sm:text-sm font-medium text-ink-muted">
                <a href="{{ url('/explore') }}" class="inline-flex min-h-11 items-center hover:text-ink {{ request()->is('explore') ? 'text-ink font-semibold' : '' }}" @if(request()->is('explore')) aria-current="page" @endif>
                    {{ __('lakbay.nav.explore') }}
                </a>
                <a class="inline-flex min-h-11 items-center hover:text-ink" href="{{ route('home') }}#categories">{{ __('lakbay.home.discover') }}</a>
                <a class="inline-flex min-h-11 items-center hover:text-ink" href="{{ route('info.about') }}">{{ __('lakbay.footer.about') }}</a>
                <a href="{{ auth()->check() ? route('trips.index') : route('trips.guest') }}" class="hidden sm:inline-flex min-h-11 items-center hover:text-ink {{ request()->is('trips*') || request()->is('my-trips') ? 'text-ink font-semibold' : '' }}" @if(request()->is('trips*') || request()->is('my-trips')) aria-current="page" @endif>
                    {{ __('lakbay.nav.trips') }}
                </a>
            </nav>

            <div class="flex items-center gap-1 sm:gap-2 shrink-0" x-data="{ prefsOpen: false, selectedLocale: @js($activeLocale) }" @keydown.escape.window="prefsOpen = false">
                <div class="relative">
                    <button
                        type="button"
                        @click="prefsOpen = !prefsOpen; menu = false"
                        :aria-expanded="prefsOpen.toString()"
                        aria-controls="currency-language-popover"
                        aria-label="{{ $activeCurrency }} {{ $activeSymbol }} · {{ $activeLocaleBadge }} — {{ __('lakbay.prefs.button_aria') }}"
                        class="inline-flex min-h-9 sm:min-h-10 items-center gap-1 rounded-md border border-border-subtle bg-surface px-1.5 sm:px-3 text-xs font-medium text-ink hover:border-border-strong cursor-pointer whitespace-nowrap"
                    >
                        <i class="ph ph-globe text-sm text-forest shrink-0" aria-hidden="true"></i>
                        <span class="sm:hidden">{{ $activeLocaleBadge }}</span>
                        <span class="hidden sm:inline">{{ $activeCurrency }} {{ $activeSymbol }} · {{ $activeLocaleBadge }}</span>
                        <i class="ph ph-caret-down text-[10px] text-ink-muted shrink-0 hidden sm:inline" aria-hidden="true"></i>
                    </button>

                    <!-- Refined Display Preferences Panel (Desktop Popover / Mobile Bottom Sheet) -->
                    <div
                        x-show="prefsOpen"
                        x-cloak
                        @click.outside="prefsOpen = false"
                        id="currency-language-popover"
                        role="dialog"
                        aria-label="{{ __('lakbay.prefs.title') }}"
                        class="composer-shadow fixed inset-x-0 bottom-0 z-50 rounded-t-2xl border border-border-strong bg-surface p-5 sm:absolute sm:inset-x-auto sm:bottom-auto sm:right-0 sm:top-[calc(100%+8px)] sm:w-[340px] sm:rounded-xl"
                    >
                        <div class="mb-4 flex items-center justify-between border-b border-border-subtle pb-3">
                            <h2 class="text-sm font-semibold text-ink">{{ __('lakbay.prefs.title') }}</h2>
                            <button type="button" @click="prefsOpen = false" class="inline-flex min-h-8 min-w-8 items-center justify-center rounded-md text-ink-muted hover:bg-canvas hover:text-ink cursor-pointer" aria-label="{{ __('lakbay.explore.close') }}">
                                <i class="ph ph-x text-sm" aria-hidden="true"></i>
                            </button>
                        </div>

                        <form method="post" action="{{ route('preferences.update') }}" class="space-y-4 text-xs">
                            @csrf
                            <input type="hidden" name="locale" :value="selectedLocale">

                            <div>
                                <p class="mb-2 flex items-center gap-1.5 font-semibold text-ink">
                                    <i class="ph ph-translate text-sm text-forest" aria-hidden="true"></i>
                                    <span>{{ __('lakbay.prefs.language_heading') }}</span>
                                </p>
                                <div class="grid gap-1.5" role="radiogroup" aria-label="{{ __('lakbay.prefs.language_heading') }}">
                                    @foreach (['en', 'fil', 'ceb'] as $langCode)
                                        <button
                                            type="button"
                                            role="radio"
                                            @click="selectedLocale = '{{ $langCode }}'"
                                            :aria-checked="(selectedLocale === '{{ $langCode }}').toString()"
                                            :class="selectedLocale === '{{ $langCode }}' ? 'border-forest bg-forest-soft text-forest-soft-ink font-semibold' : 'border-border-subtle bg-canvas text-ink hover:border-border-strong'"
                                            class="flex min-h-10 w-full items-center justify-between rounded-lg border px-3 text-left transition-colors cursor-pointer"
                                        >
                                            <span>{{ __('lakbay.prefs.languages.' . $langCode) }}</span>
                                            <i
                                                x-show="selectedLocale === '{{ $langCode }}'"
                                                class="ph-fill ph-check-circle text-base text-forest shrink-0"
                                                aria-hidden="true"
                                            ></i>
                                        </button>
                                    @endforeach
                                </div>
                                <p class="mt-1.5 text-[11px] leading-snug text-ink-muted">
                                    {{ __('lakbay.prefs.language_note') }}
                                </p>
                            </div>

                            <div class="border-t border-border-subtle pt-3.5">
                                <label for="pref-currency" class="mb-1.5 flex items-center gap-1.5 font-semibold text-ink">
                                    <i class="ph ph-coins text-sm text-forest" aria-hidden="true"></i>
                                    <span>{{ __('lakbay.prefs.currency_heading') }}</span>
                                </label>
                                <select id="pref-currency" name="currency" class="min-h-10 w-full rounded-lg border border-border-strong bg-canvas px-3 text-xs text-ink">
                                    @foreach (\App\Domains\Shared\Support\CurrencyFormatter::CURRENCY_META as $code => $meta)
                                        <option value="{{ $code }}" @selected($activeCurrency === $code)>{{ $meta['label'] }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1.5 text-[11px] leading-snug text-ink-muted">
                                    @if ($activeCurrency === 'PHP')
                                        {{ __('lakbay.prefs.currency_php_note') }}
                                    @elseif ($fxBundle)
                                        {{ __('lakbay.prefs.currency_fx_note', ['date' => $fxBundle['date']]) }}
                                    @else
                                        {{ __('lakbay.prefs.currency_offline_note') }}
                                    @endif
                                </p>
                            </div>

                            <div class="flex items-center justify-end gap-2 border-t border-border-subtle pt-3">
                                <button type="button" @click="prefsOpen = false" class="min-h-9 rounded-md px-3 font-medium text-ink-muted hover:text-ink cursor-pointer">{{ __('lakbay.prefs.cancel') }}</button>
                                <button type="submit" class="min-h-9 rounded-md bg-forest px-4 font-semibold text-white hover:bg-forest-hover cursor-pointer">{{ __('lakbay.prefs.save') }}</button>
                            </div>
                        </form>
                    </div>
                </div>

                @if(auth()->check() && !config('app.browse_only'))
                    <x-notification-bell />
                @endif
                @if(config('app.browse_only'))
                    @auth
                        <a href="{{ route('admin.overview') }}" class="text-sm underline">Administration</a>
                    @endauth
                @else
                @auth
                    <a href="{{ route('saved.index') }}" aria-label="{{ __('lakbay.nav.saved') }}" class="inline-flex min-h-9 min-w-9 sm:min-h-10 sm:min-w-10 items-center justify-center rounded-md border border-border-subtle bg-surface px-2 text-ink hover:border-border-strong">
                        <i class="ph ph-bookmark-simple text-base" aria-hidden="true"></i>
                    </a>
                    <a href="{{ route('account') }}" class="inline-flex min-h-9 min-w-9 sm:min-h-10 sm:min-w-10 items-center justify-center gap-1.5 rounded-md border border-border-subtle bg-surface px-2 sm:px-3 text-sm font-medium text-ink hover:border-border-strong whitespace-nowrap">
                        <span class="sr-only">{{ __('lakbay.nav.account') }}</span>
                        <i class="ph ph-user text-base" aria-hidden="true"></i>
                        <span class="hidden sm:inline">{{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}</span>
                    </a>
                @else
                    <a class="hidden min-h-10 items-center px-2 text-sm font-semibold text-forest xl:inline-flex" href="{{ route('register') }}">{{ __('lakbay.auth.create_account') }}</a>
                    <a href="{{ route('login', request()->routeIs('home', 'explore', 'compare', 'destinations.show', 'trips.guest', 'info.*') ? ['intended' => request()->fullUrl()] : []) }}" aria-label="{{ __('lakbay.nav.sign_in') }}" class="inline-flex min-h-10 min-w-10 items-center justify-center gap-1.5 rounded-md border border-border-subtle bg-surface px-2.5 sm:px-3 text-sm font-medium text-ink hover:border-border-strong whitespace-nowrap">
                        <i class="ph ph-user text-base" aria-hidden="true"></i>
                        <span class="hidden sm:inline">{{ __('lakbay.nav.sign_in') }}</span>
                    </a>
                @endauth
                @endif
                <button type="button" class="grid size-11 cursor-pointer place-items-center rounded-lg text-2xl lg:hidden" aria-controls="mobile-menu" :aria-expanded="menu.toString()" @click="menu = !menu; prefsOpen = false" aria-label="Menu"><i class="ph ph-list" aria-hidden="true"></i></button>
            </div>
        </div>
        <nav id="mobile-menu" x-show="menu" x-cloak @click="menu = false" class="lakbay-container grid border-t border-border-subtle bg-canvas pb-3 text-sm text-evergreen lg:hidden" aria-label="Mobile">
            <a class="py-3" href="{{ route('explore') }}">{{ __('lakbay.home.browse') }}</a>
            <a class="py-3" href="{{ route('home') }}#categories">{{ __('lakbay.home.discover') }}</a>
            <a class="py-3" href="{{ route('info.about') }}">{{ __('lakbay.footer.about') }}</a>
            <a class="py-3" href="{{ auth()->check() ? route('trips.index') : route('trips.guest') }}">{{ __('lakbay.nav.trips') }}</a>
            @if(! config('app.browse_only') && auth()->guest())
                <a class="py-3" href="{{ route('register') }}">{{ __('lakbay.auth.create_account') }}</a>
            @endif
        </nav>
    </header>

    @if (session('status'))
        <div class="border-b border-forest/20 bg-forest-soft py-2.5 text-center text-sm font-medium text-forest-soft-ink" role="status">
            <div class="lakbay-container">{{ session('status') }}</div>
        </div>
    @endif

    @auth
        @if (config('circles.enabled') && !request()->routeIs('circles.index') && auth()->user()->email_verified_at && !config('app.browse_only'))
            @php
                $sharing = DB::table('circle_members')->join('circle_locations','member_id','circle_members.id')
                    ->where('user_id', auth()->id())->where('expires_at','>',now())->exists();
            @endphp
            @if ($sharing)
                <a class="block bg-forest p-3 text-center text-sm font-semibold text-white" href="{{ route('circles.index') }}">Location sharing active · Review or stop</a>
            @endif
        @endif
    @endauth
    <main id="main-content" class="relative flex-1">
        @yield('content')
    </main>

    <footer class="relative mt-16 overflow-hidden bg-evergreen py-12 text-xs text-canvas/85">
        <x-cartographic-bg variant="footer" />
        <div class="lakbay-container relative z-10 space-y-8">
            <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                <div class="space-y-3">
                    <x-brand-logo variant="light" />
                    <p class="max-w-xs leading-relaxed text-canvas/80">{{ __('lakbay.footer.tagline') }}</p>
                </div>

                <div>
                    <h2 class="mb-3 font-semibold uppercase tracking-wider text-[11px] text-canvas/70">{{ __('lakbay.footer.discover_heading') }}</h2>
                    <ul class="space-y-2 text-canvas/90">
                        <li><a href="{{ route('explore') }}" class="hover:text-white hover:underline">{{ __('lakbay.categories.all') }}</a></li>
                        <li><a href="{{ route('explore', ['cat' => 'dining']) }}" class="hover:text-white hover:underline">{{ __('lakbay.categories.dining') }}</a></li>
                        <li><a href="{{ route('explore', ['cat' => 'cafes']) }}" class="hover:text-white hover:underline">{{ __('lakbay.categories.cafes') }}</a></li>
                        <li><a href="{{ route('explore', ['cat' => 'beaches']) }}" class="hover:text-white hover:underline">{{ __('lakbay.categories.beaches') }}</a></li>
                        <li><a href="{{ route('explore', ['cat' => 'hotels']) }}" class="hover:text-white hover:underline">{{ __('lakbay.categories.hotels') }}</a></li>
                        <li><a href="{{ route('explore', ['cat' => 'nature']) }}" class="hover:text-white hover:underline">{{ __('lakbay.categories.nature') }}</a></li>
                    </ul>
                </div>

                <div>
                    <h2 class="mb-3 font-semibold uppercase tracking-wider text-[11px] text-canvas/70">{{ __('lakbay.footer.plan_heading') }}</h2>
                    <ul class="space-y-2 text-canvas/90">
                        <li><a href="{{ auth()->check() ? route('trips.index') : route('trips.guest') }}" class="hover:text-white hover:underline">{{ __('lakbay.nav.trips') }}</a></li>
                        @unless(config('app.browse_only'))
                            @if (auth()->check() && config('circles.enabled'))
                                <li><a href="{{ route('circles.index') }}" class="hover:text-white hover:underline">Travel Circles</a></li>
                            @endif
                            <li><a href="{{ route('saved.index') }}" class="hover:text-white hover:underline">{{ __('lakbay.nav.saved') }}</a></li>
                        @endunless
                        <li><a href="{{ route('compare') }}" class="hover:text-white hover:underline">{{ __('lakbay.compare.title') }}</a></li>
                    </ul>
                </div>

                <div>
                    <h2 class="mb-3 font-semibold uppercase tracking-wider text-[11px] text-canvas/70">{{ __('lakbay.footer.info_heading') }}</h2>
                    <ul class="space-y-2 text-canvas/90">
                        <li><a href="{{ route('info.about') }}" class="hover:text-white hover:underline">{{ __('lakbay.footer.about') }}</a></li>
                        <li><a href="{{ route('info.recommendations') }}" class="hover:text-white hover:underline">{{ __('lakbay.footer.how_recommendations') }}</a></li>
                        <li><a href="{{ route('info.verification') }}" class="hover:text-white hover:underline">{{ __('lakbay.footer.verification') }}</a></li>
                        <li><a href="{{ route('info.privacy') }}" class="hover:text-white hover:underline">{{ __('lakbay.footer.privacy') }}</a></li>
                        <li><a href="{{ route('info.terms') }}" class="hover:text-white hover:underline">{{ __('lakbay.footer.terms') }}</a></li>
                        <li><a href="{{ route('home') }}#photo-credits" class="hover:underline">{{ __('lakbay.detail.photo_credits') }}</a></li>
                        <li><a href="{{ route('info.report') }}" class="hover:text-white hover:underline">{{ __('lakbay.footer.report') }}</a></li>
                    </ul>
                </div>
            </div>

            <div class="flex flex-col gap-2 border-t border-white/15 pt-5 text-[11px] text-canvas/75 sm:flex-row sm:items-center sm:justify-between">
                <p>{{ __('lakbay.footer.notice') }}</p>
                <p class="shrink-0 text-canvas/65">{{ __('lakbay.footer.langs', ['lang' => __('lakbay.prefs.languages.' . $activeLocale)]) }}</p>
            </div>
        </div>
    </footer>
    @if (request()->routeIs('home', 'explore', 'compare', 'destinations.show', 'trips.guest', 'saved.index', 'circles.index'))
        <x-destination-map />
    @endif
</body>
</html>
