// resources/assets/js/service-worker.ts
var STATIC_CACHE_NAME = "koel-static-v2";
var IMAGE_CACHE_NAME = "koel-images-v1";
var MAX_CACHED_IMAGES = 500;
/**
* Check if a request URL is a play (audio streaming) URL.
*/
var isPlayUrl = (url) => {
	try {
		const u = new URL(url);
		return /\/play\/[^/]+(\/1)?$/.test(u.pathname);
	} catch {
		return false;
	}
};
/**
* Check if a request URL is a static asset (JS, CSS, images, fonts).
*/
var isStaticAsset = (url) => {
	try {
		const u = new URL(url);
		if (u.protocol !== "http:" && u.protocol !== "https:") return false;
		return /\.(js|css|png|jpg|jpeg|svg|gif|ico|webp|avif|woff2?|ttf|eot|otf)(\?.*)?$/.test(u.pathname);
	} catch {
		return false;
	}
};
self.addEventListener("fetch", (event) => {
	const { request } = event;
	if (isPlayUrl(request.url)) return;
	if (isStaticAsset(request.url)) {
		event.respondWith(handleStaticAsset(request));
		return;
	}
});
/**
* Static assets: network-first for JS (to pick up new deploys), cache-first for images/fonts.
*/
var handleStaticAsset = async (request) => {
	const url = new URL(request.url);
	return /\.js(\?.*)?$/.test(url.pathname) ? handleJsAsset(request) : handleOtherStaticAsset(request);
};
/**
* JS assets: network-first strategy. Try to fetch from network, falling back to cache.
*/
var handleJsAsset = async (request) => {
	try {
		const response = await fetch(request);
		if (response.ok) (await caches.open(STATIC_CACHE_NAME)).put(request, response.clone());
		return response;
	} catch {
		return await caches.open(STATIC_CACHE_NAME).then((c) => c.match(request)) || new Response("Service Unavailable", { status: 503 });
	}
};
var isImage = (url) => /\.(png|jpg|jpeg|svg|gif|ico|webp|avif)(\?.*)?$/.test(new URL(url).pathname);
var evictOldestImages = async (cache) => {
	const keys = await cache.keys();
	const overflow = keys.slice(0, Math.max(0, keys.length - MAX_CACHED_IMAGES));
	await Promise.all(overflow.map((key) => cache.delete(key)));
};
/**
* Non-JS static assets (images, fonts, CSS): cache-first strategy.
*/
var handleOtherStaticAsset = async (request) => {
	const cachingImage = isImage(request.url);
	const cache = await caches.open(cachingImage ? IMAGE_CACHE_NAME : STATIC_CACHE_NAME);
	const cached = await cache.match(request);
	if (cached) return cached;
	const response = await fetch(request);
	if (response.ok) cache.put(request, response.clone()).then(async () => {
		if (cachingImage) await evictOldestImages(cache);
	});
	return response;
};
self.addEventListener("install", () => {
	self.skipWaiting();
});
self.addEventListener("activate", (event) => {
	event.waitUntil(caches.keys().then((names) => Promise.all(names.filter((name) => ![STATIC_CACHE_NAME, IMAGE_CACHE_NAME].includes(name)).map((name) => caches.delete(name)))).then(() => self.clients.claim()));
});
