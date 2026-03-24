// Service Worker for Hospital PWA
// IMPORTANT: Change version number to force update on all clients
// When deploying updates, increment this version number!
const APP_VERSION = '1.2.0';
const CACHE_NAME = `hospital-app-v${APP_VERSION}`;

// Get the base path dynamically from service worker location
const SW_PATH = self.location.pathname;
const BASE_PATH = SW_PATH.substring(0, SW_PATH.lastIndexOf('/'));
const OFFLINE_URL = BASE_PATH + '/offline.php';

// Files to cache for offline use - ONLY static assets (no PHP that may redirect)
const STATIC_CACHE = [
    BASE_PATH + '/offline.php',
    BASE_PATH + '/css/app.css',
    BASE_PATH + '/css/auth.css',
    BASE_PATH + '/css/base.css',
    BASE_PATH + '/css/components.css',
    BASE_PATH + '/css/pages/sos.css'
];

// Install event - cache static assets and force activation
self.addEventListener('install', event => {
    console.log('[SW] Installing version:', APP_VERSION);
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then(cache => {
                console.log('[SW] Caching static assets');
                return cache.addAll(STATIC_CACHE);
            })
            .then(() => {
                console.log('[SW] Skip waiting - activating immediately');
                return self.skipWaiting();
            })
    );
});

// Activate event - clean old caches and take control
self.addEventListener('activate', event => {
    console.log('[SW] Activating version:', APP_VERSION);
    event.waitUntil(
        caches.keys().then(cacheNames => {
            // Find ALL old caches (not the current one)
            const oldCaches = cacheNames.filter(name => 
                (name.startsWith('hospital-app-') || name.startsWith('patient-app-')) && name !== CACHE_NAME
            );
            
            console.log('[SW] Old caches to delete:', oldCaches);
            const hasUpdate = oldCaches.length > 0;
            
            return Promise.all(
                oldCaches.map(name => {
                    console.log('[SW] Deleting old cache:', name);
                    return caches.delete(name);
                })
            ).then(() => hasUpdate);
        }).then(hasUpdate => {
            // Take control of ALL clients immediately (including uncontrolled ones)
            console.log('[SW] Claiming all clients');
            return self.clients.claim().then(() => hasUpdate);
        }).then(hasUpdate => {
            // Notify ALL clients about the update
            return self.clients.matchAll({ includeUncontrolled: true }).then(clients => {
                console.log('[SW] Notifying', clients.length, 'clients about update');
                clients.forEach(client => {
                    client.postMessage({
                        type: 'APP_UPDATED',
                        version: APP_VERSION,
                        forceReload: hasUpdate
                    });
                });
            });
        })
    );
});

// Fetch event - serve from cache, fallback to network
self.addEventListener('fetch', event => {
    // Skip non-GET requests
    if (event.request.method !== 'GET') return;
    
    // Skip API calls (always fetch fresh)
    if (event.request.url.includes('/api/') || event.request.url.includes('/ajax/')) {
        return;
    }
    
    // Skip chrome-extension and other non-http(s) requests
    if (!event.request.url.startsWith('http')) {
        return;
    }
    
    // For navigation requests (HTML pages), use network-first strategy
    if (event.request.mode === 'navigate') {
        event.respondWith(
            fetch(event.request)
                .then(response => {
                    // Cache successful non-redirected HTML responses
                    if (response.ok && !response.redirected) {
                        const responseClone = response.clone();
                        caches.open(CACHE_NAME).then(cache => {
                            cache.put(event.request, responseClone);
                        });
                    }
                    return response;
                })
                .catch(() => {
                    // Try cache, then offline page
                    return caches.match(event.request)
                        .then(cached => cached || caches.match(OFFLINE_URL));
                })
        );
        return;
    }
    
    // For static assets (CSS, JS, images), use cache-first strategy
    event.respondWith(
        caches.match(event.request)
            .then(cachedResponse => {
                if (cachedResponse) {
                    return cachedResponse;
                }
                
                return fetch(event.request)
                    .then(response => {
                        // Don't cache errors or opaque responses
                        if (!response || response.status !== 200) {
                            return response;
                        }
                        
                        // Cache successful responses for static assets
                        const responseClone = response.clone();
                        caches.open(CACHE_NAME).then(cache => {
                            cache.put(event.request, responseClone);
                        });
                        return response;
                    })
                    .catch(() => {
                        return new Response('Offline', { status: 503 });
                    });
            })
    );
});

// Push notification event
self.addEventListener('push', event => {
    const options = {
        body: event.data ? event.data.text() : 'New notification',
        icon: BASE_PATH + '/icons/icon-192x192.png',
        badge: BASE_PATH + '/icons/badge-72x72.png',
        vibrate: [100, 50, 100],
        data: {
            dateOfArrival: Date.now(),
            primaryKey: 1
        },
        actions: [
            { action: 'view', title: 'View', icon: BASE_PATH + '/icons/check.png' },
            { action: 'dismiss', title: 'Dismiss', icon: BASE_PATH + '/icons/close.png' }
        ]
    };
    
    // Parse JSON data if available
    if (event.data) {
        try {
            const data = event.data.json();
            options.body = data.body || options.body;
            options.title = data.title || 'Notification';
            options.data = { ...options.data, ...data };
            if (data.url) options.data.url = data.url;
        } catch (e) {
            options.title = 'Notification';
        }
    }
    
    event.waitUntil(
        self.registration.showNotification(options.title || 'Notification', options)
    );
});

// Notification click event
self.addEventListener('notificationclick', event => {
    event.notification.close();
    
    if (event.action === 'dismiss') return;
    
    const urlToOpen = event.notification.data?.url || BASE_PATH + '/';
    
    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true })
            .then(windowClients => {
                // Check if app is already open
                for (const client of windowClients) {
                    if (client.url.includes('/patient-app/') && 'focus' in client) {
                        client.navigate(urlToOpen);
                        return client.focus();
                    }
                }
                // Open new window
                if (clients.openWindow) {
                    return clients.openWindow(urlToOpen);
                }
            })
    );
});

// Background sync for offline actions
self.addEventListener('sync', event => {
    if (event.tag === 'sync-appointments') {
        event.waitUntil(syncAppointments());
    }
});

async function syncAppointments() {
    // Sync any offline appointment bookings when back online
    const cache = await caches.open('offline-actions');
    const requests = await cache.keys();
    
    for (const request of requests) {
        try {
            const response = await fetch(request);
            if (response.ok) {
                await cache.delete(request);
            }
        } catch (error) {
            console.log('Sync failed, will retry later');
        }
    }
}
