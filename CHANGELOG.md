# Catatan perubahan

## Belum dirilis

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
- [Panduan pengguna](docs/PANDUAN-PENGGUNA.md) dan [galeri 17 layar](docs/GALERI.md) mengikuti pesanan contoh Rp25.000 hingga rekonsiliasi sif.
- [Panduan agen](AGENTS.md) dan [panduan pengembangan](docs/PENGEMBANGAN.md) memetakan modul, aturan bisnis, diagnosis masalah dan tes yang relevan.

## 1.0.0 · Kandidat staging

- Halaman publik Bahasa Indonesia dengan pratinjau aplikasi, harga dan masa uji coba yang dapat diatur.
- Pendaftaran usaha, login sesi, pemulihan akun, tiga peran, pengaturan usaha, pegawai dan pengelolaan langganan manual.
- Katalog dengan gambar, varian, tambahan, stok, ambang persediaan dan riwayat perubahan.
- Penjualan tunai dan QRIS manual, struk termal dan WhatsApp, sif, pengembalian penuh serta pembatalan yang dapat diaudit.
- Dasbor, laporan rentang waktu, laba kotor dan ekspor CSV berdasarkan transaksi aktual.
- PWA dengan cache aset statis, Docker, Caddy, CI, pengujian serta panduan cadangan, pemulihan dan staging.
