// ==========================================
// Кэш-версия. Меняй при каждом обновлении!
// ==========================================

const CACHE_VERSION = '___MY_PROJECT_VERSION___';

// Для адреса mypwa.ru/t/{slug} Service Worker получает отдельное пространство
// кэша каждого тенанта. На поддоменах кэш также остаётся изолирован по origin.
const SW_PATH_PARTS = self.location.pathname.split('/').filter(Boolean);
const PATH_TENANT_SLUG = SW_PATH_PARTS[0] === 't' ? (SW_PATH_PARTS[1] || '') : '';
const TENANT_BASE_PATH = PATH_TENANT_SLUG ? `/t/${PATH_TENANT_SLUG}` : '';
const CACHE_NAMESPACE = PATH_TENANT_SLUG ? `tenant-${PATH_TENANT_SLUG}-` : 'default-';

const STATIC_CACHE = `${CACHE_NAMESPACE}static-${CACHE_VERSION}`;
const DYNAMIC_CACHE = `${CACHE_NAMESPACE}dynamic-${CACHE_VERSION}`;
const IMAGE_CACHE = `${CACHE_NAMESPACE}images-${CACHE_VERSION}`;

// Добавляет префикс тенанта только для path-based адреса.
function tenantPath(path) {
    if (!TENANT_BASE_PATH) return path;
    if (/^(https?:)?\/\//i.test(path)) return path;
    if (path === TENANT_BASE_PATH || path.startsWith(`${TENANT_BASE_PATH}/`)) return path;
    return `${TENANT_BASE_PATH}${path.startsWith('/') ? path : `/${path}`}`;
}

// ==========================================
// Что кэшируем сразу при установке (App Shell)
// ==========================================
const PRECACHE_URLS = [
    '/pwa-lazy.jpg',
    tenantPath('/pwa/'),               // точка входа Vue конкретного тенанта
    '/offline.html',                   // общий fallback при оффлайне
];

// ==========================================
// INSTALL — пре-кэшируем App Shell
// ==========================================
self.addEventListener('install', event => {
    event.waitUntil(
        Promise.all([
            // Кэшируем статические ресурсы
            caches.open(STATIC_CACHE).then(cache => {
                return cache.addAll(PRECACHE_URLS);
            }),
            // 🆕 Динамически загружаем манифест и кэшируем картинки
            preloadManifestImages()
        ])
    );
    self.skipWaiting();
});
// ==========================================
// 🆕 Функция для загрузки манифеста и кэширования картинок
// ==========================================
async function preloadManifestImages() {
    try {
        // Манифест должен загружаться из пространства текущего тенанта.
        const manifestUrl = tenantPath('/manifest.json');
        const response = await fetch(manifestUrl, {
            cache: 'no-cache'
        });

        if (!response.ok) throw new Error('Manifest not found');

        const manifest = await response.json();

        // Собираем все URL картинок из манифеста
        const imageUrls = [];

        // Иконки
        if (manifest.icons) {
            manifest.icons.forEach(icon => {
                if (icon.src) imageUrls.push(icon.src);
            });
        }

        // Скриншоты
        if (manifest.screenshots) {
            manifest.screenshots.forEach(screenshot => {
                if (screenshot.src) imageUrls.push(screenshot.src);
            });
        }

        // Иконки шорткатов
        if (manifest.shortcuts) {
            manifest.shortcuts.forEach(shortcut => {
                if (shortcut.icons) {
                    shortcut.icons.forEach(icon => {
                        if (icon.src) imageUrls.push(icon.src);
                    });
                }
            });
        }

        // Кэшируем все картинки
        if (imageUrls.length > 0) {
            const imageCache = await caches.open(IMAGE_CACHE);

            // Загружаем параллельно с ограничением параллелизма
            await Promise.all(
                imageUrls.map(async url => {
                    try {
                        const imgResponse = await fetch(url, {
                            mode: 'cors',
                            credentials: 'omit'
                        });

                        if (imgResponse.ok) {
                            await imageCache.put(url, imgResponse);
                            console.log('[SW] Cached image:', url);
                        }
                    } catch (err) {
                        console.warn('[SW] Failed to cache image:', url, err);
                    }
                })
            );

            console.log(`[SW] Cached ${imageUrls.length} images from manifest`);
        }

    } catch (error) {
        console.error('[SW] Error preloading manifest images:', error);
    }
}

// ==========================================
// ACTIVATE — чистим старые кэши и УВЕДОМЛЯЕМ КЛИЕНТ
// ==========================================
self.addEventListener('activate', (event) => {
    console.log('[SW] Activate new version:', CACHE_VERSION);
    const currentCaches = [STATIC_CACHE, DYNAMIC_CACHE, IMAGE_CACHE];

    event.waitUntil(
        caches.keys()
            .then((cacheNames) => {
                return Promise.all(
                    cacheNames
                        .filter((name) => name.startsWith(CACHE_NAMESPACE) && !currentCaches.includes(name))
                        .map((name) => caches.delete(name))
                );
            })
            .then(() => self.clients.claim()) // Захватываем контроль над всеми вкладками
            .then(() => {
                // 🆕 ВАЖНО: Сообщаем Vue-приложению, что мы ПОЛНОСТЬЮ активировались и готовы
                return self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(clients => {
                    clients.forEach(client => {
                        client.postMessage({
                            type: 'SW_ACTIVATED',
                            version: CACHE_VERSION
                        });
                    });
                });
            })
    );
});

// ==========================================
// FETCH — основная логика кэширования
// ==========================================
self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    // Игнорируем не-GET запросы
    if (request.method !== 'GET') return;

    // Игнорируем chrome-extension, devtools и т.п.
    if (!url.protocol.startsWith('http')) return;

    // --------------------------------------
    // 1. Статика с хэшами в именах (JS/CSS из Vite build)
    //    Пример: /assets/app-a1b2c3d4.js
    //    Кэшируем навсегда — имя файла меняется при каждом билде
    // --------------------------------------
    if (url.pathname.startsWith('/assets/') ||
        url.pathname.match(/\.(js|css|woff2?|ttf|eot)(\?.*)?$/)) {
        event.respondWith(cacheFirst(request, STATIC_CACHE));
        return;
    }

    // --------------------------------------
    // 2. Картинки — cache-first с лимитом
    // --------------------------------------
    if (request.destination === 'image' ||
        url.pathname.match(/\.(png|jpg|jpeg|gif|svg|webp|ico)(\?.*)?$/)) {
        event.respondWith(cacheFirstWithLimit(request, IMAGE_CACHE, 100));
        return;
    }

    // --------------------------------------
    // 3. API запросы — network-first с fallback на кэш
    //    (чтобы приложение работало оффлайн)
    // --------------------------------------
    const tenantApiPrefix = tenantPath('/api/');
    const tenantPwaApiPrefix = tenantPath('/pwa/api/');
    if (url.pathname.startsWith(tenantApiPrefix) ||
        url.pathname.startsWith(tenantPwaApiPrefix) ||
        (!TENANT_BASE_PATH && (url.pathname.startsWith('/api/') || url.pathname.startsWith('/pwa/api/')))) {
        event.respondWith(networkFirst(request, DYNAMIC_CACHE));
        return;
    }

    // --------------------------------------
    // 4. HTML страницы (включая /pwa/) — stale-while-revalidate
    //    Показываем кэш сразу, а в фоне обновляем
    // --------------------------------------
    if (request.destination === 'document' ||
        url.pathname.startsWith(tenantPath('/pwa')) ||
        (!TENANT_BASE_PATH && url.pathname.startsWith('/pwa'))) {
        event.respondWith(staleWhileRevalidate(request, STATIC_CACHE));
        return;
    }

    // --------------------------------------
    // 5. Всё остальное — network-first
    // --------------------------------------
    event.respondWith(networkFirst(request, DYNAMIC_CACHE));
});

// ==========================================
// Стратегии кэширования
// ==========================================

// Cache-first: сначала кэш, если нет — сеть
async function cacheFirst(request, cacheName) {
    const cached = await caches.match(request);
    if (cached) return cached;

    try {
        const response = await fetch(request);
        if (response.ok) {
            const cache = await caches.open(cacheName);
            cache.put(request, response.clone());
        }
        return response;
    } catch (error) {
        return offlineFallback(request);
    }
}

// Cache-first с лимитом (для картинок, чтобы не раздуть кэш)
async function cacheFirstWithLimit(request, cacheName, maxItems) {
    const cached = await caches.match(request);
    if (cached) return cached;

    try {
        const response = await fetch(request);
        if (response.ok) {
            const cache = await caches.open(cacheName);
            await cache.put(request, response.clone());
            await trimCache(cacheName, maxItems);
        }
        return response;
    } catch (error) {
        return offlineFallback(request);
    }
}

// Network-first: сначала сеть, если нет — кэш
async function networkFirst(request, cacheName) {
    try {
        const networkResponse = await fetch(request);
        if (networkResponse.ok) {
            const cache = await caches.open(cacheName);
            cache.put(request, networkResponse.clone());
        }
        return networkResponse;
    } catch (error) {
        const cached = await caches.match(request);
        return cached || offlineFallback(request);
    }
}

// Stale-while-revalidate: сразу отдаём кэш, в фоне обновляем
async function staleWhileRevalidate(request, cacheName) {
    const cache = await caches.open(cacheName);
    const cached = await cache.match(request);

    const fetchPromise = fetch(request)
        .then((networkResponse) => {
            if (networkResponse.ok) {
                cache.put(request, networkResponse.clone());
            }
            return networkResponse;
        })
        .catch(() => cached);

    return cached || (await fetchPromise) || offlineFallback(request);
}

// Оффлайн-fallback
async function offlineFallback(request) {
    if (request.destination === 'document') {
        const offlinePage = await caches.match('/offline.html');
        if (offlinePage) return offlinePage;
    }
    // Для API возвращаем пустой JSON
    const requestPath = new URL(request.url).pathname;
    if (requestPath.includes('/api/')) {
        return new Response(JSON.stringify({ offline: true }), {
            headers: { 'Content-Type': 'application/json' }
        });
    }
    return new Response('Offline', { status: 503, statusText: 'Offline' });
}

// Очистка старых записей из кэша (LRU — удаляем самое старое)
async function trimCache(cacheName, maxItems) {
    const cache = await caches.open(cacheName);
    const keys = await cache.keys();
    if (keys.length > maxItems) {
        await cache.delete(keys[0]);
        await trimCache(cacheName, maxItems);
    }
}

// ==========================================
// PUSH-УВЕДОМЛЕНИЯ
// ==========================================
self.addEventListener('push', (event) => {
    console.log("[SW] push")
    let data = { title: 'Уведомление', body: 'Новое сообщение', icon: '/icons/icon-192x192.png' };

    if (event.data) {
        try {
            data = { ...data, ...event.data.json() };
        } catch (e) {
            data.body = event.data.text();
        }
    }

    const options = {
        body: data.body,
        icon: data.icon,
        badge: data.badge || data.icon,
        vibrate: [100, 50, 100],
        data: { url: tenantPath(data.url || '/pwa/#/menu') },
        actions: data.actions || []
    };

    event.waitUntil(
        self.registration.showNotification(data.title, options)
    );

    console.log('[SW] Отправляем в BroadcastChannel...');
    const channel = new BroadcastChannel('push-notifications');
    channel.postMessage({
        type: 'PUSH_RECEIVED',
        title: data.title ||'Заголовок',
        body: data.body || '',
        url: tenantPath(data.url || '/'),
        notificationType: data.notificationType || 'success'
    });
    console.log('[SW] Сообщение отправлено');
    channel.close();
});

// Клик по уведомлению — открываем нужную страницу
self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    // Берем URL из данных уведомления или дефолтный
    const urlToOpen = tenantPath(event.notification.data?.url || '/pwa/#/');

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true })
            .then((windowClients) => {
                // Ищем уже открытую вкладку нашего приложения
                for (const client of windowClients) {
                    // ✅ БОЛЕЕ НАДЕЖНАЯ ПРОВЕРКА: совпадает ли домен
                    if (client.url.startsWith(self.location.origin) && 'focus' in client) {

                        // Отправляем сообщение во Vue, чтобы тот сменил роут
                        client.postMessage({
                            type: 'NAVIGATE',
                            url: urlToOpen
                        });

                        // Возвращаем фокус на вкладку
                        return client.focus();
                    }
                }
                // Если вкладка не открыта, открываем новую
                return clients.openWindow(urlToOpen);
            })
    );
});

// ==========================================
// Сообщения от клиента
// ==========================================
self.addEventListener('message', (event) => {
    if (event.data === 'SKIP_WAITING') {
        console.log('[SW] Received SKIP_WAITING. Forcing activation.');
        self.skipWaiting(); // Это запустит событие 'activate' выше
    }
    if (event.data === 'CLEAR_CACHE') {
        caches.keys().then((names) => {
            names.forEach((name) => caches.delete(name));
        });
    }
});
