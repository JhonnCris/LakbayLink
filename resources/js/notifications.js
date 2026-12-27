const bell = document.querySelector('[data-notification-bell]');
if (bell) startNotifications(bell);

function startNotifications(bell) {
    const button = document.querySelector('[data-alert-setting]');
    const status = document.querySelector('[data-alert-status]');
    const badge = bell.querySelector('span');
    const account = bell.dataset.notificationBell;
    const key = 'lakbay.alerts.' + account;
    const pushKey = 'lakbay.push.' + account;
    if (!bell.hasAttribute('data-push-active')) {
        try {
            if (localStorage.getItem(pushKey)) {
                localStorage.removeItem(key);
                localStorage.removeItem(pushKey);
            }
        } catch { /* Storage may be disabled. */ }
    }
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
        status.textContent = !enabled() ? 'Alerts are off.' : localStorage.getItem(pushKey)
            ? 'Device alerts are on, including background alerts.'
            : 'Alerts work while LakbayLink is open. Turn alerts off and on to retry background delivery.';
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

    window.addEventListener('inbox-changed', refresh);
    async function refresh() {
        if (busy || document.hidden) return;
        busy = true;
        try {
            const response = await fetch(bell.dataset.inboxUrl, {headers: {Accept: 'application/json'}, cache: 'no-store', redirect: 'error'});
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
            if (!enabled() || localStorage.getItem(pushKey) || !latest || localStorage.getItem(key) === latest) return;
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

    async function updateDevice(token = null) {
        const response = await fetch('/notifications/device', {
            method: token ? 'POST' : 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Content-Type': 'application/json',
                Accept: 'application/json',
            },
            redirect: 'error',
            body: JSON.stringify({device: token}),
        });
        if (response.status !== 204) throw new Error('Device update failed');
    }

    async function subscribe() {
        try {
            const registration = await worker();
            const {registerPush} = await import('./push.js');
            const token = await registerPush(registration);
            if (!enabled()) return;
            await updateDevice(token);
            localStorage.setItem(pushKey, String(Date.now()));
        } catch {
            localStorage.removeItem(pushKey);
        }
        preferences();
    }

    button?.addEventListener('click', async () => {
        button.disabled = true;
        try {
            if (enabled()) {
                await updateDevice();
                localStorage.removeItem(pushKey);
                localStorage.removeItem(key);
                const registration = await navigator.serviceWorker.getRegistration('/alerts/');
                await registration?.pushManager?.getSubscription().then(subscription => subscription?.unsubscribe()).catch(() => {});
                preferences();
            } else if (await Notification.requestPermission() === 'granted') {
                await worker();
                localStorage.setItem(key, latest || '');
                await subscribe();
            }
            preferences();
        } catch {
            status.textContent = 'Device alerts could not be updated. Check your connection and retry.';
        } finally {
            button.disabled = false;
        }
    });
    window.addEventListener('storage', event => {
        if (event.key === key) preferences();
    });
    function syncPermission() {
        try {
            if (supported && Notification.permission !== 'granted') {
                if (localStorage.getItem(pushKey)) updateDevice().catch(() => {});
                localStorage.removeItem(pushKey);
                localStorage.removeItem(key);
            }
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
    try {
        if (enabled() && localStorage.getItem(pushKey) && Date.now() - Number(localStorage.getItem(pushKey)) > 86400000) {
            subscribe();
        }
    } catch { /* The inbox also works without browser storage. */ }
    refresh();
}
