<div class="no-print mt-5" data-pwa-install hidden>
    <button type="button" class="btn-secondary min-h-12 w-full" data-install-button>
        <x-icon name="download" class="size-5 text-emerald-700"/> Pasang aplikasi
    </button>
    <p class="mt-2 text-center text-xs leading-relaxed text-slate-600" role="status" data-install-status>
        Buka DIKABARI POS langsung dari layar utama.
    </p>
    <dialog class="card m-auto w-[min(90vw,24rem)] p-5 text-slate-900 backdrop:bg-slate-950/50" aria-labelledby="install-title">
        <h2 class="text-lg font-bold" id="install-title">Pasang DIKABARI POS</h2>
        <p class="mt-3 text-sm leading-relaxed text-slate-600" data-install-unavailable hidden>
            Pemasangan perlu koneksi HTTPS dan peramban yang mendukung aplikasi web.
        </p>
        <div class="mt-4 space-y-4" data-install-steps>
            <section data-install-apple>
                <h3 class="flex items-center gap-2 font-semibold"><x-icon name="share" class="size-4 text-emerald-700"/> iPhone dan iPad</h3>
                <p class="mt-1 text-sm leading-relaxed text-slate-600">
                    Buka halaman ini di Safari. Ketuk <strong>Bagikan</strong>, pilih <strong>Tambah ke Layar Utama</strong>, lalu <strong>Tambah</strong>.
                </p>
            </section>
            <section>
                <h3 class="flex items-center gap-2 font-semibold"><x-icon name="download" class="size-4 text-emerald-700"/> Android dan komputer</h3>
                <p class="mt-1 text-sm leading-relaxed text-slate-600">
                    Buka menu Chrome atau Edge dan pilih <strong>Instal aplikasi</strong> atau <strong>Tambahkan ke layar utama</strong>.
                    Jika pilihan itu tidak muncul, periksa apakah aplikasi sudah terpasang.
                </p>
            </section>
        </div>
        <p class="mt-4 border-t pt-3 text-sm text-slate-600">Pembayaran tetap memerlukan koneksi ke server.</p>
        <form method="dialog" class="mt-4"><button class="btn w-full" type="submit">Tutup</button></form>
    </dialog>
</div>
