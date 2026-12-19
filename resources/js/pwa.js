// Browser network state alone cannot detect a disconnected server or captive portal.
window.posOnline = navigator.onLine
let probe
let nextCheck
function setOnline(value) {
    if (value === window.posOnline) return
    window.posOnline = value
    window.dispatchEvent(new CustomEvent('pos-connectivity', { detail: value }))
}

async function checkConnection() {
    clearTimeout(nextCheck)
    if (!navigator.onLine || document.hidden || probe) return
    const controller = new AbortController()
    probe = controller
    const timeout = setTimeout(() => controller.abort(), 6000)
    try {
        const response = await fetch('/up', {
            signal: controller.signal, cache: 'no-store', redirect: 'error',
            credentials: 'omit', headers: { Accept: 'application/json' },
        })
        const connected = response.ok && (await response.json()).status === 'up'
        if (probe === controller) setOnline(connected && navigator.onLine)
    } catch {
        if (probe === controller) setOnline(false)
    } finally {
        clearTimeout(timeout)
        if (probe === controller) {
            probe = null
            nextCheck = setTimeout(checkConnection, window.posOnline ? 45000 : 8000)
        }
    }
}
window.addEventListener('offline', () => {
    probe?.abort()
    probe = null
    clearTimeout(nextCheck)
    setOnline(false)
})
window.addEventListener('online', checkConnection)
document.addEventListener('visibilitychange', checkConnection)
checkConnection()

function setupInstall(panel) {
    const button = panel.querySelector('[data-install-button]')
    const status = panel.querySelector('[data-install-status]')
    const dialog = panel.querySelector('dialog')
    const standalone = matchMedia('(display-mode: standalone)')
    let installRequest
    function installed() {
        installRequest = null
        button.hidden = true
        status.textContent = 'DIKABARI POS sudah terpasang.'
        dialog.close()
    }
    if (standalone.matches || navigator.standalone) return
    panel.hidden = false
    if (!window.isSecureContext || !('serviceWorker' in navigator)) {
        panel.querySelector('[data-install-unavailable]').hidden = false
        panel.querySelector('[data-install-steps]').hidden = true
    } else if (!/iPhone|iPad|iPod/i.test(navigator.userAgent) &&
        !(navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)) {
        panel.querySelector('[data-install-steps]').append(panel.querySelector('[data-install-apple]'))
    }
    window.addEventListener('appinstalled', installed)
    standalone.addEventListener?.('change', event => { if (event.matches) installed() })
    window.addEventListener('beforeinstallprompt', event => {
        event.preventDefault()
        installRequest = event
    })
    button.addEventListener('click', async () => {
        if (!installRequest) return dialog.showModal()
        // A native prompt can only be used once, from a user gesture.
        const request = installRequest
        installRequest = null
        button.disabled = true
        try {
            await request.prompt()
            const choice = await request.userChoice
            if (choice.outcome === 'dismissed') status.textContent = 'Pemasangan dibatalkan. Ketuk lagi untuk panduan.'
        } catch {
            dialog.showModal()
        } finally {
            button.disabled = false
        }
    })
}

const installPanel = document.querySelector('[data-pwa-install]')
if (installPanel) setupInstall(installPanel)

async function registerWorker() {
    const registration = await navigator.serviceWorker.register('/sw.js', { updateViaCache: 'none' })
    const notice = document.querySelector('[data-pwa-update]')
    if (!notice) return
    const showUpdate = () => {
        if (registration.waiting && navigator.serviceWorker.controller) notice.hidden = false
    }
    const track = worker => {
        if (!worker) return
        worker.addEventListener('statechange', () => {
            if (worker.state === 'installed') showUpdate()
        })
    }
    showUpdate()
    track(registration.installing)
    registration.addEventListener('updatefound', () => track(registration.installing))
    notice.querySelector('[data-update-dismiss]').onclick = () => { notice.hidden = true }
    notice.querySelector('[data-update-apply]').onclick = () => {
        if (!window.posOnline) {
            notice.querySelector('[data-update-copy]').textContent = 'Sambungkan internet sebelum memperbarui.'
            return
        }
        if (!registration.waiting) return location.reload()
        // Only the tab requesting the update may reload. Other tabs may be taking payments.
        navigator.serviceWorker.addEventListener('controllerchange', () => location.reload(), { once: true })
        registration.waiting.postMessage('apply-update')
    }
    // A terminal may stay open for an entire shift.
    setInterval(() => {
        if (!document.hidden && window.posOnline) registration.update().catch(() => {})
    }, 60 * 60 * 1000)
}

if ('serviceWorker' in navigator && import.meta.env.PROD) {
    registerWorker().catch(() => {
        const status = installPanel?.querySelector('[data-install-status]')
        if (status) status.textContent = 'Aplikasi belum dapat disiapkan. Periksa koneksi dan muat ulang.'
    })
}
