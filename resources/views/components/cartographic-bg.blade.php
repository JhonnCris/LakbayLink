@props([
    'variant' => 'hero', // hero | heading | auth | footer
])

<div aria-hidden="true" class="pointer-events-none select-none overflow-hidden {{ $attributes->get('class', 'absolute inset-0') }}">
    @if ($variant === 'hero')
        {{-- Topographic contours & subtle terracotta journey pathway framing hero edges --}}
        <svg class="absolute -right-24 -top-12 h-[360px] w-[460px] opacity-[0.14] text-sage" viewBox="0 0 460 360" fill="none">
            <path d="M40 280C110 250 140 160 220 140C300 120 350 40 430 30" stroke="currentColor" stroke-width="1.2"/>
            <path d="M70 320C145 280 185 190 265 170C345 150 385 85 455 70" stroke="currentColor" stroke-width="1"/>
            <path d="M110 350C185 310 225 230 305 210C385 190 415 130 470 115" stroke="currentColor" stroke-width="0.9"/>
            <path d="M35 225C105 200 165 125 245 110C315 95 365 40 420 15" stroke="#B97550" stroke-width="1.2" stroke-dasharray="4 5"/>
        </svg>
        <svg class="hidden sm:block absolute -left-28 top-8 h-[280px] w-[300px] opacity-[0.12] text-sage" viewBox="0 0 300 280" fill="none">
            <path d="M10 40C70 65 95 135 160 155C215 172 240 220 275 265" stroke="currentColor" stroke-width="1.1"/>
            <path d="M-15 80C45 105 70 175 135 195C190 212 215 245 245 285" stroke="currentColor" stroke-width="0.9"/>
        </svg>
    @elseif ($variant === 'heading')
        <svg class="absolute right-0 top-0 h-full w-[320px] opacity-[0.13] text-sage" viewBox="0 0 320 120" fill="none" preserveAspectRatio="none">
            <path d="M40 110C110 90 155 40 230 35C275 32 300 18 320 10" stroke="currentColor" stroke-width="1.1"/>
            <path d="M85 120C145 98 190 62 255 58C290 56 308 42 325 32" stroke="#B97550" stroke-width="1" stroke-dasharray="3 4"/>
        </svg>
    @elseif ($variant === 'auth')
        <svg class="absolute -left-24 top-10 h-[380px] w-[380px] opacity-[0.16] text-sage" viewBox="0 0 380 380" fill="none">
            <path d="M20 300C95 260 115 170 195 150C275 130 315 55 370 40" stroke="currentColor" stroke-width="1.2"/>
            <path d="M55 340C130 300 150 210 230 190C310 170 340 95 390 80" stroke="#B97550" stroke-width="1.1" stroke-dasharray="4 5"/>
        </svg>
        <svg class="absolute -right-24 bottom-0 h-[340px] w-[360px] opacity-[0.14] text-sage" viewBox="0 0 360 340" fill="none">
            <path d="M10 290C90 250 130 175 215 160C280 148 320 85 360 55" stroke="currentColor" stroke-width="1.2"/>
        </svg>
    @elseif ($variant === 'footer')
        <svg class="absolute inset-0 h-full w-full opacity-[0.14] text-sage" viewBox="0 0 1280 220" fill="none" preserveAspectRatio="none">
            <path d="M0 175C220 135 360 195 580 155C790 117 980 175 1280 120" stroke="currentColor" stroke-width="1.2"/>
            <path d="M0 195C260 155 410 215 650 178C860 145 1040 198 1280 148" stroke="#B97550" stroke-width="1.1" stroke-dasharray="5 6"/>
        </svg>
    @endif
</div>
