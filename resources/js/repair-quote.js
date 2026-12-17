document.addEventListener('alpine:init', () => {
    window.Alpine.data('repairQuote', (products, previous) => ({
        products: Object.fromEntries(products.map(p => [p.id, p])),
        rows: [],
        key: 0,
        init() {
            for (const item of previous) {
                const product = this.products[item.product_id]
                if (!product) continue
                this.rows.push({
                    key: ++this.key,
                    product: String(product.id),
                    quantity: item.quantity,
                    price: product.flexible ? item.price : product.price,
                })
            }
            if (!this.rows.length) this.add()
        },
        add() {
            if (this.rows.length < 50) {
                this.rows.push({key: ++this.key, product: '', quantity: 1, price: ''})
            }
        },
        select(row, value) {
            row.product = value
            row.price = this.products[value]?.price ?? ''
        },
        get total() {
            return this.rows.reduce((sum, row) => sum + Number(row.price) * Number(row.quantity), 0)
        },
    }))
})
