import { DraftConflict, openDraftStore } from './draft-store.js'

const sameOptions = (a, b) => a && b && a.kind === b.kind && a.flexible_price === b.flexible_price &&
    JSON.stringify([a.variants, a.modifiers]) === JSON.stringify([b.variants, b.modifiers])

export function drafts(config) {
    const catalog = new Map(config.products.map(product => [product.id, product]))
    let store
    let connection

    return {
        ready: false, storageError: '', sessionExpired: false,
        held: [], holdLabel: '', restoredLabel: '', draftNotice: '',
        async initDrafts() {
            connection = event => { this.offline = !event.detail }
            window.addEventListener('pos-connectivity', connection)
            this.offline = !(window.posOnline ?? navigator.onLine)
            const legacy = ['pos', ...config.account, config.shiftId].join(':')
            try {
                store = await openDraftStore(config.draftScope)
                const saved = store.saved ?? JSON.parse(sessionStorage.getItem(legacy))
                if (saved) {
                    this.held = saved.held ?? []
                    this.restoreCart(saved)
                    if (saved.pending) {
                        this.pending = saved.pending
                        const payment = JSON.parse(saved.pending)
                        this.method = payment.payment_method
                        this.paid = payment.paid ?? ''
                        this.confirmed = !!payment.qris_confirmed
                        this.error = 'Status belum pasti. Cek status pembayaran sebelum mencoba lagi. Jangan terima uang kedua.'
                        this.$nextTick(() => this.$refs.pay.showModal())
                    }
                    if (!store.saved) await store.write(this.snapshot())
                }
                sessionStorage.removeItem(legacy)
                this.$watch('[cart, discount, orderType]', () => {
                    if (this.ready && !this.busy && !this.pending) this.persist()
                })
                this.ready = true
            } catch (error) {
                this.storageFailed(error)
            }
        },
        destroy() {
            window.removeEventListener('pos-connectivity', connection)
            store?.close()
        },
        snapshot() {
            return {
                cart: this.cart, discount: this.discount, orderType: this.orderType,
                pending: this.pending, held: this.held, label: this.restoredLabel,
            }
        },
        storageFailed(error) {
            this.ready = false
            // A native modal would cover the recovery actions, even at a high z-index.
            for (const dialog of this.$root.querySelectorAll('dialog[open]')) dialog.close()
            if (!window.isSecureContext || !crypto.subtle) {
                this.storageError = 'Buka kasir melalui HTTPS untuk menyimpan draf secara aman.'
                return
            }
            this.storageError = error instanceof DraftConflict
                ? 'Pesanan diubah di tab lain. Lanjutkan dari satu tab dan muat ulang untuk melihat data terbaru.'
                : 'Draf tidak dapat disimpan atau dibaca. Pastikan penyimpanan perangkat tersedia. Periksa riwayat pembayaran sebelum mencoba lagi.'
        },
        async persist(snapshot = this.snapshot()) {
            if (!this.ready) return false
            try {
                await store.write(snapshot)
                return true
            } catch (error) {
                this.storageFailed(error)
                return false
            }
        },
        restoreCart(saved) {
            this.cart = saved.cart ?? []
            this.discount = saved.discount ?? 0
            this.orderType = saved.orderType ?? 'dine_in'
            this.restoredLabel = saved.label ?? ''
            this.error = ''
            if (!saved.pending) {
                for (const line of this.cart) {
                    const current = catalog.get(line.product.id)
                    line.stale = current?.key !== line.product.key
                    if (!line.stale) line.product = current
                }
                if (this.stale) this.error = 'Katalog berubah. Tinjau perubahan sebelum membayar.'
            }
        },
        reviewChanges() {
            this.$refs.review.showModal()
        },
        changeSummary(line) {
            if (!line.stale) return ''
            const price = this.newPrice(line)
            if (price === null) return 'Item atau opsinya tidak tersedia. Hapus baris ini lalu pilih ulang.'
            const current = catalog.get(line.product.id)
            return current.name + ' · Harga satuan ' + this.money(this.price(line)) + ' → ' + this.money(price)
        },
        removeChanged(index) {
            if (!this.cart[index]?.stale || this.pending || !this.ready) return
            this.cart.splice(index, 1)
            if (!this.count) this.clearCart()
            if (!this.stale) {
                this.error = ''
                this.$refs.review.close()
            }
        },
        newPrice(line) {
            const current = catalog.get(line.product.id)
            return sameOptions(line.product, current) ? this.price({ ...line, product: current }) : null
        },
        acceptPrice(line) {
            if (this.newPrice(line) === null || this.pending || !this.ready) return
            line.product = catalog.get(line.product.id)
            line.stale = false
            if (!this.stale) {
                this.error = ''
                this.$refs.review.close()
            }
        },
        hold() {
            if (!this.ready || this.busy || this.pending || !this.count) return
            this.holdLabel = this.restoredLabel
            this.$refs.hold.showModal()
            this.$nextTick(() => this.$refs.holdLabel.focus())
        },
        showHeld() {
            if (this.ready && !this.pending && !this.busy) this.$refs.held.showModal()
        },
        asHeld(label) {
            const time = new Date().toLocaleTimeString('id-ID', { timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit' })
            return {
                id: crypto.randomUUID(), label: label.trim() || this.cart[0].product.name,
                time, cart: this.cart, orderType: this.orderType, discount: this.discount,
                total: this.total, count: this.count,
            }
        },
        // Commit both halves of a hold/swap together. The current order must
        // never be lost when a cashier selects a different suspended order.
        async changeOrder(action, id = null) {
            if (!this.ready || this.pending || this.busy) return
            const next = this.held.find(item => item.id === id)
            if (action !== 'hold' && !next) return
            const held = this.held.filter(item => item.id !== id)
            if (action === 'hold' && (!this.count || this.held.length >= 20)) return
            if (action === 'delete' && !confirm('Hapus pesanan tertahan ini?')) return
            if (this.count && action !== 'delete') {
                held.unshift(this.asHeld(action === 'hold' ? this.holdLabel : this.restoredLabel))
            }
            const active = action === 'resume' ? next : action === 'delete' ? this.snapshot() : {}
            this.busy = true
            if (await this.persist({ ...active, held })) {
                this.held = held
                if (action !== 'delete') {
                    this.restoreCart(active)
                    this.cartOpen = false
                    this.$refs.hold.close()
                    this.$refs.held.close()
                    this.draftNotice = action === 'hold' ? 'Pesanan ditahan' : 'Pesanan dilanjutkan'
                    setTimeout(() => { this.draftNotice = '' }, 2500)
                }
            }
            this.busy = false
        },
    }
}
