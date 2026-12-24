/**
 * ALGRENTA Academy — Lightweight Hostinger-safe Service Worker
 * Network-first for HTML/PHP & API bypassed so sessions/CSRF/admin are always fresh.
 */
const CACHE_NAME = 'algrenta-pwa-v1';
const STATIC_ASSETS = [
  './manifest.webmanifest',
  './assets/icons/icon-192.png',
  './assets/icons/icon-512.png',
  './assets/icons/apple-touch-icon.png',
  './assets/css/motion.css'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then((cache) => cache.addAll(STATIC_ASSETS).catch(() => {}))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;

  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  // Never cache dynamic backend paths, sessions, admin, or portal
  if (/\/(api|admin|portal)\//i.test(url.pathname) || /\/(login|register|logout|cart|install)\.php/i.test(url.pathname)) {
    return;
  }

  // Cache-first only for static icons/css/images
  if (/\.(png|jpg|jpeg|webp|svg|css|webmanifest)$/i.test(url.pathname)) {
    event.respondWith(
      caches.match(req).then((cached) => {
        if (cached) return cached;
        return fetch(req).then((res) => {
          if (res && res.status === 200) {
            const clone = res.clone();
            caches.open(CACHE_NAME).then((c) => c.put(req, clone)).catch(() => {});
          }
          return res;
        }).catch(() => cached);
      })
    );
    return;
  }

  // Network-first for HTML/PHP navigation
  event.respondWith(
    fetch(req).catch(() => caches.match(req))
  );
});
