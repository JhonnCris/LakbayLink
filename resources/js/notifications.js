const bell = document.querySelector('[data-notification-bell]');
if (bell) startNotifications(bell);

function startNotifications(bell) {
    const button = document.querySelector('[data-alert-setting]');
    const status = document.querySelector('[data-alert-status]');
    const badge = bell.querySelector('span');
    const account = bell.dataset.notificationBell;
    const key = 'lakbay.alerts.' + account;
    const supported = window.isSecureContext && 'Notification' in window &&
        'serviceWorker' in navigator && 'showNotification' in ServiceWorkerRegistration.prototype;
    let busy = false;
    let latest = null;
    let timer;

    const enabled = () => supported && Notification.permission === 'granted' && localStorage.getItem(key) !== null;

    function preferences() {
        clearInterval(timer);
        if (enabled()) timer = setInterval(refresh, 120000);
        if (!button) return;
        if (!supported || Notification.permission === 'denied') {
            status.textContent = supported ? 'Alerts are blocked. Allow notifications for your browser in device settings and for LakbayLink in site settings, then return here.' : 'Device alerts are unavailable in this browser.';
            button.hidden = true;
            return;
        }
        button.hidden = false;
        button.textContent = enabled() ? 'Disable device alerts' : 'Enable device alerts';
        status.textContent = enabled() ? 'Alerts are on for this account on this device.' : 'Alerts are off.';
    }

    async function worker() {
        const registration = await navigator.serviceWorker.register('/notification-worker.js', {scope: '/alerts/'});
        if (!registration.active) {
            await new Promise((resolve, reject) => {
                const pending = registration.installing || registration.waiting;
                if (!pending) return reject();
                pending.addEventListener('statechange', () => {
                    if (pending.state === 'activated') resolve();
                    if (pending.state === 'redundant') reject();
                });
            });
        }
        return registration;
    }

    async function refresh() {
        if (busy || document.hidden) return;
        busy = true;
        try {
            const response = await fetch(bell.href, {headers: {Accept: 'application/json'}, cache: 'no-store', redirect: 'error'});
            if (!response.ok) return;
            const data = await response.json();
            if (String(data.account) !== account) {
                clearInterval(timer);
                badge.hidden = true;
                return;
            }
            badge.textContent = data.count;
            badge.hidden = !data.count;
            bell.setAttribute('aria-label', 'Notifications, ' + data.count + ' unread');
            latest = data.latest;
            if (!enabled() || !latest || localStorage.getItem(key) === latest) return;
            const registration = await worker();
            if (!enabled() || document.hidden || localStorage.getItem(key) === latest) return;
            await registration.showNotification('LakbayLink', {
                body: 'You have a new notification. Sign in to review it.',
                tag: 'lakbay-update',
            });
            localStorage.setItem(key, latest);
        } catch {
            // The signed-in inbox remains available without device storage or connectivity.
        } finally {
            busy = false;
        }
    }

    button?.addEventListener('click', async () => {
        button.disabled = true;
        try {
            if (enabled()) {
                localStorage.removeItem(key);
                preferences();
            } else if (await Notification.requestPermission() === 'granted') {
                await worker();
                localStorage.setItem(key, latest || '');
            }
            preferences();
        } catch {
            status.textContent = 'Device alerts could not be enabled. Your inbox is still available.';
        } finally {
            button.disabled = false;
        }
    });
    window.addEventListener('storage', event => {
        if (event.key === key) preferences();
    });
    function syncPermission() {
        try {
            if (supported && Notification.permission !== 'granted') localStorage.removeItem(key);
            preferences();
        } catch {
            if (status) status.textContent = 'Device alerts require browser storage.';
        }
    }
    if (button && supported) {
        window.addEventListener('focus', syncPermission);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) syncPermission();
        });
        navigator.permissions?.query({name: 'notifications'}).then(permission => {
            permission.addEventListener('change', syncPermission);
        }).catch(() => {});
    }
    syncPermission();
    refresh();
}
