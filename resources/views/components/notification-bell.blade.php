<a href="{{ route('notifications.index') }}" data-notification-bell="{{ auth()->id() }}" @if(session()->has('push_device')) data-push-active @endif aria-label="Notifications"
   class="relative inline-flex min-h-10 min-w-9 items-center justify-center rounded-md text-ink hover:bg-forest-soft">
    <i class="ph ph-bell text-lg" aria-hidden="true"></i>
    <span hidden class="absolute right-0 top-0 rounded-full bg-forest px-1 text-xs text-white"></span>
</a>
