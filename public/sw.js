// Never cache HTML, merchant uploads, or transaction requests.
// Bump on releases so long-running terminals detect a waiting worker.
const cacheName = 'dikabari-static-v1.0.2'
self.addEventListener('activate', event => event.waitUntil((async () => {
    for (const name of await caches.keys().catch(() => [])) {
        if (name.startsWith('dikabari-static-') && name !== cacheName) await caches.delete(name).catch(() => {})
    }
    await self.clients.claim()
})()))
self.addEventListener('message', event => {
    if (event.data === 'apply-update') event.waitUntil(self.skipWaiting())
})

// A self-contained, public fallback. Never keep visited pages, tokens or QR codes in Cache Storage.
function disconnected() {
    return new Response(`<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#047857">
    <title>Koneksi terputus · DIKABARI POS</title>
    <style>
        * {box-sizing:border-box}
        body {margin:0;display:grid;min-height:100vh;min-height:100dvh;place-items:center;
              color:#0f172a;background:#f8fafc;font:1rem/1.6 system-ui,sans-serif}
        main {width:min(100%,26rem);padding:2rem 1.5rem}
        header {display:flex;align-items:center;gap:.6rem;font-weight:800;letter-spacing:-.025em}
        h1 {font-size:1.7rem;line-height:1.25;margin:2rem 0 .75rem}
        p {margin:0;color:#475569}
        a {display:block;text-decoration:none;font-weight:700;margin:1.5rem 0;
           color:white;padding:.8rem;background:#047857;text-align:center;border-radius:.8rem}
        footer {padding-top:1rem;border-top:1px solid #94a3b8;font-size:.9rem}
        @media(prefers-color-scheme:dark) {
            body {background:#0f172a;color:#f8fafc}
            p {color:#cbd5e1}
            a {background:#34d399;color:#0f172a}
        }
    </style>
</head>
<body>
    <main>
        <header><svg width="36" height="36" viewBox="0 0 64 64" aria-hidden="true">
            <rect width="64" height="64" rx="17" fill="#007855"/>
            <path fill="#fff" d="M15 14h17a18 18 0 0 1 0 36H15l3.5-6-3.5-6 3.5-6-3.5-6 3.5-6z"/>
            <path fill="none" stroke="#007855" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" d="m26 32 5 5 10-11"/>
            <circle cx="48" cy="15" r="6" fill="#bbf76d" stroke="#007855" stroke-width="3"/>
        </svg> DIKABARI POS</header>
        <h1>Koneksi terputus</h1>
        <p>Server belum bisa dijangkau. Periksa koneksi internet, lalu buka kembali halaman ini.</p>
        <a href="">Coba lagi</a>
        <footer>Jika tadi sedang menerima pembayaran, periksa riwayat transaksi sebelum mencoba membayar lagi.</footer>
    </main>
</body>
</html>`, {
        status: 503,
        headers: {
            'Content-Type': 'text/html; charset=utf-8',
            'Cache-Control': 'no-store',
            'Referrer-Policy': 'no-referrer',
            'Content-Security-Policy': "default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'none'",
        },
    })
}
self.addEventListener('fetch', event => {
    const url = new URL(event.request.url)
    if (event.request.mode === 'navigate' && event.request.method === 'GET' && url.origin === self.location.origin) {
        event.respondWith(fetch(event.request).then(response =>
            [502, 503, 504].includes(response.status) ? disconnected() : response
        ).catch(disconnected))
        return
    }
    if (event.request.method !== 'GET' || url.origin !== self.location.origin ||
        !/^\/build\/assets\/[\w.-]+\.(?:css|js|woff2)$/.test(url.pathname)) return
    event.respondWith((async () => {
        // Cache storage can be denied or full even in a secure context.
        const cache = await caches.open(cacheName).catch(() => null)
        if (!cache) return fetch(event.request)
        const known = await cache.match(event.request).catch(() => null)
        if (known) return known
        const response = await fetch(event.request)
        if (response.ok && !response.redirected && !response.headers.get('Content-Type')?.includes('html')) {
            try {
                await cache.put(event.request, response.clone())
                const keys = await cache.keys()
                if (keys.length > 40) await cache.delete(keys[0])
            } catch {
                // The asset is still usable directly from the network.
            }
        }
        return response
    })())
})
