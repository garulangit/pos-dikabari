// Never cache HTML, merchant uploads, or transaction requests.
const cacheName = 'dikabari-static-v2'
self.addEventListener('activate', event => event.waitUntil((async () => {
    for (const name of await caches.keys()) {
        if (name.startsWith('dikabari-static-') && name !== cacheName) await caches.delete(name)
    }
    await self.clients.claim()
})()))
self.addEventListener('fetch', event => {
    const url = new URL(event.request.url)
    if (event.request.mode === 'navigate' && event.request.method === 'GET' && url.origin === self.location.origin) {
        event.respondWith(fetch(event.request).catch(() => new Response(
            '<!doctype html><html lang="id"><meta name="viewport" content="width=device-width"><title>DIKABARI POS</title><h1>Koneksi terputus</h1><p>Sambungkan internet dan muat ulang. Periksa riwayat sebelum mengulang pembayaran.</p></html>',
            { status:503, headers:{'Content-Type':'text/html; charset=utf-8','Cache-Control':'no-store'} }
        )))
        return
    }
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
