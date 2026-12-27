self.addEventListener('push', event => {
    if (event.data?.json()?.data?.event !== 'inbox') return;
    event.waitUntil(self.registration.showNotification('LakbayLink', {
        body: 'You have a new notification. Sign in to review it.',
        tag: 'lakbay-update',
        icon: '/brand-assets/icon-192.png',
    }));
});

self.addEventListener('notificationclick', event => {
    event.notification.close();
    event.waitUntil(self.clients.openWindow('/notifications'));
});
