// Never cache HTML, merchant uploads, or transaction requests.
const cacheName = 'dikabari-static-v1'
self.addEventListener('activate', event => event.waitUntil(self.clients.claim()))
self.addEventListener('fetch', event => {
    const url = new URL(event.request.url)
    if (event.request.method !== 'GET' || url.origin !== self.location.origin ||
        !/^\/build\/assets\/[\w.-]+\.(?:css|js|woff2)$/.test(url.pathname)) return
    event.respondWith((async () => {
        const cache = await caches.open(cacheName)
        const known = await cache.match(event.request)
        if (known) return known
        const response = await fetch(event.request)
        if (response.ok && !response.redirected && !response.headers.get('Content-Type')?.includes('html')) {
            await cache.put(event.request, response.clone())
            const keys = await cache.keys()
            if (keys.length > 40) await cache.delete(keys[0])
        }
        return response
    })())
})
