import assert from 'node:assert/strict'
import { execFileSync } from 'node:child_process'
import jsQR from 'jsqr'

// A local QR fixture containing plain text only. No payment or external service.
const payload = 'DIKABARI DEMO'
export async function uploadQris(page, password) {
    const buffer = execFileSync('php', ['-r', String.raw`
        require 'vendor/autoload.php';
        echo (new BaconQrCode\Writer(new BaconQrCode\Renderer\GDLibRenderer(320)))->writeString($argv[1]);
    `, payload])
    await page.goto('/settings?tab=business')
    const form = page.locator('#qris')
    await form.locator('[name=qris]').setInputFiles({ name: 'demo.png', mimeType: 'image/png', buffer })
    await form.locator('[name=current_password]').fill(password)
    await form.getByRole('button', { name: 'Simpan QRIS' }).click()
    await page.getByText(/QRIS tersimpan/).waitFor()
    await checkQris(form.locator('img'))
}

export async function checkQris(locator) {
    const { size, pixels } = await locator.evaluate(async image => {
        await image.decode()
        const size = image.clientWidth
        const canvas = document.createElement('canvas')
        canvas.width = canvas.height = size
        const ctx = canvas.getContext('2d')
        ctx.drawImage(image, 0, 0, size, size)
        return { size, pixels: Array.from(ctx.getImageData(0, 0, size, size).data) }
    })
    assert.equal(jsQR(new Uint8ClampedArray(pixels), size, size)?.data, payload)
}
