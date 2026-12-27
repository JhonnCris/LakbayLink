@php
    $person = auth()->user();
    $roles = DB::table('roles')->join('role_user','roles.id','=','role_user.role_id')->where('role_user.user_id',$person->id)->pluck('roles.label','roles.name');
    $staff = $roles->has('admin') || $roles->has('verifier');
    $links = [
        ['profile.show','user','View profile'],
        ['profile.edit','pencil-simple','Edit profile'],
        ['account','gear','Manage account'],
    ];
    if ($staff) $links[] = ['admin.overview','shield-check',$roles->has('admin') ? 'Administration' : 'Verification dashboard'];
    if ($person->hasVerifiedEmail()) {
        if ($roles->has('business_owner') && !$person->business_suspended_at) $links[] = ['business.index','storefront','Business dashboard'];
        $links[] = ['saved.index','bookmark-simple','Saved places'];
        $links[] = ['recent.index','clock-counter-clockwise','Recently viewed'];
        $links[] = ['trips.index','suitcase','My trips'];
        if (config('circles.enabled')) $links[] = ['circles.index','users-three','Travel Circles'];
    }
    $links[] = ['account.security','lock-key','Privacy and security'];
    $links[] = ['info.about','info','About LakbayLink'];
    $links[] = ['info.report','question','Help and feedback'];
@endphp
<div class="relative" data-flyout>
    <button type="button" class="ll-trigger" aria-label="Account menu" aria-expanded="false" aria-controls="profile-menu">
        <x-avatar />
        <span class="hidden max-w-24 truncate sm:block">{{ Str::before($person->name, ' ') }}</span>
        <i aria-hidden="true" class="ph ph-caret-down hidden sm:block"></i>
    </button>
    <nav id="profile-menu" class="ll-panel" aria-label="Account navigation" hidden>
        <div class="ll-title">
            <x-avatar />
            <div class="min-w-0 flex-1"><strong class="block break-words">{{ $person->name }}</strong>
            <span class="text-xs text-ink-muted">{{ $roles['admin'] ?? $roles['verifier'] ?? $roles['business_owner'] ?? 'Traveler' }}</span></div>
            <button type="button" data-dismiss aria-label="Close account menu"><i class="ph ph-x"></i></button>
        </div>
        <div class="ll-scroll">
            @foreach($links as [$route,$icon,$label])
                <a class="ll-entry" href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif>
                    <i aria-hidden="true" class="ph ph-{{ $icon }}"></i>{{ $label }}
                </a>
            @endforeach
            <form method="post" action="{{ route('logout') }}">@csrf
                <button class="ll-entry w-full border-t border-border-subtle"><i class="ph ph-sign-out" aria-hidden="true"></i>Log out</button>
            </form>
        </div>
    </nav>
</div>
