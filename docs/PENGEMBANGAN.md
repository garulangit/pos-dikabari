# Mengembangkan DIKABARI POS

Gunakan [README](../README.md) untuk instalasi pertama dari repositori privat [garulangit/pos-dikabari](https://github.com/garulangit/pos-dikabari). Panduan ini membantu Anda menemukan bagian kode yang perlu diubah, menguji perilakunya dan menyelesaikan masalah lokal. Baca [panduan kerja](../AGENTS.md) dan [alur kontribusi](../CONTRIBUTING.md) sebelum membuat perubahan.

## Menjalankan kembali checkout yang sudah siap

Buka terminal di akar repositori. Khusus mesin cloud yang menyediakan berkas aktivasi PHP dan Composer, jalankan `source /workspace/runtime/env` lebih dahulu.

```sh
git status --short --branch
php --version
composer --version
node --version
```

Gunakan PHP 8.6.1 64-bit, Composer 2 dan Node.js 24. Pastikan PHP CLI dan Composer menggunakan versi PHP yang sama. Bandingkan versi dan ekstensi dengan [konfigurasi CI](../.github/workflows/ci.yml). Pertahankan `.env` serta `APP_KEY` yang sudah ada. Jika dependensi berubah, gunakan `composer install` untuk `composer.lock` dan `npm ci` untuk `package-lock.json`. Pastikan konfigurasi menunjuk database lokal sebelum memeriksa status migrasi.

```sh
composer check-platform-reqs
php artisan --version
php artisan migrate:status
```

Bila ada migrasi tertunda, periksa isinya, cadangkan data yang perlu dipertahankan, lalu jalankan `php artisan migrate`.

```sh
npm run build
php artisan serve --host=127.0.0.1 --port=3000 --no-reload
```

Dari terminal kedua, periksa kesehatan aplikasi dan akses database.

```sh
curl -fsS -H 'Accept: application/json' http://127.0.0.1:3000/up
```

Respons yang diharapkan adalah HTTP 200 dengan `{"status":"up"}`. Buka alamat server lokal di peramban untuk menguji halaman. Gunakan `/register` untuk membuat usaha baru atau `/login` untuk akun yang sudah ada. Jika mengubah antarmuka, jalankan `npm run dev` di terminal kedua agar Vite memuat ulang aset. Hentikan Vite dan ulangi `npm run build` sebelum tes peramban.

## Peta tugas dan kode

Mulailah dari [routes/web.php](../routes/web.php) untuk melihat kelompok rute. Gunakan `php artisan route:list --path=sales -v` untuk melihat metode HTTP, pengendali dan middleware sebuah fitur. Ganti `sales` dengan jalur yang ingin ditelusuri.

| Tugas | Titik masuk kode | Tes yang terkait |
| --- | --- | --- |
| Ubah halaman publik, navigasi atau gaya | [Beranda](../resources/views/home.blade.php), [layout](../resources/views/components/layout.blade.php), [CSS](../resources/css/app.css), [terjemahan](../lang/id) | `PublicTest`, tes peramban |
| Tinjau login, sesi atau akses lintas usaha | [Rute akun](../routes/accounts.php), [Access](../app/Http/Middleware/Access.php), [WebPolicy](../app/Http/Middleware/WebPolicy.php), [AccountSecurity](../app/Services/AccountSecurity.php) | `AccountTest`, `IntegrityTest` |
| Ubah langganan atau pengaturan harga | [AdminController](../app/Http/Controllers/AdminController.php), [Merchant](../app/Models/Merchant.php), [estimasi Livewire](../app/Livewire/RenewalEstimate.php) | `AccountTest`, `PublicTest`, tes peramban |
| Ubah produk, foto atau stok | [Rute katalog](../routes/catalog.php), [ProductController](../app/Http/Controllers/ProductController.php), [InventoryController](../app/Http/Controllers/InventoryController.php), [MerchantImage](../app/Services/MerchantImage.php) | `CatalogTest`, `SalesTest` |
| Ubah keranjang, pembayaran, struk atau sif | [Keranjang](../resources/js/pos.js), [rute penjualan](../routes/sales.php), [layanan Sales](../app/Services/Sales.php), [tampilan penjualan](../resources/views/sales) | `SalesTest`, `ConcurrencyTest`, tes peramban |
| Periksa omzet, harga pokok penjualan (HPP), laba atau CSV | [Rute laporan](../routes/reports.php), [ReportController](../app/Http/Controllers/ReportController.php), [tampilan laporan](../resources/views/reports) | `ReportTest`, `SalesTest` |
| Ubah jenis item atau harga jasa fleksibel | [Product](../app/Models/Product.php), [ProductController](../app/Http/Controllers/ProductController.php), [Sales](../app/Services/Sales.php) | `ServiceCatalogTest`, `SalesTest` |
| Aktifkan servis, atur teknisi dan terima barang | [Pengaturan](../routes/repair-settings.php), [penerimaan](../routes/repair-intake.php), [tampilan](../resources/views/repairs) | `RepairSettingsTest`, `RepairIntakeTest` |
| Ubah progres, penawaran atau pelacakan | [Alur kerja](../app/Services/RepairWorkflow.php), [editor penawaran](../resources/js/repair-quote.js), [portal](../app/Http/Controllers/TrackingController.php) | `RepairWorkflowTest`, `TrackingTest`, tes peramban servis |
| Telusuri uang muka dan pelunasan | [Rute pembayaran](../routes/repair-payments.php), [RepairPayments](../app/Services/RepairPayments.php), [Sales](../app/Services/Sales.php) | `RepairPaymentsTest`, `ReportTest`, tes peramban servis |
| Ubah struktur database | [Migrasi](../database/migrations), [model](../app/Models), [konfigurasi database](../config/database.php) | `IntegrityTest`, `ConcurrencyTest`, seluruh tes fitur |
| Ubah cache atau pemasangan PWA | [Manifest](../public/manifest.webmanifest), [service worker](../public/sw.js), [inisialisasi aplikasi](../resources/js/app.js) | [Tes peramban](../tests/browser.mjs) |

## Contoh menelusuri selisih kas

Misalkan laporan omzet naik Rp25.000 setelah pembayaran QRIS, sementara uang di laci tidak berubah. Perilaku itu benar. Untuk memeriksa kasus yang berbeda, telusuri urutan berikut.

1. Baca [SaleController](../app/Http/Controllers/SaleController.php) untuk melihat validasi permintaan. Pada pembayaran QRIS, periksa bahwa kasir sudah mengonfirmasi penerimaan dana.
2. Periksa `Sales::checkout()` untuk harga per item, diskon, total dan metode pembayaran yang tersimpan. Jangan menghitung ulang transaksi lama dengan harga katalog terbaru.
3. Baca `Sales::drawer()` dan `Sales::close()`. Sif menghitung arus uang tunai. Pengembalian tunai mengurangi saldo sif saat dana dikembalikan, termasuk untuk penjualan dari sif sebelumnya.
4. Bandingkan dengan `ReportController`. Laporan mengoreksi omzet dan HPP pada tanggal penjualan awal. Lihat [aturan pelaporan dan kas](ARCHITECTURE.md#pelaporan-dan-kas).
5. Jalankan tes terarah dan pastikan ada kasus yang benar-benar dieksekusi.

```sh
php artisan test --filter='SalesTest|ReportTest|ConcurrencyTest'
```

Tes fitur memakai SQLite di memori melalui [phpunit.xml](../phpunit.xml). Tes konkurensi membuat berkas SQLite sementara dengan WAL dan dua proses PHP. Tes peramban membuat server, database dan penyimpanan sementara sendiri. Data contoh tidak harus tersedia di database kerja.

## Contoh menelusuri tiket servis

Bila uang muka tunai sudah diterima tetapi belum muncul sebagai omzet, periksa sif penerima dan baris uang muka. Pendapatan penjualan baru tercatat saat pelunasan. Cocokkan ID penjualan, nilai uang muka, bagian tunai dan mutasi stok menggunakan data fiktif. Periksa [alur tiket](ARCHITECTURE.md#tiket-servis), [skema](DATABASE.md) dan [contoh visual](FEATURES.md#pelunasan-dan-garansi).

```sh
php artisan route:list --path=servis -v
php artisan route:list --path=cek -v
php artisan test --filter='Repair|TrackingTest|ServiceCatalogTest'
npm run test:repairs
```

Uji dua sesi terpisah untuk toko dan pelanggan. Setelah penawaran diganti, pastikan tautan sebelumnya ditolak. Jangan memasukkan URL penawaran atau QR asli ke laporan bug.

## Diagnosis lokal

| Gejala | Langkah pemeriksaan |
| --- | --- |
| Perintah PHP atau ekstensi tidak ditemukan | Periksa `php --version`, `php -m` dan `composer check-platform-reqs`. Pastikan PHP CLI memakai ekstensi SQLite dan GD yang sama dengan aplikasi. |
| Laravel masih membaca konfigurasi lama | Jalankan `php artisan config:clear` di checkout lokal dan mulai ulang server. Periksa bahwa variabel shell tidak menimpa konfigurasi lokal. |
| Gagal membuka database atau `/up` mengembalikan HTTP 500 | Periksa lokasi database, izin tulis direktori dan `php artisan migrate:status`. Pemeriksaan kesehatan membaca pengaturan platform dan tabel mutasi stok. |
| SQLite melaporkan database terkunci | Periksa proses lain yang masih menulis dan durasi transaksi. Pertahankan berkas WAL dan SHM. Gunakan disk lokal dengan penguncian berkas yang berfungsi. |
| Tampilan tanpa gaya atau manifest Vite tidak ada | Pasang dependensi PHP sebelum build karena JavaScript menggunakan Livewire dari direktori `vendor`. Jalankan `npm ci` dan `npm run build`. Pastikan tidak ada server Vite lama yang masih dirujuk. |
| Kasir diarahkan ke pengaturan atau tidak dapat berjualan | Periksa status akun, masa aktif usaha dan sif milik pengguna yang masuk. Status kedaluwarsa atau penangguhan membatasi akses operasional. |
| Akun demo tidak muncul | Seeder hanya berjalan di lingkungan `local` tanpa usaha atau pengguna. Gunakan database pengembangan kosong yang terpisah jika perlu membuat ulang data contoh. |
| Playwright tidak menemukan Chromium | Jalankan `npx playwright install chromium` atau tetapkan `export CHROMIUM_PATH=/usr/bin/chromium` sebelum kedua tes peramban bila biner tersedia di situ. |

## Menyiapkan perubahan untuk ditinjau

Ikuti [panduan pengujian](TESTING.md) dan [alur CI](../.github/workflows/ci.yml). Periksa `git diff --check`, `git diff --stat` dan `git status --short`. Untuk perubahan yang sudah disiapkan, gunakan `git diff --cached --check` dan baca `git diff --cached`. Periksa gambar secara visual agar data pelanggan dan rahasia tidak ikut tersimpan.

Jelaskan masalah yang diatasi, cara mereproduksi, tes yang dijalankan dan dampak migrasi bila ada. Untuk pekerjaan operasional, gunakan [panduan deployment](DEPLOYMENT.md), [prosedur pemulihan](BACKUP-RESTORE.md) dan [daftar pemeriksaan Muse](STAGING-HANDOFF.md). Staging dan produksi memakai database, rahasia dan volume terpisah. Produksi memerlukan persetujuan eksplisit pemilik.
