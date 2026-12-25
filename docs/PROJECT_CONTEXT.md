# Konteks proyek

DIKABARI POS melayani pemilik usaha kecil dan petugas kasir. Penjualan langsung mencatat pembayaran saat itu juga. Servis memisahkan penerimaan barang dari pembayaran akhir, sehingga bengkel dapat memberi estimasi dan meminta persetujuan tanpa mencatat omzet lebih awal. [Katalog fitur](FEATURES.md) memperlihatkan kedua alur.

## Ruang lingkup dan versi

- [Kandidat 1.0.2](RELEASE-1.0.2.md) mengubah kasir, tema dan PWA di cabang fitur. Versi ini menambah kolom QRIS privat dan memerlukan HTTPS untuk menyimpan draf.
- Versi berjalan adalah **1.0.1** di `main` (digabungkan melalui PR #1 pada 18 Desember 2026, terpasang di staging; produksi belum dirilis). Riwayatnya: modul servis, kenaikan PHP minimum ke 8.6.1, lalu perbaikan pendaftaran/transaksi 1.0.1 — semuanya sudah menjadi bagian `main`, cabang-cabang pengerjaannya sudah dihapus.
- Untuk menilai instalasi nyata, cocokkan SHA dan `php artisan migrate:status`. Angka versi di [package.json](../package.json) dan [changelog](../CHANGELOG.md) sendiri tidak membuktikan adanya tag rilis atau deployment. Status berikutnya dicatat di [roadmap](ROADMAP.md).
- Lihat [panduan pengguna](PANDUAN-PENGGUNA.md) untuk transaksi harian dan [panduan servis](SERVIS.md) untuk tiket. Gambar menggunakan data simulasi. Seeder lokal hanya menyiapkan contoh Kedai Sore. Akun tambahan, toko dengan status berbeda dan tiket servis dibuat terpisah saat dokumentasi.

## Keputusan desain yang perlu dijaga

| Keputusan | Dampak pada implementasi |
| --- | --- |
| Satu aplikasi, banyak usaha | Pengguna operasional terikat ke satu `merchant_id`. Semua kueri, relasi, unggahan dan ekspor tunduk pada [batas akses](SECURITY.md). Superadmin mengelola langganan platform. |
| Satu katalog per usaha | Barang, jasa dan suku cadang dapat dijual langsung. Jasa tidak memakai stok. Katalog tetap tersedia saat modul tiket dinonaktifkan. |
| Tiket per toko | Pelanggan, teknisi dan label empat tahap disesuaikan oleh toko. Label publik merangkum status internal. Penawaran memerlukan izin pelanggan. Lihat [aturan transisi](ARCHITECTURE.md#tiket-servis). |
| Sif dan laporan menjawab pertanyaan berbeda | Sif merekam arus tunai, termasuk uang muka dan pengembalian. Penjualan final menentukan omzet dan HPP. Koreksi diperhitungkan terhadap periode penjualan semula. |
| Pembayaran dan komunikasi manual | Petugas memverifikasi QRIS, membagikan tautan WhatsApp dan mengatur langganan secara manual sesuai peran. Jangan menjanjikan integrasi gateway atau notifikasi otomatis. |
| Penyimpanan lokal | SQLite dengan WAL dan direktori privat memerlukan disk persisten serta satu lingkungan penulis yang konsisten. Pemulihan memasangkan kode, database, kunci dan unggahan untuk lingkungan yang sama. |

## Menentukan sumber kebenaran

| Pertanyaan | Sumber yang harus diperiksa |
| --- | --- |
| Versi paket dan perintah apa yang tersedia? | [Composer](../composer.json), [kunci Composer](../composer.lock), [npm](../package.json), [kunci npm](../package-lock.json), [.npmrc](../.npmrc) dan [workflow](../.github/workflows/ci.yml) |
| Rute atau izin apa yang aktif? | [Bootstrap](../bootstrap/app.php), [rute](../routes), [middleware](../app/Http/Middleware), [pengendali](../app/Http/Controllers) dan [Livewire](../app/Livewire) |
| Di mana aturan bisnis diterapkan? | [Layanan](../app/Services), [model](../app/Models), [helper](../app/helpers.php) dan [tes fitur](../tests/Feature). Gunakan [arsitektur](ARCHITECTURE.md) untuk memilih jalur. |
| Bagaimana bentuk data setelah pembaruan? | [Migrasi berurutan](../database/migrations), [konfigurasi](../config), [database](DATABASE.md) dan [seeder](../database/seeders) |
| Di mana perilaku UI dan cetak? | [Blade](../resources/views), [CSS](../resources/css), [JavaScript](../resources/js), [bahasa](../lang/id), [aset publik](../public) dan [Vite](../vite.config.js). Baca [sistem desain](DESIGN_SYSTEM.md). |
| Bagaimana aplikasi diuji dan dijalankan? | [Tes](../tests), [contoh konfigurasi](../.env.example), [Dockerfile](../Dockerfile), [Compose](../compose.yaml), [Caddyfile](../Caddyfile) dan [skrip operasi](../scripts) |

Kembalilah ke [panduan kerja](../AGENTS.md) dan [diagnosis lokal](PENGEMBANGAN.md) sebelum memulai perubahan. Perbedaan antara kode, tes, dan dokumentasi perlu diverifikasi pada revisi yang sama.
