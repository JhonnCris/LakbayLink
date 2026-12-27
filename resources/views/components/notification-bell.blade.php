<div class="relative" data-flyout>
    <button type="button" data-inbox-url="{{ route('notifications.index') }}" data-notification-bell="{{ auth()->id() }}" @if(session()->has('push_device')) data-push-active @endif aria-label="Notifications" aria-controls="notice-panel" aria-expanded="false" class="ll-trigger relative">
        <i class="ph ph-bell text-[22px]" aria-hidden="true"></i>
        <span hidden class="absolute -right-1 top-0 rounded-full bg-forest px-1.5 text-xs text-white"></span>
    </button>
    <section id="notice-panel" class="ll-panel" aria-label="Notifications" hidden>
        <div class="ll-title">
            <h2 class="flex-1 text-lg font-bold">Notifications</h2>
            <button type="button" data-dismiss aria-label="Close notifications"><i class="ph ph-x"></i></button>
        </div>
        <div class="ll-scroll">
            <details class="border-b border-border-subtle">
                <summary class="ll-entry cursor-pointer text-forest">
                    <i class="ph ph-gear" aria-hidden="true"></i>
                    Device alerts
                    <i class="ph ph-caret-down ml-auto" aria-hidden="true"></i>
                </summary>
                <div class="space-y-2 px-4 pb-3 text-sm text-ink-muted">
                    <p data-alert-status role="status"></p>
                    <p>Optional alerts use a Firebase device token. You can still check this inbox with alerts off.</p>
                    <button type="button" data-alert-setting hidden class="min-h-11 font-semibold text-forest underline">Enable device alerts</button>
                </div>
            </details>
            <div data-content></div>
        </div>
    </section>
</div>
