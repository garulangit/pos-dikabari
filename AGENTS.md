# Panduan kerja DIKABARI POS

Gunakan panduan ini untuk manusia dan agen apa pun yang bekerja di repositori ini. DIKABARI POS adalah aplikasi web multiusaha. Katalog produk, jasa dan suku cadang dipakai bersama oleh kasir dan modul servis opsional **di dalam satu usaha**. Laporan keuangan, data pelanggan dan izin selalu mengikuti usaha dan peran.

## Mulai dari kondisi aktual

1. Di akar proyek jalankan `git status --short --branch` dan `git log -1 --oneline`. Periksa perubahan lokal dan instruksi tugas. Pertahankan pekerjaan orang lain, gunakan checkout cloud yang sudah terisolasi, dan jangan buat worktree kecuali diminta. Pastikan cabang tujuan benar sebelum menulis atau mengirim perubahan.
2. Baca [konteks](docs/PROJECT_CONTEXT.md) dan [batas akses](docs/SECURITY.md). Ikuti [instalasi awal](README.md#instalasi-lokal) atau [panduan checkout yang sudah siap](docs/PENGEMBANGAN.md). Gunakan PHP 8.6.1 64-bit, Composer 2, Node.js 24 dan SQLite lokal. Pakai lockfile yang ada.
3. Telusuri [rute web](routes/web.php) → middleware → pengendali → layanan dan model → tampilan → [tes](tests/Feature). Jalankan `php artisan route:list --except-vendor -v`. Kode pada revisi yang dikerjakan, migrasi berurutan, tes yang dijalankan dan konfigurasi efektif menentukan perilaku. Bila dokumentasi berbeda, periksa sebabnya dan catat bagian yang belum terverifikasi.
4. Jangan mengubah fitur yang sudah berjalan tanpa alasan yang jelas. Batasi perubahan pada tujuan tugas. Untuk bug, reproduksi dengan tes sebelum memperbaiki. Untuk tugas dokumentasi, jangan menyelaraskan aplikasi atau skema dengan tulisan yang usang.

## Titik masuk per tugas

| Tugas | Mulai dari | Tes terarah |
| --- | --- | --- |
| Beranda, legal, sesi, akun, akses platform dan tarif | [web](routes/web.php), [accounts](routes/accounts.php), [Access](app/Http/Middleware/Access.php), [Livewire](app/Livewire/RenewalEstimate.php) | `PublicTest`, `AccountTest` |
| Katalog dan stok | [catalog](routes/catalog.php), [foto](app/Services/MerchantImage.php), [model produk](app/Models/Product.php) | `CatalogTest`, `ServiceCatalogTest` |
| Penjualan, pembatalan, struk dan sif | [sales](routes/sales.php), [keranjang](resources/js/pos.js), [Sales](app/Services/Sales.php) | `SalesTest`, `ConcurrencyTest` |
| Dasbor, laporan dan CSV | [reports](routes/reports.php), [ReportController](app/Http/Controllers/ReportController.php) | `ReportTest` |
| Aktivasi, teknisi, pelanggan dan penerimaan | [repair-settings](routes/repair-settings.php), [repair-intake](routes/repair-intake.php) | `RepairSettingsTest`, `RepairIntakeTest` |
| Tiket, portal dan penawaran | [repairs](routes/repairs.php), [RepairWorkflow](app/Services/RepairWorkflow.php), [tracking](routes/tracking.php) | `RepairWorkflowTest`, `TrackingTest` |
| Uang muka, pelunasan dan pengembalian | [repair-payments](routes/repair-payments.php), [RepairPayments](app/Services/RepairPayments.php) | `RepairPaymentsTest`, `SalesTest` |
| Integritas lintas usaha dan migrasi | [migrasi](database/migrations), [model](app/Models), [skema](docs/DATABASE.md) | `IntegrityTest`, `ConcurrencyTest` |

Lihat [peta implementasi](docs/ARCHITECTURE.md#peta-implementasi) untuk pengendali dan [katalog visual](docs/FEATURES.md) untuk alur petugas dan pelanggan.

## Aturan yang harus tetap berlaku

- **Otorisasi di server.** Batasi kueri dengan relasi usaha atau `forMerchant($id)`. Scope ini eksplisit. Ambil usaha dari akun, validasi toko terpisah di portal publik. Periksa aksi Livewire, URL foto, ekspor dan AJAX. Uji akun nonaktif, peran salah, toko lain dan sesi lama. Jangan mengandalkan menu tersembunyi.
- **Peran.** Kasir hanya melihat penjualan dan sif sendiri, tanpa modal atau laporan pemilik. Saat servis aktif, pemilik dan kasir menangani tiket dan pelanggan toko. Superadmin mengatur platform tanpa akses operasional toko. Teknisi adalah data penugasan.
- **Nilai transaksi.** Rupiah integer. Validasi ulang harga dan opsi di server, termasuk izin harga jasa fleksibel. Pertahankan idempotensi, nilai historis transaksi dan operasi atomik untuk pembayaran, mutasi dan audit. QRIS dikonfirmasi manual dan tidak menambah kas. Jangan menulis ulang saldo sif tertutup.
- **Servis.** Ikuti [aturan tiket](docs/ARCHITECTURE.md#tiket-servis). Bedakan pencarian manual, tautan pelacakan dan persetujuan. Penawaran baru memerlukan keputusan baru. Uang muka dicatat pada sif penerima. Pelunasan membentuk penjualan dan mutasi stok sekali. Penyerahan memulai garansi bila ada.
- **Data.** Jaga berkas privat dan nama yang dibuat server. Jangan komit atau salin ke laporan isi `.env`, kunci, kata sandi, token, QR privat, log mentah, database atau data pelanggan. Gunakan data fiktif. Jangan jalankan `migrate:fresh`, hapus volume, atau ganti `APP_KEY` pada instalasi yang menyimpan data. Migrasi perlu rencana cadangan dan pemulihan.
- **Kode dan UI.** Ikuti [.editorconfig](.editorconfig) dan Pint. Pertahankan pola Laravel, Blade, Livewire, Alpine dan Tailwind yang ada. Gunakan bahasa Indonesia, WIB, `DD/MM/YYYY`, waktu 24 jam dan `rp()`. Uji sentuhan, cetak, responsif dan koneksi putus sesuai [sistem desain](docs/DESIGN_SYSTEM.md).

## Verifikasi dan serah terima

Untuk perubahan aplikasi, hentikan server Vite lokal, gunakan database tes terisolasi dan jalankan dari akar proyek.

```sh
npm run build
php artisan test
vendor/bin/pint --test
npm run test:browser
npm run test:repairs
```

Jika menggunakan Chromium sistem, tetapkan `CHROMIUM_PATH` ke lokasi biner sebelum kedua tes peramban. Lihat [cakupan tes dan CI](docs/TESTING.md). Untuk dokumen periksa tautan, perintah, gambar, data sensitif dan status rilis sesuai [alur kontribusi](CONTRIBUTING.md). Tinjau `git diff`, `git diff --cached` dan `git diff --cached --check`.

Laporkan lingkup, bukti, tes yang belum dijalankan, dampak migrasi dan risiko. Lihat [batasan dan keputusan pemilik](docs/ROADMAP.md). Pengiriman kode dan deployment adalah tindakan terpisah. Untuk staging ikuti [prosedur deployment](docs/DEPLOYMENT.md) dan [serah terima](docs/STAGING-HANDOFF.md). Jangan melakukan force push, mengubah DNS atau merilis ke produksi tanpa otorisasi.
