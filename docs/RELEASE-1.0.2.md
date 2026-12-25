# DIKABARI POS 1.0.2

Kandidat untuk staging di `feature/v1.0.2-cashier-pwa-theme`, berbasis `main` pada `f0b0b19` dengan PHP 8.6.1. Belum digabung atau dipasang di server. Riwayat SHA dapat diperiksa lewat `git log --oneline f0b0b19..HEAD` di cabang tersebut.

## Peta perubahan

| Tahap | Hasil |
| --- | --- |
| P0 | Uji alur kasir dan regresi login memakai data fiktif serta SQLite sementara. |
| P1 | Sebelum mengirim pembayaran, aplikasi menyimpan permintaan dan kunci idempotensi. Kasir bisa memperbaiki input yang ditolak, mengecek status saat respons hilang dan membuka riwayat. |
| P2 | Draf aktif, maksimal 20 pesanan tertahan, pertukaran pesanan dan tinjauan harga tersimpan per perangkat dan sif. Konflik antar-tab menghentikan penulisan. |
| P3 | Menu samping tersembunyi di kasir, opsi layar penuh, Foto, Ringkas, Daftar, Favorit, Sering dijual, F2 untuk mencari, tombol jumlah 48 piksel. |
| P4 | Diskon dan jenis pesanan di Lainnya. Tunai dengan uang pas atau nominal cepat. QRIS statis privat dan status konfirmasi manual. |
| P5 | Terang, Gelap dan Ikuti sistem. Pilihan tersimpan per peramban. Cetak memakai latar putih. |
| P6 | Tombol pemasangan, panduan iOS, pilihan waktu pembaruan, pemeriksaan server dan halaman offline. |
| P7 | Foto privat diperkecil hingga lebar 320 piksel saat diperlukan. Katalog masih dikirim lengkap untuk pencarian lokal, kartu ditampilkan per 48 produk. |
| P8 | [Pengujian](TESTING.md), pemeriksaan migrasi, panduan pengguna dan daftar pemeriksaan staging. |

## Hasil audit lokal

Kode dan tes ada di [460cae1](https://github.com/garulangit/pos-dikabari/commit/460cae17552666fa4a050ec6607e72373cf3fd46). Commit dokumentasi menyusul di cabang yang sama.

- PHP 8.6.1 lulus 79 tes dengan 1.344 asersi. Pint, validasi Composer, persyaratan platform, build Vite dan audit npm lulus.
- Chromium lulus keempat rangkaian tes kasir, servis, PWA dan penyimpanan draf. Uji kasir mencakup 500 produk tambahan, penolakan diskon, perubahan harga, pemulihan struk setelah muat ulang dan pembacaan QR simulasi.
- Verifikasi image termasuk cadangan dan pemulihan lulus dengan basis PHP 8.6.1 lokal, dependensi produksi dan aset yang dibangun di host. Build Docker standar masih perlu diverifikasi di CI karena kendala jaringan saat mengambil dependensi.
- Audit advisori Composer belum selesai karena akses ke Packagist mendapat HTTP 403. Ulangi `composer audit --locked` pada jaringan yang bisa mengakses Packagist.

## Sebelum memasang

1. Selesaikan pesanan dan cocokkan semua pembayaran yang menunggu. Tutup sif jika sudah sesuai. Catat SHA lama, cadangkan database dan `storage/app/private` bersama-sama, lalu uji pemulihan. Pertahankan `APP_KEY`.
2. Ikuti [prosedur deployment](DEPLOYMENT.md). Pakai HTTPS, PHP 8.6.1 dengan GD, aset produksi hasil `npm ci` dan `npm run build`, serta volume unggahan privat persisten. Peramban kasir memerlukan Web Crypto dan IndexedDB yang dapat ditulis.
3. Jalankan migrasi lewat prosedur instalasi yang dipakai. Untuk instalasi langsung gunakan `php artisan migrate --force`. Satu [migrasi baru](../database/migrations/2026_12_19_000001_add_qris_image_to_merchants.php) menambah `merchants.qris_image` yang boleh kosong. Periksa `php artisan migrate:status`, kesehatan server dan login ulang. SQLite sementara dari sepuluh migrasi lama dengan data demo lulus migrasi, pemeriksaan integritas dan kunci asing.
4. Bila perlu kembali ke 1.0.1, hentikan penjualan dan cocokkan transaksi terlebih dahulu. Gunakan kode dan aset lama dengan kolom tambahan tetap ada. Menghapus kolom menghilangkan referensi QRIS. Jangan menimpa penjualan baru dengan cadangan lama. Kode lama tidak membaca draf IndexedDB baru.

## Batas dan uji penerimaan

- Uji di ponsel dan tablet toko. Pasang dari halaman masuk atau **Pengaturan → Keamanan**, buka dari ikon, coba pembaruan dan periksa tema. Uji pemindai, keyboard layar, printer 58 dan 80 mm. Simulasi Chromium belum membuktikan instalasi sistem operasi atau hasil cetak fisik.
- Uji tunai, diskon ditolak, struk, pengembalian dan saldo sif. Uji juga QRIS dengan penyedia usaha. Pemilik dapat mengunggah PNG/JPG maksimum 2 MB dengan setiap sisi 192–2.048 piksel melalui **Pengaturan → Usaha**, disertai kata sandi saat ini. Pindai dan pastikan penerima benar. Muat ulang semua kasir setelah perubahan. Pengujian otomatis memakai QR fiktif.
- Putuskan jaringan saat kasir sudah terbuka. Pesanan masih bisa disusun dan ditahan. Membuka ulang halaman saat offline hanya menampilkan halaman bantuan setelah service worker aktif. Pembayaran harus online dan tidak dikirim otomatis.
- Simulasikan respons terputus. Pilih **Cek status pembayaran** dan cocokkan riwayat sebelum mencoba lagi. Jika transaksi sudah masuk, buka struk dan pastikan stok hanya berkurang sekali.
- Draf hanya dapat dibuka dari peramban, akun, versi sesi dan sif yang sama. Draf biasa kedaluwarsa setelah tujuh hari sejak disimpan, atau 30 hari jika ada pembayaran belum pasti. Pembersihan saat kasir dibuka. Penghapusan data situs, perubahan versi sesi, sif baru atau rotasi kunci dapat memutus akses lebih awal. Cadangan server tidak berisi draf lokal.
