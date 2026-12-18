const rupiah = new Intl.NumberFormat('id-ID')
const optional = values => values ?? []
const signature = line => JSON.stringify([line.product.id, line.servicePrice, line.variant, line.modifiers, line.note])

window.pos = config => ({
    search: '', category: '', cart: [], cartOpen: false, editing: null, entry: null,
    orderType: 'dine_in', discount: 0, paid: '', method: 'cash', confirmed: false,
    busy: false, pending: null, offline: !navigator.onLine, error: '',

    init() {
        this.storageKey = ['pos', ...config.account, config.shiftId].join(':')
        try {
            const saved = JSON.parse(sessionStorage.getItem(this.storageKey))
            if (saved) {
                this.cart = saved.cart
                this.discount = saved.discount
                this.orderType = saved.orderType
                this.pending = saved.pending
                if (this.pending) {
                    Object.assign(this, saved.payment)
                    this.error = 'Periksa riwayat sebelum mengulang pembayaran yang sama.'
                    this.$nextTick(() => this.$refs.pay.showModal())
                } else {
                    for (const line of this.cart) {
                        const current = config.products.find(p => p.id === line.product.id)
                        if (current?.key === line.product.key) line.product = current
                        else {
                            line.stale = true
                            this.error = 'Katalog berubah. Hapus dan pilih ulang item bertanda sebelum membayar.'
                        }
                    }
                }
            }
        } catch {
            this.error = 'Keranjang tidak dapat dipulihkan. Periksa riwayat transaksi.'
        }
        for (const key of ['cart','discount','orderType']) this.$watch(key, () => this.persist())
    },
    persist() {
        try {
            sessionStorage.setItem(this.storageKey, JSON.stringify({
                cart:this.cart, discount:this.discount, orderType:this.orderType, pending:this.pending,
                payment:{method:this.method, paid:this.paid, confirmed:this.confirmed},
            }))
        } catch {
            this.error = 'Penyimpanan perangkat tidak tersedia. Jangan muat ulang saat membayar.'
        }
    },
    money(amount) {
        return 'Rp' + rupiah.format(amount)
    },
    get categories() {
        return [...new Set(config.products.map(p => p.category))]
    },
    get results() {
        const term = this.search.toLowerCase().trim()
        return config.products.filter(p => (!this.category || p.category === this.category) &&
            [p.name, p.sku, p.barcode, p.kind_label].some(value => value?.toLowerCase().includes(term)))
    },
    get directSale() {
        return this.cart.some(line => line.product.kind !== 'product')
    },
    get count() {
        return this.cart.reduce((n, line) => n + line.quantity, 0)
    },
    get subtotal() {
        return this.cart.reduce((n, line) => n + line.quantity * this.price(line), 0)
    },
    get total() {
        return Math.max(0, this.subtotal - Number(this.discount || 0))
    },
    get stale() {
        return this.cart.some(line => line.stale)
    },
    get payable() {
        if (this.stale) return false
        return this.total > 0 && this.total <= 999999999999 &&
            Number.isInteger(this.total) && Number(this.discount) >= 0 &&
            (this.method === 'cash' ? Number.isInteger(this.paid) && this.paid >= this.total : this.confirmed)
    },
    get tenders() {
        const choices = [5000, 10000, 20000, 50000, 100000].map(n => Math.ceil(this.total / n) * n)
        return [...new Set(choices)].filter(n => n > this.total).slice(0, 3)
    },
    price(line) {
        const p = line.product
        return (line.servicePrice ?? p.price) + (p.variants?.[line.variant]?.price ?? 0) +
            line.modifiers.reduce((sum, m) => sum + p.modifiers[m.group].options[m.option].price, 0)
    },
    description(line) {
        const p = line.product
        const options = line.modifiers.map(m => {
            const group = p.modifiers[m.group]
            return group.name + ' ' + group.options[m.option].name
        })
        return [p.variants?.[line.variant]?.name, ...options, line.note].filter(Boolean).join(' · ')
    },
    remaining(p, except = null) {
        if (!p.track_stock || (!config.strict && !p.reserved)) return Infinity
        return p.stock - (p.reserved || 0) - this.cart.reduce((n, line, i) =>
            n + (i !== except && line.product.id === p.id ? line.quantity : 0), 0)
    },
    scan() {
        const match = this.results.find(p => p.barcode === this.search.trim() || p.sku === this.search.trim())
            ?? (this.results.length === 1 ? this.results[0] : null)
        if (match && this.remaining(match) > 0) {
            this.choose(match)
            this.search = ''
        }
    },
    choose(product, index = null) {
        this.error = ''
        this.editing = index
        this.entry = index === null
            ? { product, servicePrice: product.flexible_price ? product.price : undefined, variant: optional(product.variants).length ? 0 : null, modifiers: [], note: '', quantity: 1 }
            : { ...this.cart[index], modifiers: [...this.cart[index].modifiers] }
        if (index === null && !product.flexible_price && !optional(product.variants).length && !optional(product.modifiers).length) {
            this.save()
        } else {
            this.$refs.details.showModal()
        }
    },
    selected(group, option) {
        return this.entry.modifiers.some(m => m.group === group && m.option === option)
    },
    toggle(group, option) {
        const multiple = this.entry.product.modifiers[group].multiple
        const wasSelected = this.selected(group, option)
        this.entry.modifiers = this.entry.modifiers.filter(m =>
            m.group !== group || (multiple && m.option !== option))
        if (!wasSelected) this.entry.modifiers.push({ group, option })
        this.entry.modifiers.sort((a, b) => a.group - b.group || a.option - b.option)
    },
    save() {
        const line = this.entry
        if (line.quantity > this.remaining(line.product, this.editing)) return
        if (line.product.flexible_price && (!Number.isInteger(line.servicePrice) || line.servicePrice < 1 || line.servicePrice > 999999999)) return
        line.note = line.note.trim()
        const duplicate = this.cart.findIndex((item, i) =>
            this.editing !== i && signature(item) === signature(line) && item.quantity + line.quantity <= 999)
        if (duplicate !== -1) {
            this.cart[duplicate].quantity += line.quantity
            if (this.editing !== null) this.cart.splice(this.editing, 1)
        } else if (this.editing !== null) {
            this.cart.splice(this.editing, 1, line)
        } else if (this.cart.length < 100) {
            this.cart.push(line)
        } else {
            this.error = 'Maksimal 100 baris per pesanan.'
        }
        this.$refs.details.close()
        this.entry = null
    },
    reduce(index) {
        if (--this.cart[index].quantity === 0) this.cart.splice(index, 1)
        if (!this.count) this.clearCart()
    },
    clearCart() {
        this.cart = []
        this.cartOpen = false
        this.discount = 0
        this.error = ''
    },
    payment() {
        this.paid = ''
        this.confirmed = false
        this.error = ''
        this.method = 'cash'
        this.$refs.pay.showModal()
        this.$nextTick(() => this.$refs.tender.focus())
    },
    async checkPayment() {
        if (!this.pending || this.busy) return
        this.busy = true
        const controller = new AbortController()
        const timeout = setTimeout(() => controller.abort(), 10000)
        try {
            const key = JSON.parse(this.pending).idempotency_key
            const response = await fetch(config.endpoint + '/status/' + encodeURIComponent(key), {
                signal: controller.signal, headers: { Accept: 'application/json' },
            })
            if (!response.ok) throw new Error()
            const {receipt} = await response.json()
            if (receipt) {
                try { sessionStorage.removeItem(this.storageKey) } catch {}
                location.replace(receipt)
                return
            }
            this.error = 'Transaksi belum tercatat. Coba lagi dengan pesanan ini tanpa menerima uang lagi.'
        } catch {
            this.error = 'Belum dapat memeriksa transaksi. Cek koneksi dan riwayat sebelum mencoba lagi.'
        } finally {
            clearTimeout(timeout)
            this.busy = false
        }
    },
    async submit() {
        if (this.busy || !this.payable || this.offline) return
        this.busy = true
        this.error = ''
        // Keep the exact same request (including key) for ambiguous network failures.
        this.rechecking = Boolean(this.pending)
        this.pending ??= JSON.stringify({
            idempotency_key: config.uuid, shift_id: config.shiftId, order_type: this.directSale ? 'takeaway' : this.orderType,
            discount: Number(this.discount || 0), payment_method: this.method,
            paid: this.method === 'cash' ? this.paid : null,
            qris_confirmed: this.method === 'qris' && this.confirmed,
            items: this.cart.map(line => ({
                product_id: line.product.id, catalog_key: line.product.key, variant: line.variant,
                quantity: line.quantity, note: line.note, modifiers: line.modifiers, service_price: line.servicePrice,
            })),
        })
        this.persist()
        const controller = new AbortController()
        const timeout = setTimeout(() => controller.abort(), 20000)
        try {
            const response = await fetch(config.endpoint, {
                method: 'POST', body: this.pending, signal: controller.signal,
                headers: { 'X-CSRF-TOKEN': config.token, Accept: 'application/json', 'Content-Type': 'application/json' },
            })
            if ([401, 403, 419].includes(response.status)) {
                if (!this.rechecking) this.pending = null
                this.error = 'Akses berakhir. Masuk kembali dan cek riwayat transaksi sebelum mengulang.'
            } else if (response.status === 422) {
                const result = await response.json()
                this.error = Object.values(result.errors || {}).flat()[0] || result.message || 'Periksa kembali rincian pembayaran.'
                this.pending = null
            } else {
                if (!response.ok) throw new Error()
                const result = await response.json()
                if (!result.receipt) throw new Error()
                try { sessionStorage.removeItem(this.storageKey) } catch {}
                window.location.replace(new URL(result.receipt, location.href).pathname)
                return
            }
        } catch {
            this.error = 'Status belum diketahui. Coba lagi dengan pesanan ini atau periksa riwayat transaksi. Jangan terima pembayaran kedua.'
        } finally {
            clearTimeout(timeout)
        }
        this.persist()
        this.busy = false
    },
})
