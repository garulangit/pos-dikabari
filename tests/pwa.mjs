// Exercise install affordances and the service worker on a disposable loopback origin.
import { chromium } from 'playwright'
import { execFileSync, spawn } from 'node:child_process'
import { randomBytes } from 'node:crypto'
import { mkdtempSync, mkdirSync, rmSync, writeFileSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { createServer } from 'node:net'
import { once } from 'node:events'
import assert from 'node:assert/strict'

const probe = createServer()
probe.listen(0, '127.0.0.1')
await once(probe, 'listening')
const port = probe.address().port
await new Promise(resolve => probe.close(resolve))
const baseURL = 'http://127.0.0.1:' + port
const dir = mkdtempSync(tmpdir() + '/dikabari-pwa-')
const env = {
    ...process.env, APP_ENV: 'local', APP_URL: baseURL, LANDING_URL: '', ADMIN_URL: '',
    APP_KEY: 'base64:' + randomBytes(32).toString('base64'), APP_CONFIG_CACHE: dir + '/config.php',
    APP_ROUTES_CACHE: dir + '/routes.php', APP_DEBUG: 'false', DB_CONNECTION: 'sqlite',
    DB_DATABASE: dir + '/test.sqlite', DB_URL: '', BCRYPT_ROUNDS: '4', LARAVEL_STORAGE_PATH: dir,
    CACHE_STORE: 'file', MAIL_MAILER: 'array', SESSION_DRIVER: 'file', SESSION_SECURE_COOKIE: 'false',
    SESSION_DOMAIN: '', SESSION_COOKIE: 'browser-test', LOG_CHANNEL: 'single',
}
// Laravel reads LARAVEL_STORAGE_PATH from $_ENV or $_SERVER. The PHP web
// server can omit both when variables_order=GPCS, unlike the Artisan CLI.
const phpOptions = ['-d', 'variables_order=EGPCS']
const artisan = (...args) => execFileSync('php', [...phpOptions, 'artisan', ...args], {env, encoding:'utf8'})
let context, server
try {
    writeFileSync(env.DB_DATABASE, '')
    for (const sub of ['framework/views','framework/cache/data','framework/sessions','app/private','logs']) {
        mkdirSync(dir + '/' + sub, { recursive: true })
    }
    artisan('migrate', '--no-interaction')
    server = spawn('php', [...phpOptions, '-S', '127.0.0.1:' + port,
        '../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'],
        { cwd: 'public', env, stdio: 'ignore' })
    context = await chromium.launchPersistentContext('', {
        executablePath: process.env.CHROMIUM_PATH || undefined,
        baseURL, viewport: {width: 360, height: 740}, hasTouch: true,
    })
    context.setDefaultTimeout(15000)
    const page = context.pages()[0] || await context.newPage()
    const errors = []
    page.on('pageerror', error => errors.push(error.name))
    await page.goto('/login')
    await page.waitForFunction(() => navigator.serviceWorker.controller?.state === 'activated')
    const manifest = await page.evaluate(async () => {
        const link = document.querySelector('link[rel=manifest]')
        const data = await (await fetch(link.href)).json()
        for (const icon of data.icons) {
            const image = new Image()
            image.src = icon.src
            await image.decode()
            if (icon.sizes !== image.naturalWidth + 'x' + image.naturalHeight) throw new Error('Ukuran ikon keliru')
        }
        return data
    })
    assert.equal(manifest.display, 'standalone')
    assert.equal(manifest.start_url, '/login')
    assert.deepEqual(manifest.icons.map(icon => icon.sizes).sort(), ['192x192', '512x512'])

    const install = page.getByRole('button', { name: 'Pasang aplikasi' })
    await install.waitFor()
    // Use a one-shot stand-in because headless Chromium cannot drive the native OS dialog.
    const cancelled = await page.evaluate(() => {
        const event = new Event('beforeinstallprompt', { cancelable: true })
        event.prompt = () => { window.testPrompt = true }
        event.userChoice = Promise.resolve({ outcome: 'dismissed' })
        return !window.dispatchEvent(event)
    })
    assert.ok(cancelled)
    await install.click()
    assert.ok(await page.evaluate(() => window.testPrompt))
    await page.getByText(/Pemasangan dibatalkan/).waitFor()
    await install.click()
    const help = page.getByRole('dialog', {name: 'Pasang DIKABARI POS'})
    await help.getByText('Tambah ke Layar Utama', {exact:true}).waitFor()
    await help.getByRole('button', {name:'Tutup'}).click()
    await page.evaluate(() => window.dispatchEvent(new Event('appinstalled')))
    await install.waitFor({state:'hidden'})

    // Simulate a newer worker on the same scope. A busy cashier must be able to defer an update.
    await page.evaluate(async () => {
        await navigator.serviceWorker.register('/sw.js?test=update')
    })
    await page.getByRole('button', {name:'Perbarui sekarang'}).waitFor()
    await page.getByRole('button', {name:'Nanti'}).click()
    await page.locator('[data-pwa-update]').waitFor({state:'hidden'})

    await page.evaluate(() => navigator.serviceWorker.register('/sw.js?test=apply'))
    await Promise.all([
        page.waitForEvent('framenavigated', frame => frame === page.mainFrame()),
        page.getByRole('button', {name:'Perbarui sekarang'}).click(),
    ])
    await page.waitForLoadState()
    assert.ok(await page.evaluate(() => navigator.serviceWorker.controller.scriptURL.endsWith('?test=apply')))

    // A network interface may still be online when the server is unavailable.
    await page.route('**/up', route => route.fulfill({ json: {status:'down'} }))
    await page.reload()
    await page.waitForFunction(() => navigator.onLine && window.posOnline === false)
    await page.unroute('**/up')
    await page.evaluate(() => window.dispatchEvent(new Event('online')))
    await page.waitForFunction(() => window.posOnline === true)

    await context.setOffline(true)
    await page.waitForFunction(() => window.posOnline === false)
    const offline = await page.reload()
    assert.equal(offline.status(), 503)
    await page.getByRole('heading', {name:'Koneksi terputus'}).waitFor()
    assert.equal(await page.locator('input').count(), 0)
    await context.setOffline(false)
    await page.getByRole('link', {name:'Coba lagi'}).click()
    await page.locator('form[data-login]').waitFor()
    const cachePaths = await page.evaluate(async () => {
        const keys = await caches.keys()
        const requests = await Promise.all(keys.map(async key => (await caches.open(key)).keys()))
        return requests.flat().map(request => new URL(request.url).pathname)
    })
    assert.ok(cachePaths.length && cachePaths.every(path => path.startsWith('/build/assets/')))
    assert.deepEqual(errors, [])
    console.log('PWA OK · manifest, panduan pemasangan, pembaruan, status server, pemulihan offline dan cache statis')
} finally {
    await context?.close()
    if (server && server.exitCode === null) {
        server.kill()
        await once(server, 'exit')
    }
    rmSync(dir, {recursive:true, force:true})
}
