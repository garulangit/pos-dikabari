# Catatan perubahan

## 1.0.2 · Kandidat staging

- Terminal layar penuh, tiga pilihan tampilan, favorit, daftar sering dijual dan pemuatan kartu bertahap.
- Keranjang dan pembayaran tertunda tersimpan secara lokal, tahan dan lanjutkan pesanan, pemeriksaan perubahan harga serta QRIS statis privat.
- Tema terang, gelap dan sistem, panduan instalasi, pemberitahuan pembaruan dan halaman offline.
- Ada satu migrasi. Lihat [panduan rilis 1.0.2](docs/RELEASE-1.0.2.md).

## 1.0.1 · 18 Desember 2026

Sudah digabungkan ke `main` melalui PR #1 dan terpasang di staging pada 18 Desember 2026. Produksi belum dirilis.

- Pendaftaran username, persetujuan trial atau langganan, pemulihan akun dan log aktivitas.
- Pemulihan checkout, konfirmasi sif, batas diskon, stok servis yang dicadangkan dan laporan arus pembayaran.
- Ada migrasi database. Baca [catatan rilis dan batas pengujian](docs/RELEASE-1.0.1.md) sebelum staging.


Lihat [roadmap](docs/ROADMAP.md) untuk status implementasi dan rencana verifikasi.

### PHP 8.6.1

- Persyaratan PHP di Composer naik dari `^8.4` menjadi `^8.6.1`. Docker memakai PHP 8.6.1 dengan ekstensi GD dan mbstring. GitHub Actions menguji seri 8.6 dengan batas minimum 8.6.1.
- Aktifkan PHP 8.6.1 sebelum memasang dependensi dan bangun ulang image untuk instalasi Docker. Peningkatan PHP tidak menambah migrasi database.

### Servis dan katalog

- Satu katalog untuk produk, jasa tanpa stok dan suku cadang. Pemilik bisa mengizinkan kasir menyesuaikan harga jasa.
- [Modul servis per toko](docs/SERVIS.md) dengan pelanggan, teknisi, foto penerimaan privat, nota QR, pelacakan publik, persetujuan biaya, serah terima dan garansi.
- Penerimaan uang muka dan pelunasan terhubung dengan sif, stok, struk, laporan dan koreksi penuh. Setelah memperbarui kode dan dependensi, jalankan migrasi dan build aset. Pemilik mengaktifkan modul di **Pengaturan → Servis**.

### Keamanan

- Memperbarui Guzzle ke 8.8.1 untuk memperbaiki masalah keamanan.
- Memperbarui enam paket Symfony dari 8.2.1 ke 8.2.2 untuk menutup masalah keamanan pada penanganan permintaan HTTP, rute, galat, email, dan MIME. Jalankan `composer install` setelah menarik pembaruan agar paket lokal mengikuti `composer.lock`.

### Pengujian

- Menambahkan pengujian fitur servis dan alur pelanggan serta petugas di Chromium melalui `npm run test:repairs`.
- Tes peramban memakai satu direktori sementara untuk data demo dan server PHP, memeriksa pemuatan foto produk, serta melaporkan langkah yang gagal di GitHub Actions.

### Dokumentasi

- [README](README.md) kini mengarahkan instalasi ke repositori privat `garulangit/pos-dikabari` dan menyediakan jalur baca sesuai peran.
- [Panduan pengguna](docs/PANDUAN-PENGGUNA.md) mengikuti pesanan contoh Rp25.000 hingga rekonsiliasi sif. Galeri awal berisi 13 gambar, kemudian bertambah empat tampilan servis.
- [Katalog fitur](docs/FEATURES.md) menggantikan galeri tersebut dengan 160 tangkapan layar aktual yang dikelompokkan menurut modul. README menampilkan pilihan layar dalam [Feature Showcase](README.md#feature-showcase).
- Menambahkan [panduan kontribusi](CONTRIBUTING.md), [konteks proyek](docs/PROJECT_CONTEXT.md), [sistem desain](docs/DESIGN_SYSTEM.md), [referensi database](docs/DATABASE.md) dan [roadmap](docs/ROADMAP.md). Menyelaraskan dokumentasi izin, alur pembayaran, migrasi, pengujian, staging dan pemulihan dengan kode cabang servis.
- [Panduan agen](AGENTS.md) dan [panduan pengembangan](docs/PENGEMBANGAN.md) memetakan modul, aturan bisnis, diagnosis masalah dan tes yang relevan.

## 1.0.0 · Kandidat staging

- Halaman publik Bahasa Indonesia dengan pratinjau aplikasi, harga dan masa uji coba yang dapat diatur.
- Pendaftaran usaha, login sesi, pemulihan akun, tiga peran, pengaturan usaha, pegawai dan pengelolaan langganan manual.
- Katalog dengan gambar, varian, tambahan, stok, ambang persediaan dan riwayat perubahan.
- Penjualan tunai dan QRIS manual, struk termal dan WhatsApp, sif, pengembalian penuh serta pembatalan yang dapat diaudit.
- Dasbor, laporan rentang waktu, laba kotor dan ekspor CSV berdasarkan transaksi aktual.
- PWA dengan cache aset statis, Docker, Caddy, CI, pengujian serta panduan cadangan, pemulihan dan staging.
