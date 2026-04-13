// sw.js

// ==========================================
// ១. ការកំណត់ (CONFIGURATION)
// ==========================================
const APP_NAME = 'koykoy-shop';
const VERSION = 'v1.0.8'; // ⚠️ ប្ដូរលេខនេះរាល់ពេល Update កូដថ្មី ដើម្បីឱ្យ Client ដឹង
const CACHE_KEYS = {
    static: `${APP_NAME}-static-${VERSION}`,   // សម្រាប់រូបភាព, CSS, JS (លុបចោលពេលប្ដូរ Version)
    dynamic: `${APP_NAME}-dynamic-${VERSION}`  // សម្រាប់ Page ដែល user ចូលមើល (ទុកជាបណ្ដោះអាសន្ន)
};

// ឯកសារគោលដែលត្រូវតែមាន ទោះអត់អ៊ីនធឺណិត (App Shell)
const APP_SHELL = [
    '/?source=pwa',      // ចូលតាម PWA
    '/offline.html',     // ទំព័របង្ហាញពេលដាច់សេវា
    '/img/logo/logo.png', // ឧទាហរណ៍៖ ដាក់ Logo ឬរូបសំខាន់ៗ
    // '/build/assets/app.css', // ⚠️ បើប្រើ Vite ត្រូវប្រាកដថាឈ្មោះត្រូវ ឬប្រើ Manifest
    // '/build/assets/app.js',
];

// ==========================================
// ២. ដំណាក់កាលដំឡើង (INSTALL PHASE)
// ==========================================
self.addEventListener('install', (event) => {
    console.log('[SW] កំពុងដំឡើង Service Worker...', VERSION);
    
    // បង្ខំឱ្យ SW ថ្មីរង់ចាំសិន រហូតទាល់តែ user ចុច Update (ឬប្រើ skipWaiting ខាងក្រោម)
    // self.skipWaiting(); 

    event.waitUntil(
        caches.open(CACHE_KEYS.static).then((cache) => {
            console.log('[SW] កំពុង Pre-cache ឯកសារគោល...');
            return cache.addAll(APP_SHELL);
        })
    );
});

// ==========================================
// ៣. ដំណាក់កាលដំណើរការ (ACTIVATE PHASE)
// ==========================================
self.addEventListener('activate', (event) => {
    console.log('[SW] Service Worker ដំណើរការហើយ!', VERSION);

    event.waitUntil(
        caches.keys().then((keyList) => {
            return Promise.all(
                keyList.map((key) => {
                    // លុប Cache ចាស់ៗចោល បើឈ្មោះមិនដូច Version បច្ចុប្បន្ន
                    if (key !== CACHE_KEYS.static && key !== CACHE_KEYS.dynamic) {
                        console.log('[SW] លុប Cache ចាស់ចោល:', key);
                        return caches.delete(key);
                    }
                })
            );
        })
    );
    // គ្រប់គ្រង Page ភ្លាមៗមិនបាច់ចាំ Reload
    return self.clients.claim();
});

// ==========================================
// ៤. ទទួលសារពី CLIENT (SKIP WAITING)
// ==========================================
// ចំណុចសំខាន់៖ ទទួលបញ្ជាពី pwa.js ដើម្បី Update ភ្លាមៗ
self.addEventListener('message', (event) => {
    if (event.data && event.data.type === 'SKIP_WAITING') {
        self.skipWaiting();
    }
});

// ==========================================
// ៥. យុទ្ធសាស្ត្រទាញទិន្នន័យ (FETCH STRATEGIES)
// ==========================================
self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    // ករណីលើកលែង៖ មិន Cache ពួក API, Admin, ឬវិធីសាស្ត្រ POST/PUT/DELETE
    if (request.method !== 'GET' || url.pathname.startsWith('/api') || url.pathname.startsWith('/admin')) {
        return;
    }

    // --- STRATEGY A: Cache First (លឿនបំផុត) ---
    // ប្រើសម្រាប់៖ រូបភាព, Fonts, CSS, JS ដែលមាន Hash ឈ្មោះ (ឧ. app-x123.js)
    const isStaticAsset = url.pathname.match(/\.(js|css|png|jpg|jpeg|svg|webp|woff2|ico|ttf)$/) || url.pathname.includes('/build/');

    if (isStaticAsset) {
        event.respondWith(
            caches.match(request).then((cachedResponse) => {
                if (cachedResponse) {
                    return cachedResponse; // ជួបភ្លាម យកភ្លាម (មិនបាច់សួរ Server)
                }
                // បើអត់មាន ទើបទៅទាញពី Server រួចរក្សាទុក
                return fetch(request).then((networkResponse) => {
                    return caches.open(CACHE_KEYS.static).then((cache) => {
                        // ទុកតែ response ដែលជោគជ័យ (Status 200)
                        if (networkResponse.status === 200) {
                            cache.put(request, networkResponse.clone());
                        }
                        return networkResponse;
                    });
                });
            })
        );
        return;
    }


    event.respondWith(
        fetch(request)
            .then((networkResponse) => {
                // បើទាញបានជោគជ័យ -> ទុកចូល Dynamic Cache សម្រាប់ពេលក្រោយ
                if (networkResponse && networkResponse.status === 200 && networkResponse.type === 'basic') {
                    const responseToCache = networkResponse.clone();
                    caches.open(CACHE_KEYS.dynamic).then((cache) => {
                        cache.put(request, responseToCache);
                    });
                }
                return networkResponse;
            })
            .catch(() => {
                // ⚠️ ពេលដាច់សេវា (OFFLINE MODE)
                return caches.match(request).then((cachedResponse) => {
                    // ១. បើធ្លាប់ចូលមើល Page ហ្នឹងពីមុន -> យកមកបង្ហាញ
                    if (cachedResponse) {
                        return cachedResponse;
                    }

                    // ២. បើមិនធ្លាប់មើល -> បង្ហាញទំព័រ Offline (offline.html)
                    // ចំណាំ៖ សម្រាប់ Inertia (X-Inertia) យើងអាចនឹងត្រូវការ JSON តែសម្រាប់ពេលនេះ Return HTML សិន
                    if (request.mode === 'navigate' || request.headers.get('Accept').includes('text/html')) {
                        return caches.match('/offline.html');
                    }
                });
            })
    );
});