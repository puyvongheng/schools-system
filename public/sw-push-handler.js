// --- Service Worker Push Notification Handler ---

self.addEventListener('push', function (event) {
    if (!event.data) return;

    let payload = {};
    try {
        payload = event.data.json();
    } catch (e) {
        payload = { title: 'Notification', body: event.data.text() };
    }

    const title = payload.title || 'NMU Notification';
    const options = {
        body: payload.body || payload.message || '',
        icon: payload.icon || '/img/logo/logo.png',
        badge: '/img/logo/logo.png',
        vibrate: [200, 100, 200],
        data: {
            url: payload.data?.url || payload.url || '/'
        },
        actions: payload.actions || [
            { action: 'open_url', title: 'Open App' }
        ]
    };

    event.waitUntil(
        self.registration.showNotification(title, options)
    );
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();

    const urlToOpen = event.notification.data.url || '/';

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (clientList) {
            for (let i = 0; i < clientList.length; i++) {
                let client = clientList[i];
                if (client.url === urlToOpen && 'focus' in client) {
                    return client.focus();
                }
            }
            if (clients.openWindow) {
                return clients.openWindow(urlToOpen);
            }
        })
    );
});
