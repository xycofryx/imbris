importScripts('https://storage.googleapis.com/workbox-cdn/releases/7.4.0/workbox-sw.js');
importScripts('https://www.gstatic.com/firebasejs/12.15.0/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/12.15.0/firebase-messaging-compat.js');


workbox.core.skipWaiting();
workbox.core.clientsClaim();

const CACHE = 'jupwa-pages';
const offlineFallbackPage = "/offline.php";
const {registerRoute, setCatchHandler} = workbox.routing;
const {NetworkFirst, StaleWhileRevalidate, CacheFirst} = workbox.strategies;
const {CacheableResponsePlugin} = workbox.cacheableResponse;
const {ExpirationPlugin} = workbox.expiration;
const {precacheAndRoute, matchPrecache} = workbox.precaching;

self.addEventListener("message", (event) => {
	if (event.data && event.data.type === "SKIP_WAITING") {
		self.skipWaiting();
	}
});

// Offline
self.addEventListener('activate', () => self.clients.claim());

self.addEventListener('install', async (event) => {
	event.waitUntil(
		caches.open(CACHE)
		.then((cache) => cache.add(offlineFallbackPage))
	);
});

if (workbox.navigationPreload.isSupported()) {
	workbox.navigationPreload.enable();
}

self.addEventListener('fetch', (event) => {
	if (event.request.mode === 'navigate') {
		event.respondWith((async () => {
			try {
				const preloadResp = await event.preloadResponse;

				if (preloadResp) {
					return preloadResp;
				}

				const networkResp = await fetch(event.request);

				return networkResp;
			} catch (error) {
				const cache = await caches.open(CACHE);
				const cachedResp = await cache.match(offlineFallbackPage);

				return cachedResp;
			}
		})());
	}
});

setCatchHandler(async ({event}) => {
	if (event.request.destination === 'document') {
		return new matchPrecache(offlineFallbackPage);
	}

	return new Response.error();
});

// Cache assets
registerRoute(
	({request}) =>
		request.destination === 'style' ||
		request.destination === 'script' ||
		request.destination === 'font',
	new StaleWhileRevalidate({
		cacheName: 'jupwa-assets',
		plugins: [
			new CacheableResponsePlugin({
				statuses: [0, 200]
			})
		]
	})
);

// Cache images
registerRoute(
	({request}) => request.destination === 'image',
	new CacheFirst({
		cacheName: 'jupwa-images',
		plugins: [
			new CacheableResponsePlugin({
				statuses: [0, 200]
			}),
			new ExpirationPlugin({
				maxEntries: 100,
				maxAgeSeconds: 30 * 24 * 60 * 60,
				purgeOnQuotaError: true
			})
		]
	})
);

// Cache pages
registerRoute(
	({request}) => request.mode === 'navigate',
	new NetworkFirst({
		cacheName: CACHE,
		plugins: [
			new CacheableResponsePlugin({
				statuses: [0, 200]
			}),
			new ExpirationPlugin({
				maxEntries: 100,
				maxAgeSeconds: 30 * 24 * 60 * 60,
				purgeOnQuotaError: true
			})
		]
	})
);

self.addEventListener('fetch', (event) => {
	if (event.request.mode === 'navigate') {
		event.respondWith((async () => {
			try {
				const preloadResp = await event.preloadResponse;
				if (preloadResp) {
					return preloadResp;
				}
				const networkResp = await fetch(event.request);
				return networkResp;
			} catch (error) {
				const cache = await caches.open(CACHE);
				const cachedResp = await cache.match(offlineFallbackPage);
				return cachedResp;
			}
		})());
	}
});