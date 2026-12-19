# Arsitektur DIKABARI POS

DIKABARI POS adalah satu aplikasi Laravel 13 untuk banyak usaha. Setiap toko menggunakan katalog yang sama untuk penjualan langsung dan penawaran servis. Tiket servis memiliki alur tersendiri. Keduanya memakai layanan penjualan yang sama saat pembayaran akhir agar stok, struk, laporan dan kas tetap konsisten.

[Peta proyek](PROJECT_CONTEXT.md) · [Katalog fitur](FEATURES.md) · [Skema dan penyimpanan](DATABASE.md) · [Hak akses](SECURITY.md)

## Alur permintaan

1. Pada [Docker Compose](../compose.yaml), [Caddy](../Caddyfile) menerima HTTPS dan meneruskan permintaan ke Apache di jaringan internal. Di lingkungan lokal, pengembang bisa menjalankan Laravel langsung. [Composer](../composer.json) mensyaratkan PHP `^8.6.1` (mulai 8.6.1 hingga sebelum 9.0), GD, PDO SQLite dan XMLWriter.
2. [Bootstrap](../bootstrap/app.php) memuat [rute web](../routes/web.php). `WebPolicy` membatasi host. Rute privat menggunakan sesi, lalu `Access` membatasi peran dan status usaha. `RepairsEnabled` membatasi operasi tiket. Portal pelanggan memvalidasi toko sendiri. Lihat [batas akses](SECURITY.md#batas-akses).
3. [Controller](../app/Http/Controllers) memvalidasi input dan membatasi kueri. [Model Eloquent](../app/Models) mewakili data. [Layanan](../app/Services) menangani alur lintas tabel. `DB::transaction` menyatukan perubahan bisnis dan audit. [Blade](../resources/views) merender HTML.
4. [Vite](../vite.config.js) membangun CSS Tailwind dan [JavaScript](../resources/js/app.js). Livewire 4 memasok Alpine serta menghitung estimasi langganan. Peramban mengelola keranjang dan formulir penawaran. Server menghitung kembali nilai akhirnya. Konfigurasi bawaan menggunakan antrean sinkron, cache dan sesi berbasis berkas.

## Peta implementasi

| Area dan rute | Sumber perilaku |
| --- | --- |
| Publik, `/`, `/privasi`, `/ketentuan` | [web.php](../routes/web.php), [WebPolicy](../app/Http/Middleware/WebPolicy.php) |
| Akun, `/settings`, `/admin` | [accounts.php](../routes/accounts.php), [AuthController](../app/Http/Controllers/AuthController.php), [SettingsController](../app/Http/Controllers/SettingsController.php), [AdminController](../app/Http/Controllers/AdminController.php) |
| Barang, jasa, suku cadang dan persediaan | [catalog.php](../routes/catalog.php), [ProductController](../app/Http/Controllers/ProductController.php), [InventoryController](../app/Http/Controllers/InventoryController.php) |
| `/pos`, `/sales`, `/shifts` | [sales.php](../routes/sales.php), [SaleController](../app/Http/Controllers/SaleController.php), [ShiftController](../app/Http/Controllers/ShiftController.php), [Sales](../app/Services/Sales.php) |
| `/dashboard`, `/reports`, `/reports/export` | [reports.php](../routes/reports.php), [ReportController](../app/Http/Controllers/ReportController.php) |
| Pengaturan, pelanggan dan penerimaan servis | [repair-settings.php](../routes/repair-settings.php), [repair-intake.php](../routes/repair-intake.php), [RepairSettingsController](../app/Http/Controllers/RepairSettingsController.php), [RepairIntakeController](../app/Http/Controllers/RepairIntakeController.php) |
| `/servis`, progres, penawaran dan nota QR | [repairs.php](../routes/repairs.php), [RepairController](../app/Http/Controllers/RepairController.php), [RepairWorkflow](../app/Services/RepairWorkflow.php), [repair-quote.js](../resources/js/repair-quote.js) |
| Uang muka, pengembalian dan pelunasan | [repair-payments.php](../routes/repair-payments.php), [RepairPaymentController](../app/Http/Controllers/RepairPaymentController.php), [RepairPayments](../app/Services/RepairPayments.php) |
| Pelacakan dan keputusan pelanggan | [tracking.php](../routes/tracking.php), [TrackingController](../app/Http/Controllers/TrackingController.php), [tampilan portal](../resources/views/tracking) |

## Antarmuka HTTP

Jalankan `php artisan route:list` dari akar proyek untuk melihat metode, jalur dan rute paket yang terpasang. Tidak ada API REST publik berversi atau autentikasi API terpisah yang didaftarkan aplikasi. Formulir web, Livewire dan permintaan JSON kasir memakai sesi peramban serta perlindungan CSRF.

- [pos.js](../resources/js/pos.js) mengirim `POST /sales` dengan JSON, `Accept: application/json` dan `X-CSRF-TOKEN`. Isian utama mencakup UUID `idempotency_key`, `shift_id`, `order_type`, `discount`, `payment_method` dan 1–100 baris `items`. Setiap baris membawa ID produk, `catalog_key`, jumlah 1–999 dan daftar `modifiers` yang dapat kosong. Lihat `SaleController::store` untuk opsi dan validasi angka integer ketat pada JSON.
- Respons sukses memuat `receipt` berupa URL struk privat. Kesalahan validasi 422 mengizinkan perbaikan input. Pada 401, 403 atau 419, pengguna perlu memeriksa akses dan riwayat. Sebelum pengiriman, [penyimpanan draf](../resources/js/draft-store.js) menyimpan isi permintaan terenkripsi di IndexedDB. Jika respons hilang, gunakan `GET /sales/status/{key}` untuk mencari struk milik akun tersebut. Percobaan ulang memakai isi dan kunci yang sama. Periksa riwayat sebelum menerima pembayaran lagi.
- `GET /reports/export` mengalirkan CSV. Halaman pelanggan di `/cek/{slug}` menghasilkan HTML. Keputusan atas penawaran hanya dikirim melalui POST. Lihat [pelacakan pelanggan](SECURITY.md#pelacakan-pelanggan).
- `GET /up` adalah pemeriksaan kesehatan Laravel. [AppServiceProvider](../app/Providers/AppServiceProvider.php) memeriksa baris platform 1 dan kemampuan membaca tabel mutasi stok. Uji pembayaran, skema servis, berkas privat dan SMTP secara terpisah.
- [Manifest](../public/manifest.webmanifest) dan [service worker](../public/sw.js) mendukung pemasangan PWA. Saat memakai build produksi, peramban mendaftarkan service worker yang menyimpan hingga 40 aset CSS, JS dan WOFF2 dari `/build/assets/` pada origin yang sama. [Modul PWA](../resources/js/pwa.js) memeriksa respons JSON dari `/up`. Tidak ada antrean penjualan offline. Finalisasi memerlukan koneksi.

## Data bersama

Kueri data usaha wajib melalui relasi usaha atau `forMerchant($id)` secara eksplisit. Identitas usaha berasal dari akun terautentikasi atau dari validasi toko pada portal publik. [Skema SQLite](DATABASE.md) juga membatasi referensi antarbaris transaksi dengan kunci asing gabungan. Pembatasan kasir atas struk dan sif tetap perlu diterapkan di kode.

## Penjualan dan stok

1. Saat sif pengguna terbuka, kasir menerima data jual tanpa modal. `Sales::catalogKey` merangkum nama, harga, opsi, jenis item, izin harga fleksibel dan pelacakan stok. Jumlah stok diperiksa tersendiri.
2. `Sales::checkout` memeriksa ulang akun, peran, versi sesi dan status toko di dalam transaksi. Kunci yang sama dalam satu usaha hanya menerima pengulangan oleh pengguna yang sama dengan sidik permintaan yang sama. Pengulangan tersebut mengembalikan penjualan sebelumnya.
3. Untuk penjualan baru, server memeriksa sif sendiri serta mengambil item aktif, tersedia dan belum diarsipkan. Harga satuan adalah harga dasar ditambah varian dan tambahan yang sah. Hanya jasa berharga fleksibel dapat menerima harga dasar pengganti. Total setelah diskon rupiah harus Rp1–Rp999.999.999.999. QRIS bergantung pada konfirmasi manual petugas.
4. Nomor unik, nama kasir, baris penjualan, opsi, harga, modal, mutasi stok dan audit disimpan bersama. Varian dan tambahan berbagi modal serta stok produk. Barang dan suku cadang dapat dilacak stoknya. Jasa tidak punya stok. Jika `prevent_negative` aktif, kekurangan stok membatalkan seluruh transaksi.
5. Pemilik dengan sif sendiri yang terbuka dapat mencatat pembatalan atau pengembalian penuh satu kali setelah mengembalikan dana. `Sales::reverse` mempertahankan nilai dan sif asal serta mencatat pelaku, alasan, waktu dan sif koreksi. Stok dipulihkan berdasarkan pelacakan saat penjualan, termasuk untuk produk yang kemudian diarsipkan.

Di persediaan, `restock` menambah saldo dan `adjustment` menetapkan saldo hasil hitung. Keduanya memerlukan catatan dan nilai stok sebelumnya yang masih cocok. Penyuntingan informasi produk tidak menimpa saldo. Barang dengan saldo atau riwayat mutasi tidak dapat diubah menjadi jasa.

## Tiket servis

1. Pemilik mengaktifkan modul per usaha. Alamat pelacakan terkunci sejak tiket pertama. Penonaktifan memerlukan seluruh tiket mencapai status akhir. Teknisi adalah nama untuk penugasan. Pemilik dan kasir satu toko berbagi tiket dan pelanggan.
2. Penerimaan menormalisasi nomor WhatsApp Indonesia ke awalan `62`. UUID penerimaan, identitas petugas dan sidik isian termasuk isi foto mencegah tiket ganda. Perubahan pilihan cetak atau bagikan tidak membentuk tiket baru.
3. `RepairWorkflow` memeriksa ID kejadian terakhir sebagai revisi sebelum memperbarui progres atau penawaran. [RepairTicket::stageFor](../app/Models/RepairTicket.php) memetakan `received` ke tahap 1, `queued` ke 2, `ready` dan `completed` ke 4, serta sisanya ke 3. Portal menyembunyikan rangkaian tahap untuk `cancelled` dan `unrepairable`. Toko dapat mengganti empat label. [Panduan servis](SERVIS.md) menjelaskan urutan tindakan.
4. Penawaran menyimpan diagnosis dan hingga 50 item katalog berbeda tanpa varian atau tambahan. Nilainya minimal sebesar uang muka dan tidak mencadangkan stok. Revisi mengarsipkan rincian versi lama, mengganti token dan meminta keputusan baru. Persetujuan pelanggan mengembalikan tiket ke pemeriksaan sebelum perbaikan dapat dimulai.
5. Satu tiket dapat memiliki satu uang muka yang belum dikembalikan, termasuk sebelum penawaran dibuat. Pengembalian sebelum pelunasan dilakukan pemilik dari sif sendiri. Pembatalan atau penutupan sebagai tidak dapat diperbaiki mensyaratkan uang muka sudah dikembalikan.
6. Saat barang siap dan penawaran disetujui, `RepairPayments` memeriksa versi penawaran dan uang muka. Layanan ini membentuk keranjang dari rincian tersimpan tanpa diskon. `Sales::checkout` memvalidasi ulang harga, katalog dan stok. Pelunasan menghubungkan tiket, penjualan dan uang muka dalam satu transaksi meski sisanya nol.
7. Saat penyerahan setelah lunas, status **Selesai** mencatat waktu serah terima dan akhir garansi bila berlaku. Koreksi penuh lewat struk membatalkan tiket, mencatat pengembalian uang muka terkait, memulihkan stok terlacak dan menghapus tanggal akhir garansi.

## Pelaporan dan kas

Semua nilai uang disimpan sebagai integer rupiah. Waktu bisnis menggunakan `Asia/Jakarta`. [ReportController](../app/Http/Controllers/ReportController.php) memilih transaksi menurut tanggal penjualan asal. Minggu dimulai Senin. Rentang kustom mencakup kedua tanggal.

| Ukuran | Cara menghitung |
| --- | --- |
| Omzet | Jumlah total setelah diskon untuk penjualan berstatus `completed`. Servis diakui penuh pada pelunasan. |
| HPP dan laba kotor | Jumlah unit × modal historis tiap baris penjualan selesai. Laba kotor = omzet − HPP. Biaya operasi dan pajak tidak dihitung. |
| Rata-rata | Omzet dibagi jumlah penjualan selesai, dibulatkan ke rupiah terdekat. Nol jika belum ada penjualan selesai. |
| Saldo kas harapan | Uang awal + uang muka tunai + pelunasan tunai bersih − pengembalian tunai pada sif yang bersangkutan. Bagian pelunasan = total − uang muka. QRIS tidak masuk laci. |
| Selisih sif | Saldo aktual − saldo harapan. Penutupan ditolak jika saldo harapan berubah sejak halaman dibuka. |

Pengembalian atau pembatalan mengoreksi omzet dan HPP pada periode penjualan asal. CSV tetap memuat nilai awal, status dan waktu koreksi. Uang tunai keluar pada sif pengembalian tanpa menulis ulang saldo sif yang sudah ditutup. Jika metode uang muka dan pelunasan berbeda, masing-masing menerima bagian omzetnya pada tanggal penjualan. Gunakan jumlah transaksi keseluruhan untuk menghitung penjualan unik karena transaksi campuran dapat muncul di kedua kelompok metode.

## Siklus langganan

[Merchant::status](../app/Models/Merchant.php) memprioritaskan penangguhan. Jika tanggal akhir langganan tersedia, tanggal itu menentukan aktif atau kedaluwarsa. Jika kosong, tanggal akhir uji coba menentukan akses. [RenewalEstimate](../app/Livewire/RenewalEstimate.php) memperkirakan harga untuk 1–12 bulan tanpa memproses pembayaran. Superadmin memperpanjang masa aktif secara manual dari akhir masa yang masih berlaku atau dari saat ini jika telah berakhir. Bulan kalender ditambahkan tanpa melompat melewati akhir bulan. Perubahan harga dan durasi uji coba berlaku untuk estimasi dan pendaftaran berikutnya.
