# Catatan perubahan

## Belum dirilis

### Keamanan

- Memperbarui enam paket Symfony dari 8.2.1 ke 8.2.2 untuk menutup masalah keamanan pada penanganan permintaan HTTP, rute, galat, email, dan MIME. Jalankan `composer install` setelah menarik pembaruan agar paket lokal mengikuti `composer.lock`.

### Pengujian

- Tes peramban memakai satu direktori sementara untuk data demo dan server PHP, memeriksa pemuatan foto produk, serta melaporkan langkah yang gagal di GitHub Actions.

### Dokumentasi

- [README](README.md) kini mengarahkan instalasi ke repositori privat `garulangit/pos-dikabari` dan menyediakan jalur baca sesuai peran.
- [Panduan pengguna](docs/PANDUAN-PENGGUNA.md) dan [galeri 13 layar](docs/GALERI.md) mengikuti pesanan contoh Rp25.000 hingga rekonsiliasi sif.
- [Panduan agen](AGENTS.md) dan [panduan pengembangan](docs/PENGEMBANGAN.md) memetakan modul, aturan bisnis, diagnosis masalah dan tes yang relevan.

## 1.0.0 · Kandidat staging

- Halaman publik Bahasa Indonesia dengan pratinjau aplikasi, harga dan masa uji coba yang dapat diatur.
- Pendaftaran usaha, login sesi, pemulihan akun, tiga peran, pengaturan usaha, pegawai dan pengelolaan langganan manual.
- Katalog dengan gambar, varian, tambahan, stok, ambang persediaan dan riwayat perubahan.
- Penjualan tunai dan QRIS manual, struk termal dan WhatsApp, sif, pengembalian penuh serta pembatalan yang dapat diaudit.
- Dasbor, laporan rentang waktu, laba kotor dan ekspor CSV berdasarkan transaksi aktual.
- PWA dengan cache aset statis, Docker, Caddy, CI, pengujian serta panduan cadangan, pemulihan dan staging.
