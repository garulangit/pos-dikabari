// Run with node tests/draft-store.mjs. Use a disposable browser profile, no server.
import assert from 'node:assert/strict'
import { chromium } from 'playwright'
import { fileURLToPath } from 'node:url'

const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || undefined })
try {
    const page = await browser.newPage()
    await page.route('https://draft.test/**', route => {
        if (route.request().url().endsWith('/draft-store.js')) {
            return route.fulfill({
                path: fileURLToPath(new URL('../resources/js/draft-store.js', import.meta.url)),
                contentType: 'text/javascript',
            })
        }
        return route.fulfill({ contentType: 'text/html', body: '<!doctype html><title>POS test</title>' })
    })
    await page.goto('https://draft.test/')
    const result = await page.evaluate(async () => {
        const { openDraftStore, DraftConflict } = await import('/draft-store.js')
        const [first, stale] = await Promise.all([openDraftStore('scope1'), openDraftStore('scope1')])
        await Promise.all([first.write({ count: 1 }), first.write({ count: 2, pending: 'unchanged body' })])
        let conflicted = false
        try {
            await stale.write({ count: 3 })
        } catch (error) {
            conflicted = error instanceof DraftConflict
        }
        const other = await openDraftStore('scope2')
        const encrypted = await new Promise((resolve, reject) => {
            const request = indexedDB.open('dikabari-pos')
            request.onsuccess = () => {
                const read = request.result.transaction('drafts').objectStore('drafts').openCursor()
                read.onsuccess = () => {
                    const { key, value } = read.result
                    resolve(key instanceof ArrayBuffer && value.data instanceof ArrayBuffer &&
                        !new TextDecoder().decode(value.data).includes('unchanged body'))
                }
                read.onerror = () => reject(read.error)
            }
            request.onerror = () => reject(request.error)
        })
        return { conflicted, encrypted, other: other.saved }
    })
    assert.deepEqual(result, { conflicted: true, encrypted: true, other: null })
    await page.reload()
    const restored = await page.evaluate(async () => {
        const { openDraftStore } = await import('/draft-store.js')
        return (await openDraftStore('scope1')).saved
    })
    assert.deepEqual(restored, { count: 2, pending: 'unchanged body' })
    console.log('Draf IndexedDB terverifikasi: enkripsi, pemisahan akun, konflik tab, pemulihan pembayaran.')
} finally {
    await browser.close()
}
