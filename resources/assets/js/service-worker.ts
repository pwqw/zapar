/// <reference lib="webworker" />

declare const self: ServiceWorkerGlobalScope

const STATIC_CACHE_NAME = 'koel-static-v2'
const IMAGE_CACHE_NAME = 'koel-images-v1'
const MAX_CACHED_IMAGES = 500

/**
 * Check if a request URL is a play (audio streaming) URL.
 */
const isPlayUrl = (url: string): boolean => {
  try {
    const u = new URL(url)
    // matches /play/{id} and the retired /play/{id}/1 transcoding variant
    return /\/play\/[^/]+(\/1)?$/.test(u.pathname)
  } catch {
    return false
  }
}

/**
 * Check if a request URL is a static asset (JS, CSS, images, fonts).
 */
const isStaticAsset = (url: string): boolean => {
  try {
    const u = new URL(url)
    if (u.protocol !== 'http:' && u.protocol !== 'https:') return false
    return /\.(js|css|png|jpg|jpeg|svg|gif|ico|webp|avif|woff2?|ttf|eot|otf)(\?.*)?$/.test(u.pathname)
  } catch {
    return false
  }
}

// ---- Fetch handler ----

self.addEventListener('fetch', (event: FetchEvent) => {
  const { request } = event

  // Audio goes straight to the network so the browser handles Range requests and 206 itself.
  if (isPlayUrl(request.url)) {
    return
  }

  if (isStaticAsset(request.url)) {
    event.respondWith(handleStaticAsset(request))
    return
  }
})

/**
 * Static assets: network-first for JS (to pick up new deploys), cache-first for images/fonts.
 */
const handleStaticAsset = async (request: Request): Promise<Response> => {
  const url = new URL(request.url)
  const isJS = /\.js(\?.*)?$/.test(url.pathname)

  return isJS ? handleJsAsset(request) : handleOtherStaticAsset(request)
}

/**
 * JS assets: network-first strategy. Try to fetch from network, falling back to cache.
 */
const handleJsAsset = async (request: Request): Promise<Response> => {
  try {
    const response = await fetch(request)
    if (response.ok) {
      const cache = await caches.open(STATIC_CACHE_NAME)
      cache.put(request, response.clone())
    }
    return response
  } catch {
    const cached = await caches.open(STATIC_CACHE_NAME).then(c => c.match(request))
    return cached || new Response('Service Unavailable', { status: 503 })
  }
}

const isImage = (url: string) => /\.(png|jpg|jpeg|svg|gif|ico|webp|avif)(\?.*)?$/.test(new URL(url).pathname)

const evictOldestImages = async (cache: Cache) => {
  const keys = await cache.keys()
  const overflow = keys.slice(0, Math.max(0, keys.length - MAX_CACHED_IMAGES))

  await Promise.all(overflow.map(key => cache.delete(key)))
}

/**
 * Non-JS static assets (images, fonts, CSS): cache-first strategy.
 */
const handleOtherStaticAsset = async (request: Request): Promise<Response> => {
  const cachingImage = isImage(request.url)
  const cache = await caches.open(cachingImage ? IMAGE_CACHE_NAME : STATIC_CACHE_NAME)
  const cached = await cache.match(request)

  if (cached) {
    return cached
  }

  const response = await fetch(request)

  if (response.ok) {
    cache.put(request, response.clone()).then(async () => {
      if (cachingImage) {
        await evictOldestImages(cache)
      }
    })
  }

  return response
}

// ---- Lifecycle ----

self.addEventListener('install', () => {
  self.skipWaiting()
})

self.addEventListener('activate', (event: ExtendableEvent) => {
  // Drop every cache this worker no longer owns: the retired Workbox caches and the removed
  // koel-audio-v1/v2 audio caches that older installations still hold.
  event.waitUntil(
    caches
      .keys()
      .then(names =>
        Promise.all(
          names.filter(name => ![STATIC_CACHE_NAME, IMAGE_CACHE_NAME].includes(name)).map(name => caches.delete(name)),
        ),
      )
      .then(() => self.clients.claim()),
  )
})

export {}
