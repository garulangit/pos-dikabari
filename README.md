# DIKABARI POS

**Kasir simpel. Bisnis terkendali.**

DIKABARI POS adalah aplikasi kasir berbasis web untuk usaha kuliner, toko dan penyedia jasa. Kasir bisa mencatat pesanan dari ponsel atau tablet. Pemilik bisa memantau stok, mencocokkan uang di laci, dan melihat laba kotor. Satu instalasi dapat melayani banyak usaha dengan data dan hak akses terpisah.

[**Panduan pengguna**](docs/PANDUAN-PENGGUNA.md) · [**Panduan servis**](docs/SERVIS.md) · [**Galeri 17 layar**](docs/GALERI.md) · [**Instalasi lokal**](#instalasi-lokal) · [**Panduan agen**](AGENTS.md) · [**Catatan versi**](CHANGELOG.md)

![Layar kasir Kedai Sore dengan katalog bergambar, pilihan makan di tempat atau bawa pulang, dan rincian pesanan](public/previews/pos.webp)

> **Versi dasar 1.0.0 · Modul servis dalam pengembangan**
> Data Kedai Sore dan Jaya Elektronik dalam gambar bersifat fiktif. Rilis produksi menunggu [verifikasi Muse](docs/STAGING-HANDOFF.md), peninjauan dokumen hukum, dan persetujuan pemilik.

## Mulai sesuai peran

| Saya ingin | Panduan |
| --- | --- |
| Membuka usaha dan menambahkan produk pertama | [Pengaturan usaha, produk, dan akun kasir](docs/PANDUAN-PENGGUNA.md#siapkan-usaha) |
| Menerima pesanan dan menutup sif | [Buka sif](docs/PANDUAN-PENGGUNA.md#buka-sif) · [Pembayaran](docs/PANDUAN-PENGGUNA.md#terima-pembayaran) · [Tutup sif](docs/PANDUAN-PENGGUNA.md#tutup-sif) |
| Menerima barang servis dan mengirim penawaran | [Pengaturan toko](docs/SERVIS.md#siapkan-toko) · [Penerimaan](docs/SERVIS.md#terima-barang) · [Pelunasan dan garansi](docs/SERVIS.md#pelunasan-dan-serah-terima) |
| Memantau barang yang dititipkan | [Cek status tanpa akun](docs/SERVIS.md#cek-status-tanpa-akun) |
| Memeriksa hasil penjualan | [Stok dan laporan](docs/PANDUAN-PENGGUNA.md#stok-dan-laporan) · [Koreksi transaksi](docs/PANDUAN-PENGGUNA.md#koreksi-transaksi) |
| Mengelola masa aktif usaha | [Langganan dan akses superadmin](docs/PANDUAN-PENGGUNA.md#kelola-langganan) |
| Mengubah kode atau memperbaiki masalah | [Panduan agen](AGENTS.md) · [Peta kode dan diagnosis](docs/PENGEMBANGAN.md) · [Pengujian](docs/TESTING.md) |

## Contoh penjualan dari ponsel

| 1. Pilih menu | 2. Atur pesanan | 3. Hitung kembalian |
| :---: | :---: | :---: |
| ![Katalog di ponsel](docs/screenshots/kasir-ponsel.png) | ![Kopi susu ukuran besar dengan boba](docs/screenshots/pilihan.png) | ![Pembayaran Rp50.000 dengan kembalian Rp25.000](docs/screenshots/tunai.png) |

Es Kopi Susu seharga Rp18.000 ditambah ukuran besar Rp5.000 dan boba Rp3.000 menjadi Rp26.000. Setelah diskon Rp1.000, pelanggan membayar **Rp25.000**. Jika pelanggan menyerahkan Rp50.000, kasir mengembalikan Rp25.000.

Stok berkurang satu gelas. Dengan modal Rp7.000, laba kotor bertambah Rp18.000. Jika pelanggan membayar lewat QRIS, kasir harus memeriksa mutasi di aplikasi penyedia sebelum mengonfirmasi. Uang di laci tetap sama.

[Periksa contoh struk dan saldo sif](docs/GALERI.md#struk-dan-saldo-sif) · [Coba langkah lengkap](docs/PANDUAN-PENGGUNA.md#contoh-pesanan)

## Modul servis opsional

Pemilik dapat mengaktifkan **Pengaturan → Servis** per toko. Satu katalog memuat produk, jasa dan suku cadang. Jasa langsung bisa dijual di kasir tanpa tiket. Untuk barang titipan, petugas mencetak nota QR, meminta persetujuan biaya, mencatat uang muka dan melunasi tiket melalui kasir.

Contohnya, pelanggan memantau perbaikan TV di `/cek/jaya-elektronik` dengan nomor tiket dan empat digit terakhir WhatsApp. Ia menerima tautan khusus untuk menyetujui biaya. Saat barang diserahkan, petugas menutup tiket dan masa garansi dimulai. [Ikuti contoh transaksi servis Rp350.000](docs/SERVIS.md#pelunasan-dan-serah-terima).

![Ringkasan pekerjaan Jaya Elektronik, pendapatan jasa dan suku cadang, serta tiket servis](docs/screenshots/servis-ringkasan.png)

[Lihat pelacakan dan persetujuan di ponsel](docs/SERVIS.md#contoh-tampilan)

## Ringkasan usaha

![Dasbor pemilik dengan tren omzet harian, transaksi terakhir, menu terlaris, dan peringatan stok](public/previews/dashboard.webp)

- **Pemilik** mengelola katalog, harga modal, stok, akun kasir, laporan harian hingga rentang khusus, ekspor CSV, serta pengembalian penuh yang tercatat.
- **Kasir** mengelola sif dan penjualannya sendiri, menghitung kembalian, mencetak ulang struk 58 atau 80 mm, dan membagikan struk lewat WhatsApp.
- **Superadmin** mengatur tarif, masa uji coba, aktivasi, perpanjangan manual, dan penangguhan. Tarif awal Rp35.000 per bulan dengan uji coba 14 hari.

Aplikasi dapat dipasang sebagai PWA melalui peramban yang mendukung. Penyelesaian transaksi memerlukan koneksi aktif. Versi ini melacak stok per produk dan melaporkan laba kotor sebelum biaya operasional.

## Instalasi lokal

Gunakan PHP 8.4 64-bit dengan PDO SQLite, SQLite3, GD, mbstring, fileinfo, OpenSSL, XML, XMLWriter, DOM, ctype, curl dan ZIP. Siapkan Composer 2, Node.js 24, npm dan disk lokal yang mendukung penguncian SQLite.

Untuk salinan baru, gunakan akun GitHub yang memiliki akses ke repositori privat ini.

```sh
git clone --branch feature/servis https://github.com/garulangit/pos-dikabari.git
cd pos-dikabari
```

Jika sudah berada di checkout cloud yang disiapkan, gunakan direktori yang ada. Aktifkan PHP dan Composer dengan `source /workspace/runtime/env` bila berkas tersebut tersedia.

Jalankan langkah berikut sekali pada instalasi baru. Pertahankan berkas `.env`, kunci aplikasi, dan database yang sudah dipakai.

```sh
cp .env.example .env
composer install --prefer-dist --no-interaction
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm ci
npm run build
```

### Memperbarui instalasi lokal

Jika sudah memakai DIKABARI POS, cadangkan database dan unggahan sebelum migrasi. Setelah mengambil kode cabang `feature/servis`, jalankan `composer install`, `php artisan migrate`, `npm ci` dan `npm run build`. Produk dan penjualan lama tetap bertipe produk. Modul servis awalnya nonaktif untuk semua toko.

### Data demo opsional

Untuk mencoba Kedai Sore, jalankan `php artisan db:seed` sebelum mendaftarkan usaha pertama. Perintah ini hanya mengisi lingkungan `local` yang belum memiliki usaha atau pengguna. Seeder menampilkan kata sandi acak untuk tiga akun demo. Simpan secara privat. Pengulangan seeder tidak mengganti kata sandi.

| Akun demo lokal | Hal yang bisa dicoba |
| --- | --- |
| `owner@example.test` | Periksa stok menipis, ubah produk, dan unduh laporan. |
| `cashier@example.test` | Gunakan sif yang sudah terbuka untuk mencoba pesanan dan pembayaran. |
| `superadmin@example.test` | Periksa masa aktif, tarif, dan riwayat perubahan langganan. |

### Jalankan server

```sh
php artisan serve --host=127.0.0.1 --port=3000 --no-reload
```

Buka alamat yang ditampilkan di terminal. Masuk melalui `/login` atau buat usaha di `/register`. Gunakan `/up` untuk memeriksa aplikasi dan database. Untuk menjalankan ulang setelah instalasi, cukup mulai server dari akar proyek.

Konfigurasikan `SUPPORT_EMAIL` agar tombol kontak pengelola muncul. Pemulihan kata sandi melalui email memerlukan SMTP. Konfigurasi bawaan lokal tidak mengirim email keluar.

## Pengembangan dan pengoperasian

Satu aplikasi Laravel 13 menggunakan Blade, Livewire 4, Alpine.js, Tailwind CSS 4, dan SQLite WAL. Docker Compose menjalankan aplikasi bersama Caddy. Repositori ini tidak menjalankan deployment otomatis.

| Dokumen | Isi |
| --- | --- |
| [Arsitektur](docs/ARCHITECTURE.md) | Alur permintaan, isolasi usaha, perhitungan uang dan stok |
| [Keamanan](docs/SECURITY.md) | Izin peran, privasi gambar, sesi, dan audit |
| [Pengujian](docs/TESTING.md) | Perintah, cakupan, dan hasil validasi lokal |
| [Deployment](docs/DEPLOYMENT.md) | Konfigurasi domain, instalasi, migrasi, dan rollback |
| [Backup dan restore](docs/BACKUP-RESTORE.md) | Cadangan database dan gambar, verifikasi, serta pemulihan |
| [Serah terima Muse](docs/STAGING-HANDOFF.md) | Persiapan staging dan daftar pemeriksaan sebelum rilis |

Kebijakan privasi dan ketentuan layanan masih berupa draf untuk ditinjau pemilik. Kode dan aset asli menggunakan [lisensi proprieter](LICENSE). Lihat [lisensi komponen pihak ketiga](public/licenses.txt).
