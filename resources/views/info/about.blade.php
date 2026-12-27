@extends('layouts.app')
@section('title', 'About LakbayLink — Davao City & Samal')
@section('content')
<article class="ll-about lakbay-container">
    <div class="ll-intro">
        <p class="ll-eyebrow">Davao City &amp; Samal · Philippines</p>
        <h1>About LakbayLink</h1>
        <p>LakbayLink is an independent guide to places to visit, eat and stay in Davao City and the Island Garden City of Samal.</p>
        <a class="ll-primary" href="{{ route('explore') }}">Explore destinations <i class="ph ph-arrow-up-right"></i></a>
    </div>
    <section class="ll-story">
        <figure>
            <img src="{{ asset('images/founder.webp') }}" alt="Jhonn Crisler C. Lazar" width="768" height="762">
            <figcaption><strong>Jhonn Crisler C. Lazar</strong><span>Founder and Developer</span>
                <span>BS Information Technology<br>University of Mindanao</span>
                <span><i class="ph ph-map-pin"></i> Davao City, Philippines</span>
            </figcaption>
        </figure>
        <div>
            <p class="ll-eyebrow">A note from the founder</p>
            <h2>Why I built LakbayLink</h2>
            <p>As an Information Technology student in Davao City, I wanted to make it easier to plan a day out close to home. Finding a place is only the first step. You also need to know how to get there, what it might cost and which stops fit into the same day.</p>
            <p>I built LakbayLink to bring those decisions together. You can compare destinations, check a route on the map and arrange stops by day. Travel Circles helps groups coordinate when they choose to share their location.</p>
            <p>My goal is to keep local travel information accessible and reliable, and to help visitors find the local businesses and communities behind the places they visit.</p>
        </div>
    </section>
    <section class="ll-principles">
        <div><i class="ph ph-map-trifold"></i><h2>Plan at your pace</h2><p>Search in English, Filipino or Bisaya. Start a trip without an account and estimate costs in Philippine pesos.</p></div>
        <div><i class="ph ph-lock-key"></i><h2>Share by choice</h2><p>Joining a circle never starts location sharing. Adults can choose who to share with, for how long and at what precision.</p><a href="{{ route('info.privacy') }}">Privacy notice</a></div>
        <div><i class="ph ph-leaf"></i><h2>Visit responsibly</h2><p>Check opening hours and local rules before leaving. Respect private spaces, take waste home and support local guides.</p><a href="{{ route('info.verification') }}">How we verify information</a></div>
    </section>
    <footer class="flex flex-wrap items-center justify-between gap-3 py-6 text-sm">
        <span>LakbayLink v{{ config('app.version') }}</span>
        <a class="map-action" href="{{ route('info.report') }}"><i class="ph ph-chat-circle-text"></i>Help and feedback</a>
    </footer>
</article>
@endsection
