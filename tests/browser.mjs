// Disposable loopback app. Never read from or seed the developer's database.
import { uploadQris, checkQris } from './qris.mjs'
import { DatabaseSync } from 'node:sqlite'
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
const dir = mkdtempSync(tmpdir() + '/dikabari-browser-')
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
const issues = []
let browser, server, page
let action = 'Menyiapkan database sementara'
const httpFailures = []
let expectRejectedSale = false

try {
    writeFileSync(env.DB_DATABASE,'')
    for (const sub of ['framework/views','framework/cache/data','framework/sessions','app/private','logs']) {
        mkdirSync(dir + '/' + sub, {recursive:true})
    }
    artisan('migrate', '--no-interaction')
    const password = artisan('db:seed', '--no-interaction').match(/demo lokal: (\w+)/)?.[1]
    assert.ok(password, 'Demo seeding failed')
    server = spawn('php', [...phpOptions, '-S', '127.0.0.1:' + port,
        '../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'],
        {cwd: 'public', env, stdio: 'ignore'})
    action = 'Memulai Chromium'
    browser = await chromium.launch({executablePath:process.env.CHROMIUM_PATH || undefined})
    // In-flight product photos can set a previous session cookie after
    // clearCookies(). Give each role and viewport a separate cookie jar.
    const startSession = async (width, height) => {
        page = await browser.newPage({ baseURL, viewport: {width, height}, locale: 'id-ID', timezoneId: 'Asia/Jakarta' })
        page.setDefaultTimeout(15000)
        page.on('pageerror', e => issues.push(e.message))
        page.on('console', m => {
            if (m.type() !== 'error') return
            if (expectRejectedSale && m.text().includes('422') && m.location().url === baseURL + '/sales') return
            issues.push(m.text().slice(0,150))
        })
        page.on('response', response => {
            if (response.status() < 400) return
            if (expectRejectedSale && response.url() === baseURL + '/sales' && response.status() === 422) return
            const failure = response.status() + ' ' + response.request().resourceType()
            httpFailures.push(failure)
            issues.push(failure + ' ' + new URL(response.url()).pathname)
        })
    }
    const finishSession = async () => {
        action = 'Memeriksa cache PWA dan galat peramban'
        const cachePaths = await page.evaluate(async()=> {
            await navigator.serviceWorker.ready
            const keys = await caches.keys()
            return (await Promise.all(keys.map(async k => (await (await caches.open(k)).keys()).map(r => new URL(r.url).pathname)))).flat()
        })
        assert.ok(cachePaths.length && cachePaths.every(p=>p.startsWith('/build/assets/')), 'Unexpected PWA cache')
        assert.deepEqual(issues,[])
        await page.context().close()
    }
    const button = name => page.getByRole('button', {name})
    const visit = async path => {
        action = 'Membuka ' + path
        const response = await page.goto(path)
        assert.equal(response.status(),200,path)
        await page.waitForFunction(() => window.Alpine && window.Livewire)
        await page.evaluate(() => document.fonts.ready)
        assert.equal(await page.evaluate(() => document.documentElement.scrollWidth), await page.evaluate(() => document.documentElement.clientWidth), 'Overflow '+path+' at '+page.viewportSize().width)
    }
    const login = async role => {
        await visit('/login')
        assert.equal(new URL(page.url()).pathname, '/login', 'Expected a signed-out session')
        action = 'Masuk sebagai ' + role
        await page.fill('[name=email]',role+'@example.test')
        await page.fill('[name=password]',password)
        await button('Masuk').click()
        await page.waitForURL('**/'+({owner:'dashboard',cashier:'pos',superadmin:'admin'})[role])
    }
    for (const [width,height] of [[390,844],[768,1024],[1366,900]]) {
        await startSession(width, height)
        for(const path of ['/','/privasi','/ketentuan','/register']) await visit(path)
        if (width === 390) {
            await visit('/login')
            const picker = page.locator('[data-theme-picker]').first()
            await picker.selectOption('dark')
            await page.reload()
            assert.equal(await page.locator('html').getAttribute('data-theme'), 'dark')
            await picker.selectOption('light')
            assert.equal(await page.locator('html').getAttribute('data-theme'), 'light')
            await page.emulateMedia({colorScheme:'dark'})
            await picker.selectOption('system')
            await page.waitForSelector('html[data-theme=dark]')
        }
        if (width === 1366) {
            const db = new DatabaseSync(env.DB_DATABASE)
            db.exec(`WITH RECURSIVE n(i) AS (SELECT 1 UNION ALL SELECT i+1 FROM n WHERE i<500)
                INSERT INTO products (merchant_id, name, category, price, cost, barcode)
                SELECT (SELECT merchant_id FROM products LIMIT 1), 'Z Produk '||i, 'Simulasi', 5000, 3000, 900000+i FROM n`)
            db.close()
        }
        await login('cashier')
        await visit('/pos')
        action = 'Memuat foto produk dari penyimpanan privat'
        const coffee = page.locator('button.card').filter({hasText:'Es Kopi Susu'})
        const photo = coffee.locator('img')
        await photo.scrollIntoViewIfNeeded()
        await photo.evaluate(image => image.decode())
        assert.ok(await page.locator('#sidebar').isHidden())
        if (width === 1366) {
            action = 'Memindai produk di luar 48 kartu pertama dan memeriksa perubahan harga'
            assert.equal(await page.locator('button.card').count(), 48)
            await button('Tampilkan lebih banyak').click()
            await page.waitForFunction(() => document.querySelectorAll('button.card').length === 96)
            await page.keyboard.press('F2')
            await page.keyboard.insertText('900500')
            await page.keyboard.press('Enter')
            await button(/Bayar.*5.000/).waitFor()
            await button('Tahan pesanan').click()
            await button('Simpan pesanan').click()
            await page.locator('dialog[open]').waitFor({state:'hidden'})
            const db = new DatabaseSync(env.DB_DATABASE)
            db.exec("UPDATE products SET price=6000 WHERE barcode='900500'")
            db.close()
            await page.reload()
            await button(/^Tersimpan$/).click()
            await button('Lanjutkan').click()
            await button('Tinjau perubahan').waitFor()
            assert.ok(await button(/Bayar.*5.000/).isDisabled())
            await button('Tinjau perubahan').click()
            await page.getByText(/Rp5.000 → Rp6.000/).waitFor()
            await button('Terima perubahan').click()
            await button(/Bayar.*6.000/).waitFor()
            await button('Kurangi jumlah').click()
            await button('Favoritkan Es Kopi Susu').click()
            await button('Tampilan kasir').click()
            await button('Ringkas').click()
            await page.reload()
            await page.getByRole('button', {name:'Favorit', exact:true}).click()
            await coffee.waitFor()
            assert.equal(await page.locator('button.card').count(), 1)
        }
        action = 'Memilih menu dan topping'
        await coffee.click()
        const modal = page.locator('dialog[open]')
        await modal.getByText('Besar', {exact:false}).click()
        await modal.getByText('Boba', {exact:false}).click()
        await modal.locator('[type=text]').fill('Gelas kertas')
        await modal.locator('[type=submit]').click()
        if (width === 1366) {
            action = 'Menahan pesanan saat offline dan melanjutkan setelah muat ulang'
            await page.evaluate(()=>window.dispatchEvent(new Event('offline')))
            await button('Tahan pesanan').click()
            await page.locator('[x-ref="holdLabel"]').fill('Meja 7')
            await button('Simpan pesanan').click()
            await modal.waitFor({state:'hidden'})
            await page.reload()
            await button(/^Tersimpan$/).click()
            await modal.getByText('Meja 7').waitFor()
            await button('Lanjutkan').click()
            await modal.waitFor({state:'hidden'})
            await page.getByText('Gelas kertas').first().waitFor()
            await page.reload()
            await page.getByText('Gelas kertas').first().waitFor()
        }
        action = 'Menerapkan diskon'
        if (width < 1024) await button(/Pesanan/).click()
        await button('Lainnya').click()
        if (width === 1366) {
            action = 'Memperbaiki diskon yang ditolak server tanpa kehilangan pesanan'
            await page.getByLabel('Diskon (Rp)').fill('5000')
            await button(/Bayar.*21.000/).click()
            await button('Uang pas').click()
            expectRejectedSale = true
            const rejected = page.waitForResponse(response => response.url() === baseURL + '/sales')
            await button('Selesaikan pembayaran').click()
            assert.equal((await rejected).status(), 422)
            await modal.getByText(/Diskon melampaui/).waitFor()
            await modal.getByRole('button', {name:'Tutup'}).click()
            expectRejectedSale = false
            await page.getByText('Gelas kertas').first().waitFor()
        }
        await page.getByLabel('Diskon (Rp)').fill('1000')
        await button(/Bayar.*25.000/).click()
        action = 'Memilih pembayaran dan memeriksa status jaringan'
        const submit = button('Selesaikan pembayaran')
        if(width===768) {
            await button('QRIS').click()
            assert.ok(await submit.isDisabled())
            await checkQris(modal.locator('img[alt^="QRIS statis"]'))
            await modal.getByText('Menunggu konfirmasi').waitFor()
            await modal.getByRole('checkbox').check()
            await modal.getByText('Dikonfirmasi kasir').waitFor()
        } else {
            await modal.getByRole('spinbutton').fill('50000')
            await modal.getByText('Kembalian').waitFor()
        }
        await page.evaluate(()=>window.dispatchEvent(new Event('offline')))
        assert.ok(await submit.isDisabled())
        await page.evaluate(()=>window.dispatchEvent(new Event('online')))
        action = 'Menyelesaikan transaksi dan memeriksa struk'
        if (width === 1366) {
            await page.route('**/sales', async route => {
                const response = await route.fetch()
                assert.equal(response.status(), 200)
                await route.fulfill({status:200, contentType:'text/plain', body:'lost response'})
            }, {times:1})
        }
        await submit.click()
        if (width === 1366) {
            await button('Cek status pembayaran').waitFor()
            await page.reload()
            await button('Cek status pembayaran').click()
        }
        await page.waitForURL(/\/sales\/\d+$/)
        const receipt = new URL(page.url()).pathname
        const content = await page.locator('#receipt').innerText()
        for (const word of ['Gelas kertas','Boba','Besar','Rp25.000',width===768?'QRIS':'Kembali']) assert.ok(content.includes(word), word)
        action = 'Memeriksa tampilan cetak'
        await page.getByLabel('Lebar kertas').selectOption('80')
        await page.emulateMedia({media:'print'})
        assert.ok(await page.locator('#receipt').isVisible())
        assert.ok(!(await page.locator('#sidebar').isVisible()))
        await page.emulateMedia({media:'screen'})
        if (width === 1366) {
            await visit('/pos')
            await page.locator('a[href*="/shifts/"]').first().click()
            await page.fill('[name=actual_cash]','125000')
            await page.locator('form[action$="/close"] [type=checkbox]').check()
            await button('Tutup sif').click()
            await page.getByText(/Sif ditutup. Saldo akhir/).waitFor()
        }
        await finishSession()
        await startSession(width, height)
        await login('owner')
        await visit("/settings?tab=plan")
        action = 'Menghitung biaya perpanjangan lewat Livewire'
        await page.locator("#renewal-months").selectOption("3")
        await page.getByText("Rp105.000",{exact:true}).waitFor()
        for (const path of ['/dashboard','/sales','/products','/products/create','/products/1/edit','/inventory','/inventory/1','/shifts','/reports','/settings',receipt]) await visit(path)
        action = 'Mengembalikan dana'
        await page.locator('summary').click()
        await page.fill('textarea[name=reason]','Koreksi contoh')
        await page.check('[name=confirmed]')
        page.once('dialog',d=>d.accept())
        await button('Catat pengembalian').click()
        await page.locator('#receipt').getByText('Dana dikembalikan').waitFor()
        if (width===390) {
            action = 'Memeriksa unggahan QRIS privat'
            await uploadQris(page, password)
            await visit('/products/create')
            action = 'Membuat produk dengan pilihan dan stok'
            for(const [key,value] of Object.entries({name:'Teh Uji',category:'Teh',price:'7000',cost:'2000'})) await page.fill('#'+key,value)
            await button('+ Gula').click()
            await page.locator('[name=track_stock][type=checkbox]').check()
            await page.fill('[name=stock]','60')
            await button('Simpan produk').click()
            await page.waitForURL('**/products')
            await page.getByText('Teh Uji',{exact:true}).first().waitFor()
        }
        await finishSession()
        console.log('Checkout, receipt, refund and layouts OK at '+width+'px')
    }
    console.log('Static-only PWA cache and no browser errors')
} catch(error) {
    // Report the failed step through the Checks API even when the log archive
    // isn't available. Never include browser text, form values or auth URLs.
    if (process.env.GITHUB_ACTIONS === 'true') {
        const line = error.stack?.match(/browser\.mjs:(\d+):/)?.[1] ?? 1
        const width = page?.viewportSize()?.width ?? 0
        const reason = error.message?.startsWith('Overflow ') ? 'Layar melebar' : error.name
        const http = httpFailures.length ? ' HTTP ' + httpFailures.slice(0,5).join(', ') : ''
        console.error('::error file=tests/browser.mjs,line=' + line + '::' +
            [action, width + 'px', reason, 'galat ' + issues.length + http].join(' | '))
        process.exitCode = 1
    } else {
        console.error(action, issues.slice(0,5))
        throw error
    }
} finally {
    await browser?.close()
    if(server && server.exitCode===null) {
        server.kill()
        await once(server,'exit')
    }
    rmSync(dir,{recursive:true,force:true})
}
