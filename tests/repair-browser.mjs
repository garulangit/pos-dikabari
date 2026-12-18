// End-to-end from a new shop to handover. No fixtures, developer DB or external messages.
import assert from 'node:assert/strict'
import { execFileSync, spawn } from 'node:child_process'
import { randomBytes } from 'node:crypto'
import { once } from 'node:events'
import { mkdirSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs'
import { createServer } from 'node:net'
import { tmpdir } from 'node:os'
import { chromium } from 'playwright'
import jsQR from 'jsqr'

const host = '127.0.0.1'
const probe = createServer().listen(0, host)
await once(probe, 'listening')
const address = host + ':' + probe.address().port
await new Promise(resolve => probe.close(resolve))
const baseURL = 'http://' + address
const dir = mkdtempSync(tmpdir() + '/dikabari-repairs-')
const env = {
    ...process.env,
    APP_ENV: 'local', APP_URL: baseURL, APP_DEBUG: 'false', LANDING_URL: '', ADMIN_URL: '',
    APP_KEY: 'base64:' + randomBytes(32).toString('base64'),
    APP_CONFIG_CACHE: dir + '/config.php', APP_ROUTES_CACHE: dir + '/routes.php',
    LARAVEL_STORAGE_PATH: dir, DB_DATABASE: dir + '/test.sqlite', DB_URL: '', DB_CONNECTION: 'sqlite',
    BCRYPT_ROUNDS: '4', CACHE_STORE: 'file', LOG_CHANNEL: 'single', MAIL_MAILER: 'array',
    SESSION_DRIVER: 'file', SESSION_DOMAIN: '', SESSION_COOKIE: 'repair-test', SESSION_SECURE_COOKIE: 'false',
}
const php = ['-d', 'variables_order=EGPCS']
const issues = []
let server, browser
let step = 'Menyiapkan penyimpanan sementara'
const desktop = { width: 1366, height: 900 }
const mobile = { width: 390, height: 844 }

async function session(viewport) {
    const page = await browser.newPage({ baseURL, viewport, locale: 'id-ID', timezoneId: 'Asia/Jakarta', hasTouch: true })
    page.setDefaultTimeout(15000)
    page.on('pageerror', error => issues.push(error.name))
    page.on('console', message => { if (message.type() === 'error') issues.push('console') })
    page.on('response', response => {
        if (response.status() >= 400) issues.push(response.status() + ' ' + response.request().resourceType())
    })
    return page
}

async function checkPage(page) {
    await page.evaluate(() => document.fonts.ready)
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)
    assert.equal(overflow, 0, 'Overflow at ' + page.viewportSize().width + 'px')
    assert.equal(await page.getByRole('alert').count(), 0, 'Validation failed')
    assert.deepEqual(issues, [])
}

async function visit(page, path) {
    assert.equal(new URL(path, baseURL).origin, baseURL)
    const response = await page.goto(path)
    assert.equal(response.status(), 200)
    await checkPage(page)
}

async function fill(page, fields) {
    for (const [name, value] of Object.entries(fields)) await page.locator('[name="' + name + '"]').fill(value)
}

async function submit(page, name) {
    const button = page.getByRole('button', { name, exact: true })
    await Promise.all([
        page.waitForEvent('framenavigated', frame => frame === page.mainFrame()),
        button.click(),
    ])
    await page.waitForLoadState()
    await checkPage(page)
}

async function catalog(page, kind, name, price, cost) {
    step = 'Menambahkan ' + kind
    await visit(page, '/products/create')
    await page.locator('[name=kind][value=' + kind + ']').check()
    await fill(page, { name, category: 'Perbaikan', price, cost })
    if (kind === 'part') {
        await fill(page, { stock: '5' })
    } else {
        assert.ok(await page.locator('[name=track_stock][type=checkbox]').isDisabled())
    }
    await submit(page, kind === 'part' ? 'Simpan suku cadang' : 'Simpan jasa')
    await page.getByText(name, { exact: true }).first().waitFor()
}

async function progress(page, status) {
    step = 'Mengubah progres ke ' + status
    await page.locator('#progres select[name=status]').selectOption(status)
    await submit(page, 'Simpan progres')
}

try {
    writeFileSync(env.DB_DATABASE, '')
    for (const path of ['framework/views', 'framework/cache/data', 'framework/sessions', 'app/private', 'logs']) {
        mkdirSync(dir + '/' + path, { recursive: true })
    }
    execFileSync('php', [...php, 'artisan', 'migrate', '--no-interaction'], { env })
    server = spawn('php', [...php, '-S', address, '../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'],
        { cwd: 'public', env, stdio: 'ignore' })
    browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || undefined })
    const shop = await session(desktop)
    const customer = await session(mobile)

    step = 'Mendaftarkan usaha baru'
    await visit(shop, '/register')
    const password = 'Uji8' + randomBytes(16).toString('hex')
    await fill(shop, {
        name: 'Pemilik Uji', username: 'pemilik', phone: '081234567890', business_name: 'Toko Elektronik Uji',
        password, password_confirmation: password,
    })
    await submit(shop, 'Daftar usaha')
    assert.equal(new URL(shop.url()).pathname, '/login')
    const admin = await session(desktop)
    const secret = 'Admin9' + randomBytes(16).toString('hex')
    execFileSync('php', [...php, 'artisan', 'admin:create', 'admin@example.test'], {
        env, input: [secret, secret, ''].join('\n'),
    })
    await visit(admin, '/login')
    await fill(admin, {email:'admin@example.test', password:secret})
    await submit(admin, 'Masuk')
    await admin.locator('details summary').filter({hasText:'Toko Elektronik Uji'}).click()
    await submit(admin, /^Setujui trial/)
    await fill(shop, {email:'pemilik', password})
    await submit(shop, 'Masuk')
    assert.equal(await shop.locator('a[href$="/servis"]').count(), 0)

    step = 'Mengaktifkan servis dan mengatur garansi'
    await visit(shop, '/settings/repairs')
    await shop.check('[type=checkbox][name=repairs_enabled]')
    const slug = 'elektronik-uji'
    await fill(shop, { repair_slug: slug, repair_warranty_days: '30', repair_fields: 'Warna' })
    await submit(shop, 'Simpan pengaturan servis')
    assert.ok(await shop.isChecked('[type=checkbox][name=repairs_enabled]'))
    const technician = 'Teknisi Uji'
    await shop.fill('#teknisi [name=name]', technician)
    await submit(shop, 'Tambah teknisi')
    const labor = 'Jasa perbaikan TV'
    const part = 'Modul daya TV'
    await catalog(shop, 'service', labor, '100000', '0')
    await catalog(shop, 'part', part, '250000', '137500')

    step = 'Membuka sif'
    await visit(shop, '/shifts')
    await fill(shop, { opening_cash: '50000' })
    await submit(shop, 'Buka sif')
    await visit(shop, '/servis')
    await shop.setViewportSize(mobile)
    await checkPage(shop)

    step = 'Menerima perangkat di ponsel'
    await visit(shop, '/servis/baru')
    const serial = 'TV-PRIVATE-122'
    const internal = 'Rahasia khusus teknisi'
    const publicNote = 'Kabel daya sudah diterima'
    await fill(shop, {
        name: 'Ayu Uji', phone: '081234568821', device: 'Televisi LED', brand: 'Merek Uji',
        serial, 'extra[Warna]': 'Hitam', complaint: 'Layar tidak menyala', public_note: publicNote, internal_note: internal,
    })
    assert.equal(await shop.inputValue('[name=warranty_days]'), '30')
    await shop.selectOption('[name=technician_id]', { label: technician })
    await shop.setInputFiles('[name=image]', 'database/seeders/art/donat.jpg')
    await submit(shop, 'Simpan tiket')
    const ticketPath = new URL(shop.url()).pathname
    assert.match(ticketPath, /^\/servis\/\d+$/)
    const number = (await shop.locator('#ticket-number').innerText()).match(/SRV-\d{6}-[A-Z0-9]{8}/)?.[0]
    assert.ok(number)
    const trackingUrl = await shop.inputValue('#tracking-link')
    assert.ok(trackingUrl.startsWith(baseURL + '/cek/' + slug + '/t/'))

    step = 'Mencetak nota dan memeriksa kode QR'
    await visit(shop, ticketPath + '/nota')
    await shop.emulateMedia({ media: 'print' })
    // Read the rendered QR, not just the href. The receipt must never grant quote approval.
    const pixels = await shop.locator('#ticket-qr').evaluate(async image => {
        await image.decode()
        const canvas = document.createElement('canvas')
        canvas.width = canvas.height = 320
        const ctx = canvas.getContext('2d')
        ctx.drawImage(image, 0, 0, 320, 320)
        return Array.from(ctx.getImageData(0, 0, 320, 320).data)
    })
    const qr = jsQR(new Uint8ClampedArray(pixels), 320, 320)
    assert.ok(qr?.data === trackingUrl, 'Invalid tracking QR')
    assert.ok(await shop.locator('#ticket-qr').isVisible())
    assert.ok((await shop.locator('#ticket-receipt').innerText()).includes(number))
    await shop.emulateMedia({ media: 'screen' })
    await shop.setViewportSize(desktop)
    await visit(shop, ticketPath)

    step = 'Melacak melalui nomor tiket tanpa akun'
    const privateFields = [serial, internal, technician, '81234568821', '137.500', 'Ayu Uji']
    const noDisclosure = async () => {
        const html = await customer.content()
        assert.ok(privateFields.every(value => !html.includes(value)), 'Private information in tracking page')
    }
    await visit(customer, '/cek/' + slug)
    await fill(customer, { number, last_four: '8821' })
    await submit(customer, 'Cek status servis')
    await customer.getByRole('heading', { name: 'Televisi LED' }).waitFor()
    assert.equal(await customer.locator('ol[aria-label="Tahapan servis"] li').count(), 4)
    await noDisclosure()
    assert.ok(!(await customer.content()).includes(trackingUrl))
    assert.ok(!(await customer.content()).includes(publicNote))
    await visit(customer, trackingUrl)
    await customer.getByText(publicNote).first().waitFor()
    await noDisclosure()

    step = 'Menerima uang muka'
    await shop.fill('#repair-deposit [name=amount]', '100000')
    await submit(shop, 'Catat uang muka')
    await progress(shop, 'queued')
    await progress(shop, 'inspecting')

    step = 'Menawarkan jasa dan suku cadang'
    await shop.locator('summary').filter({ hasText: 'Buat penawaran' }).click()
    await fill(shop, { diagnosis: 'Modul daya perlu diganti' })
    const selectItem = async (index, item) => {
        const select = shop.locator('#penawaran select[name="lines[' + index + '][product_id]"]')
        const value = await select.locator('option').filter({ hasText: item }).getAttribute('value')
        await select.selectOption(value)
    }
    await selectItem(0, labor)
    await shop.getByRole('button', { name: 'Tambah item' }).click()
    await selectItem(1, part)
    await submit(shop, 'Kirim penawaran')
    const approvalUrl = await shop.inputValue('#approval-link')
    assert.ok(approvalUrl.startsWith(baseURL + '/cek/' + slug + '/penawaran/'))
    assert.notEqual(new URL(approvalUrl).pathname.split('/').pop(), new URL(trackingUrl).pathname.split('/').pop())
    privateFields.push(approvalUrl)

    step = 'Menyetujui penawaran lewat tautan pelanggan'
    await visit(customer, trackingUrl)
    await noDisclosure()
    privateFields.pop()
    await visit(customer, approvalUrl)
    await noDisclosure()
    const offer = await customer.locator('main').innerText()
    for (const text of [labor, part, 'Rp350.000']) assert.ok(offer.includes(text), text)
    await customer.check('[name=confirmed]')
    await submit(customer, 'Setujui perbaikan')
    await customer.getByRole('heading', { name: 'Perbaikan disetujui' }).waitFor()
    await visit(shop, ticketPath)
    await progress(shop, 'repairing')
    await progress(shop, 'ready')

    step = 'Membayar sisa tagihan dan memeriksa struk'
    await shop.fill('#repair-checkout [name=paid]', '300000')
    await submit(shop, 'Selesaikan pembayaran')
    const receipt = await shop.locator('#receipt').innerText()
    for (const text of [part, labor, 'Rp350.000', 'Uang muka', 'Rp100.000', 'Pelunasan', 'Rp250.000', 'Rp50.000']) {
        assert.ok(receipt.includes(text), text)
    }
    await shop.getByRole('link', { name: 'Kembali ke tiket' }).click()
    await progress(shop, 'completed')
    step = 'Memeriksa garansi, persediaan, dan saldo sif'
    await customer.setViewportSize(desktop)
    await visit(customer, trackingUrl)
    await noDisclosure()
    const finalStatus = await customer.locator('main').innerText()
    assert.match(finalStatus, /Selesai/i)
    assert.match(finalStatus, /garansi/i)
    await customer.setViewportSize(mobile)
    await checkPage(customer)
    await visit(shop, '/inventory')
    await shop.getByText('4 unit', { exact: true }).waitFor()
    await visit(shop, '/shifts')
    await shop.getByText('Rp400.000', { exact: true }).first().waitFor()
    assert.deepEqual(issues, [])
    console.log('Servis OK, 390px dan 1366px. Pelacakan, persetujuan, pembayaran, stok, sif, dan garansi terverifikasi.')
} catch (error) {
    // Keep tokens, contact details, generated passwords and application HTML out of CI.
    if (process.env.GITHUB_ACTIONS !== 'true') {
        console.error(step)
        throw error
    }
    const line = error.stack?.match(/repair-browser\.mjs:(\d+):/)?.[1] ?? 1
    console.error('::error file=tests/repair-browser.mjs,line=' + line + '::' + step + ' | ' + error.name + ' | ' + issues.slice(0, 5).join(', '))
    process.exitCode = 1
} finally {
    await browser?.close()
    if (server && server.exitCode === null) {
        const exited = once(server, 'exit')
        server.kill()
        await exited
    }
    rmSync(dir, { recursive: true, force: true })
}
