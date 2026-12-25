# Pengujian DIKABARI POS

Gunakan [instalasi lokal](../README.md) dengan dependensi pengembangan, kunci khusus lokal dan server Vite dihentikan. Jalankan perintah dari akar repositori. Gunakan shell bersih tanpa variabel database, URL atau cache dari lingkungan lain. Jangan mengarahkan tes ke database kerja.

## Menjalankan rangkaian tes

```sh
composer validate --strict
composer check-platform-reqs
php artisan config:clear
npm run build
php artisan test
vendor/bin/pint --test
```

[Konfigurasi PHPUnit](../phpunit.xml) memilih suite Feature, SQLite `:memory:`, serta sesi, email dan cache dalam memori. [Kelas dasar](../tests/TestCase.php) menonaktifkan Vite. Tes konkurensi membuat berkas SQLite WAL terpisah dan menjalankan dua proses PHP. Tes PHP tidak membutuhkan seeder pada database kerja. Untuk mengulang satu kelas, gunakan misalnya `php artisan test --filter=RepairPaymentsTest`.

Jika Chromium sudah tersedia, gunakan `export CHROMIUM_PATH=/usr/bin/chromium` dengan lokasi biner yang benar. Alternatifnya, tanpa variabel itu, pasang peramban dengan `npx playwright install --with-deps --only-shell chromium`. Pemasangan dependensi sistem di Linux dapat memerlukan akses administrator.

```sh
npm run test:browser
npm run test:repairs
npm run test:pwa
npm run test:drafts
composer audit --locked
npm audit --audit-level=high
```

Kedua [skrip npm](../package.json) menjalankan aplikasi pada port loopback sementara, memakai SQLite, kunci, cache dan penyimpanan terpisah, lalu menutup server dan membersihkan data. Keduanya memerlukan build Vite. Skrip pertama mengisi data contoh lokal. Skrip servis mendaftarkan usaha baru dari UI.

## Cakupan dan pemilihan tes

Semua kelas berikut berada di [tests/Feature](../tests/Feature). Untuk perubahan akses, uji pengguna yang berhak, peran yang salah, toko berbeda serta langganan tidak aktif. Untuk transaksi, uji pengiriman ulang, kegagalan di tengah operasi dan saldo akhir.

| Area | Kelas PHPUnit | Hal yang diperiksa |
| --- | --- | --- |
| Akun dan platform | `AccountTest`, `PublicTest` | Pendaftaran, login, pembatasan percobaan, sesi, reset, logo, kasir, pemisahan host, harga, langganan, halaman publik dan kesehatan database. |
| Isolasi | `IntegrityTest` | Kunci asing lintas usaha, seeder lokal dan header keamanan. |
| Katalog dan stok | `CatalogTest`, `ServiceCatalogTest` | Opsi, gambar privat, pengarsipan, stok usang, jasa dengan harga yang dapat disesuaikan dan suku cadang. |
| Penjualan dan sif | `SalesTest`, `ConcurrencyTest` | Harga server, pembayaran, diskon, QRIS manual, struk historis, koreksi, stok dan saldo sif. Dua [proses PHP](../tests/checkout-worker.php) menguji pengulangan transaksi dan perebutan unit terakhir. |
| Laporan | `ReportTest` | Periode WIB, pembulatan, laba kotor, koreksi berdasarkan tanggal penjualan, isolasi dan pencegahan formula CSV. |
| Toko servis | `RepairSettingsTest`, `RepairIntakeTest` | Aktivasi, slug, teknisi, isian khusus, penerimaan berulang, riwayat pelanggan, foto dan batas antartoko. |
| Progres dan pelanggan | `RepairWorkflowTest`, `TrackingTest` | Transisi, revisi penawaran, garansi, visibilitas data, pembatasan pencarian, pemisahan tautan, kedaluwarsa dan keputusan sekali pakai. |
| Keuangan servis | `RepairPaymentsTest` | Uang muka lintas sif, kombinasi metode, nilai lunas, stok, pengembalian dan kegagalan atomik. |

- [Playwright kasir](../tests/browser.mjs) menguji lebar 390, 768 dan 1.366 piksel. Kasir memilih varian dan tambahan, memberi diskon, menerima tunai atau QRIS, lalu memeriksa struk dengan emulasi cetak. Pemilik masuk dalam sesi berbeda, menghitung perpanjangan melalui Livewire dan mengembalikan dana. Skrip memeriksa lebar halaman, galat peramban, foto privat dan isi cache PWA. Simulasi luring mengirim peristiwa `offline` dan `online` untuk menguji tombol bayar.
- Tes kasir juga memeriksa tema, pemindaian di antara 500 produk tambahan, perubahan harga, pemulihan draf, penolakan diskon, QR fiktif yang dapat dibaca, dan respons pembayaran hilang diikuti muat ulang.
- [PWA](../tests/pwa.mjs) menguji manifest, simulasi pemasangan dan pembaruan, server terputus dan navigasi offline. [Penyimpanan](../tests/draft-store.mjs) menguji enkripsi draf, konflik revisi, pemulihan dan pemisahan cakupan.
- [Playwright servis](../tests/repair-browser.mjs) memakai sesi toko dan pelanggan pada lebar 390 dan 1.366 piksel. Skrip memeriksa QR hasil render dengan `jsQR`, membandingkan pencarian manual dengan tautan pelacakan, lalu menguji persetujuan, pembayaran dan serah terima. Untuk tiket Rp350.000, uang muka Rp100.000 menyisakan Rp250.000. Skrip memeriksa garansi, sisa empat suku cadang dan saldo sif Rp400.000 termasuk modal awal Rp50.000.

## Kontainer dan CI

Dengan Docker, BuildKit dan OpenSSL, jalankan pada checkout yang hendak diuji.

```sh
docker build -t dikabari:uji .
scripts/verify-image.sh dikabari:uji
```

[Skrip verifikasi](../scripts/verify-image.sh) memakai kontainer sementara tanpa jaringan eksternal, port publik atau volume kerja. Skrip memeriksa PHP 8.6 dengan patch minimal 8.6.1, ekstensi mbstring, pengguna non-root, izin berkas, aset, migrasi, WAL, HTTP, pencadangan dan pemulihan contoh unggahan. Penolakan cadangan saat aplikasi aktif serta penolakan impor ke volume terisi memang diuji. Periksa kode keluar akhir.

[GitHub Actions](../.github/workflows/ci.yml) menjalankan satu job Ubuntu pada push dan pull request, dengan PHP seri 8.6, Node.js 24 dan batas 15 menit. Runner menerima pembaruan patch mulai 8.6.1. Job memeriksa versi PHP dan validitas lockfile, memasang dependensi terkunci, memeriksa persyaratan platform, membuat build, menjalankan PHPUnit, Pint, kedua skrip peramban dan audit, memvalidasi Compose staging dan Caddyfile, lalu membangun dan memeriksa image. Runner memilih Chrome, Chromium atau Headless Shell. CI tidak menerbitkan image atau melakukan deployment. Periksa juga tautan Markdown saat mengubah dokumentasi.

## Diagnosis dan bukti

- Foto demo 404 dapat terjadi jika Artisan dan server menggunakan `LARAVEL_STORAGE_PATH` berbeda. Kedua skrip menetapkan `variables_order=EGPCS` agar PHP menerima direktori yang sama. Pertahankan foto privat tanpa `storage:link`.
- Bila tes gagal, catat revisi, kelas atau langkah, ukuran layar dan status HTTP. Jangan membagikan HTML, kredensial, URL reset, token servis atau log mentah. Bila registri audit tidak terjangkau, catat audit sebagai belum selesai dan periksa hasil untuk SHA yang sama di [Actions](https://github.com/garulangit/pos-dikabari/actions).
- Bukti lama terikat pada revisinya. [Catatan saat modul servis ditambahkan](https://github.com/garulangit/pos-dikabari/blob/2af8973f4d47e5fdab86a93829e29bd1e60b1c0e/docs/TESTING.md) mencatat 71 tes PHP dengan 1.227 asersi dan latihan migrasi pada salinan data lokal. CI membuat database baru. Ulangi latihan migrasi pada salinan terisolasi sesuai [panduan database](DATABASE.md) sebelum memperbarui instalasi yang berisi transaksi.
- Pengiriman SMTP dan WhatsApp, gangguan jaringan nyata, printer dan pemindai fisik, instalasi PWA, TLS publik, pemulihan eksternal serta kapasitas mesin memerlukan [pemeriksaan staging](STAGING-HANDOFF.md). Hasilnya belum dibuktikan oleh rangkaian otomatis.
