@extends('layouts.app')
@section('title', 'Travel Circles — LakbayLink')
@section('content')
<div class="lakbay-container py-8" x-data="circles" data-user="{{ $id }}" data-url="{{ route('circles.index', [], false) }}"
     x-on:stop-circle.window="act('locations/stop',{circle:$event.detail})">
    <div x-cloak x-show="busy || feedback" role="status" aria-live="polite" class="pointer-events-none fixed inset-x-3 bottom-5 z-[1200] mx-auto flex w-fit max-w-[90vw] items-center gap-2 rounded-lg bg-evergreen px-4 py-3 text-sm font-semibold text-white shadow-lg">
        <i aria-hidden="true" class="ph" :class="busy ? 'ph-spinner-gap motion-safe:animate-spin' : 'ph-check-circle'"></i>
        <span x-text="stopping ? 'Stopping sharing…' : busy ? pending : feedback"></span>
    </div>
    <div class="mx-auto max-w-3xl space-y-5 break-words text-sm text-ink [&_input]:min-h-11 [&_input]:w-full [&_input]:rounded-lg [&_input]:border [&_input]:border-border-strong [&_input]:px-3 [&_summary]:cursor-pointer">
        <h1 class="font-serif text-3xl text-evergreen">Travel Circles</h1>
        <p>Plan together in a private group. Joining shares your name. Your location stays private until you choose to share it.</p>
        <div class="sticky top-0 z-20 space-y-1 bg-surface" aria-live="polite">
            <p x-show="!ready" class="p-2">Sharing status unavailable. Checking your connection…</p>
            <p x-cloak x-show="error" role="alert" class="p-2 text-terracotta-ink" x-text="error"></p>
            <div x-show="!ready || rows.some(r => r.id === me)" class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-forest p-3 text-white">
                <span x-text="ready ? 'Sharing active · ' + rows.filter(r => r.id === me).length + ' circle(s)' : 'Check sharing before leaving'"></span>
                <button :disabled="stopping" class="map-action text-red-800! border-red-300!" @click="act('locations/stop-all',{})">Stop all sharing</button>
            </div>
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
            <details class="rounded-lg border border-border-subtle bg-surface p-4">
                <summary class="font-semibold text-forest">Create circle</summary>
                <form class="mt-3 space-y-3" @submit.prevent="act('create',Object.fromEntries(new FormData($el)))">
                    <label class="block">Circle name<input required name="name" maxlength="80"></label>
                    <label class="block">Description (optional)<input name="description" maxlength="400"></label>
                    <div class="flex flex-wrap gap-3">
                        <button :disabled="busy" class="map-action">Save</button>
                        <button :disabled="busy" type="reset" class="map-action" @click="$el.closest('details').open=false">Cancel</button>
                    </div>
                </form>
            </details>
            <details class="rounded-lg border border-border-subtle bg-surface p-4">
                <summary class="font-semibold text-forest">Join circle</summary>
                <form class="mt-3 space-y-3" @submit.prevent="act('review',{code:code.split('#invite=').pop()})">
                    <label class="block">Invitation link or code<input x-model.trim="code" required autocomplete="off"></label>
                    <button :disabled="busy" class="map-action">Review invitation</button>
                </form>
            </details>
        </div>
        <template x-if="preview">
            <section class="space-y-3 rounded-lg bg-forest-soft p-4">
                <p x-text="preview.inviter + ' invited you to ' + preview.name + ' · Expires ' + preview.expires + ' {{ config('app.timezone') }}'"></p>
                <div class="flex flex-wrap gap-3">
                    <button :disabled="busy" class="map-action" @click="act('accept',{code:preview.code})">Accept</button>
                    <button :disabled="busy" class="map-action" @click="act('decline',{code:preview.code})">Decline</button>
                </div>
            </section>
        </template>
        @foreach($pending as $invitation)
            <section class="space-y-3 rounded-lg bg-forest-soft p-4">
                <p>{{ $invitation->inviter }} invited you to <strong>{{ $invitation->name }}</strong> · Expires {{ $invitation->expires_at }} {{ config('app.timezone') }}</p>
                <div class="flex flex-wrap gap-3">
                    <button :disabled="busy" class="map-action" @click="act('accept',{invite:{{ $invitation->id }}})">Accept</button>
                    <button :disabled="busy" class="map-action" @click="act('decline',{invite:{{ $invitation->id }}})">Decline</button>
                </div>
            </section>
        @endforeach
        <h2 class="font-serif text-2xl">My circles</h2>
        @forelse($circles as $circle)
            @php($cid = $circle->id)
            @php($owner = $circle->owner_id === $id)
            <section id="circle-{{ $cid }}" class="space-y-4 rounded-lg border border-border-subtle bg-surface p-5" x-data="{circle:{{ $cid }}}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="min-w-0">
                        <h3 class="font-serif text-xl text-forest">{{ $circle->name }}</h3>
                        <p class="text-ink-muted">{{ count($members[$cid]) }} members · Created {{ substr($circle->created_at,0,10) }}</p>
                    </div>
                    <button class="map-action" data-title="{{ $circle->name }}" data-roster="{{ json_encode($members[$cid]->map(fn ($member) => ['id' => $member->id, 'name' => $member->name])) }}" @click="$dispatch('open-map',{circle, circleName:$el.dataset.title, roster:JSON.parse($el.dataset.roster), viewer:me, companions:points(), sharing:row(circle), sessions:rows, fresh:ready})"><i class="ph ph-map-trifold" aria-hidden="true"></i> Open map</button>
                </div>
                <p class="text-xs text-ink-muted">Opening the map sends your IP address and the viewed area to OpenStreetMap. The area may reveal where members are.</p>
                <p>{{ $circle->description }}</p>
                <div class="space-y-3 rounded-lg bg-forest-soft p-3">
                    <p class="font-semibold" x-text="remaining(circle)"></p>
                    <button :disabled="stopping" class="map-action text-red-800! border-red-300!" x-show="row(circle) || !ready" @click="act('locations/stop',{circle})">Stop sharing</button>
                    <details id="share-{{ $cid }}">
                        <summary class="py-3 font-semibold text-forest" x-text="row(circle) ? 'Change precision or duration' : 'Share my location'"></summary>
                        <form class="space-y-3" @submit.prevent="start(circle,$el,{{ $members[$cid]->max('membership') }})">
                            <p>Only members listed here for {{ $circle->name }} who are not blocked can see and copy your latest position. Live location sharing works while LakbayLink is active and location access is available. Updates may pause when the app is closed, minimized, or your screen is locked. New members cannot see an existing session. Restart sharing to include them. Your last point can remain visible for up to five minutes, or until you stop or sharing expires.</p>
                            <label class="block">Duration from now
                                <select class="map-action" name="minutes">
                                    @foreach(config('circles.minutes') as $minutes)
                                        <option value="{{ $minutes }}">{{ $minutes < 60 ? "$minutes minutes" : ($minutes / 60).' h' }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="block">Location precision
                                <select class="map-action max-w-full" name="precision"><option value="approximate">Approximate · 1 km grid</option><option value="precise">Precise · GPS coordinates</option></select>
                            </label>
                            <p>Approximate rounds your location on this device. Precise shares your GPS fix and accuracy. Stop anytime. We cannot erase recipients’ screenshots or copies. Access ends at expiry. Recovery history can last up to six hours after deletion.</p>
                            <label class="flex min-h-11 items-center gap-2 font-medium">
                                <input type="checkbox" required name="adult" class="size-5! min-h-5! shrink-0">
                                I confirm I’m 18 or older.
                            </label>
                            <div class="flex flex-wrap gap-3">
                                <button class="map-action disabled:opacity-60" :disabled="busy" :aria-busy="busy">Confirm and share</button>
                                <button :disabled="busy" type="button" class="map-action" x-show="row(circle)" @click="if ($el.form.reportValidity()) act('locations/extend',{circle,minutes:Number($el.form.minutes.value),adult:$el.form.adult.checked,consent:true},'Extend from now using your current precision?')">Extend only</button>
                            </div>
                        </form>
                    </details>
                </div>
                <ul class="divide-y divide-border-subtle">
                    @foreach($members[$cid] as $member)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-3" x-data="{target:{{ $member->id }}}">
                            <div class="min-w-0"><strong>{{ $member->name }}</strong> {{ $member->id === $id ? '(You)' : '' }} {{ $circle->owner_id === $member->id ? '· Owner' : '' }}
                                <p class="text-ink-muted" x-text="status(circle,target)"></p>
                            </div>
                            @if($id !== $member->id)
                                <details>
                                    <summary class="py-3 font-semibold text-forest">Manage</summary>
                                    <div class="flex flex-wrap gap-3">
                                        @unless($blocks->has($member->id))
                                            <button :disabled="busy" class="map-action text-red-800! border-red-300!" @click="act('block',{circle,target},'Hide your locations from each other across all circles?')">Block</button>
                                        @endunless
                                        @if($owner)
                                            <button :disabled="busy" class="map-action text-red-800! border-red-300!" @click="act('remove',{circle,target},'Remove this member and their location?')">Remove</button>
                                            <button :disabled="busy" class="map-action" @click="act('transfer',{circle,target},'Transfer ownership and revoke pending invites?')">Transfer ownership</button>
                                        @endif
                                    </div>
                                </details>
                            @endif
                        </li>
                    @endforeach
                </ul>
                @if($owner)
                    <details @toggle="if (!$el.open) link=''">
                        <summary class="py-3 font-semibold text-forest">Invite members · {{ count($outgoing[$cid] ?? []) }} pending</summary>
                        <form class="space-y-3" @submit.prevent="act('invite',{circle,email:$el.email.value})">
                            <label class="block">Registered email<input type="email" required name="email"></label>
                            <button :disabled="busy" class="map-action">Create private invitation</button>
                        </form>
                        <div x-show="link && linkCircle === circle" class="mt-2 space-y-3">
                            <input aria-label="Invitation link" readonly :value="link" @focus="$el.select()">
                            <div class="flex flex-wrap gap-3">
                                <button :disabled="busy" class="map-action" @click="shareLink(true)">Copy link</button>
                                <button :disabled="busy" class="map-action" @click="shareLink()">Share</button>
                                <button :disabled="busy" class="map-action" @click="location.reload()">Done</button>
                            </div>
                        </div>
                        @foreach($outgoing[$cid] ?? [] as $invite)
                            <p class="mt-3 flex flex-wrap items-center gap-3">{{ $invite->name }} · {{ $invite->expires_at }} {{ config('app.timezone') }}
                                <button :disabled="busy" class="map-action text-red-800! border-red-300!" @click="act('revoke',{circle,invite:{{ $invite->id }}})">Revoke</button>
                            </p>
                        @endforeach
                    </details>
                    <details>
                        <summary class="py-3 font-semibold text-forest">Edit circle</summary>
                        <form class="space-y-3" @submit.prevent="act('edit',{circle,...Object.fromEntries(new FormData($el))})">
                            <label class="block">Name<input required name="name" maxlength="80" value="{{ $circle->name }}"></label>
                            <label class="block">Description<input name="description" maxlength="400" value="{{ $circle->description }}"></label>
                            <div class="flex flex-wrap gap-3">
                                <button :disabled="busy" class="map-action">Save</button>
                                <button :disabled="busy" type="reset" class="map-action" @click="$el.closest('details').open=false">Cancel</button>
                            </div>
                        </form>
                        <button :disabled="busy" class="map-action text-red-800! border-red-300! mt-3" @click="act('close',{circle},'Permanently close this circle and remove all locations?')">Close circle</button>
                    </details>
                @else
                    <button :disabled="busy" class="map-action text-red-800! border-red-300!" @click="act('leave',{circle},'Leave and remove your shared location?')">Leave circle</button>
                @endif
            </section>
        @empty
            <p>Create a circle or accept a private invitation to get started.</p>
        @endforelse
        <h2 class="font-serif text-xl">Location privacy</h2>
        <p>Blocking hides both locations across all circles. Unblocking restores visibility during active sessions. <a class="underline" href="{{ route('info.privacy') }}">Privacy policy</a></p>
        @forelse($blocks as $blocked => $name)
            <p class="flex flex-wrap items-center gap-3">{{ $name }} <button :disabled="busy" class="map-action" @click="act('unblock',{target:{{ $blocked }}})">Unblock</button></p>
        @empty
            <p>No blocked users.</p>
        @endforelse
    </div>
</div>
@endsection
