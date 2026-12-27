/**
 * Service Worker for TSFlix PWA
 * Version: 2.0.0 (Final Release)
 */

const CACHE_NAME = 'tsflix-cache-v2';
const STATIC_FILES = [
  './index.php',
  './assets/css/style.css',
  './assets/images/logo.png',
  'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css',
  'https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;900&family=Arima+Madurai:wght@100;200;300;400;500;700;800;900&family=Noto+Sans+Tamil:wght@100;200;300;400;500;600;700;800;900&display=swap'
];

self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME).then(cache => {
      return cache.addAll(STATIC_FILES);
    })
  );
  self.skipWaiting();
});

self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(keys => {
      return Promise.all(
        keys.map(key => {
          if (key !== CACHE_NAME) return caches.delete(key);
        })
      );
    })
  );
});

self.addEventListener('fetch', event => {
  event.respondWith(
    caches.match(event.request).then(response => {
      return response || fetch(event.request).catch(() => {
        // Fallback for offline (optional)
      });
    })
  );
});
