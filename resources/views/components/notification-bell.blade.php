<div class="relative" data-flyout>
    <a href="{{ route('notifications.index') }}" data-notification-bell="{{ auth()->id() }}" @if(session()->has('push_device')) data-push-active @endif aria-label="Notifications" aria-controls="notice-panel" aria-expanded="false" class="ll-trigger relative">
        <i class="ph ph-bell text-[22px]" aria-hidden="true"></i>
        <span hidden class="absolute -right-1 top-0 rounded-full bg-forest px-1.5 text-xs text-white"></span>
    </a>
    <section id="notice-panel" class="ll-panel" aria-label="Notifications" hidden>
        <div class="ll-title">
            <h2 class="flex-1 text-lg font-bold">Notifications</h2>
            <button type="button" data-dismiss aria-label="Close notifications"><i class="ph ph-x"></i></button>
        </div>
        <div data-content class="ll-scroll"></div>
        <a class="ll-entry justify-center border-t border-border-subtle font-semibold text-forest" href="{{ route('notifications.index') }}">See all notifications</a>
    </section>
</div>
