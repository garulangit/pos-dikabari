# DIKABARI POS

Aplikasi kasir web berbahasa Indonesia untuk usaha kuliner, toko, dan bengkel. Satu instalasi melayani banyak usaha. Setiap pemilik mengatur katalog, stok, karyawan dan layanan servis tokonya sendiri. Kasir dapat bekerja dari komputer, tablet atau ponsel.

[**Lihat semua layar**](docs/FEATURES.md) · [**Panduan pengguna**](docs/PANDUAN-PENGGUNA.md) · [**Panduan servis**](docs/SERVIS.md) · [**Instalasi lokal**](#instalasi-lokal) · [**Panduan agen**](AGENTS.md) · [**Catatan perubahan**](CHANGELOG.md)

> **Kandidat 1.0.2** memperbarui terminal kasir, draf, QRIS, PWA dan tema. Lihat [migrasi, batas penggunaan offline dan uji penerimaan](docs/RELEASE-1.0.2.md).

> **Versi 1.0.1** sudah berada di `main` (PR #1, 18 Desember 2026) dan berjalan di staging. Runtime PHP 8.6.1, termasuk modul servis per toko yang diaktifkan pemilik. Lihat [perubahan, migrasi dan verifikasi 1.0.1](docs/RELEASE-1.0.1.md). Kesiapan produksi masih memerlukan [verifikasi staging](docs/STAGING-HANDOFF.md), tinjauan dokumen hukum dan persetujuan pemilik.

## Feature Showcase

### Kasir dan pembayaran

Buka sif, cari nama atau SKU, lalu pilih varian dan tambahan. Tandai favorit dengan bintang atau tahan pesanan untuk melayani pelanggan berikutnya. Pemindai kode batang dapat dipakai bila mengisi kolom pencarian dan mengirim Enter. Kasir menerima tunai atau QRIS dengan konfirmasi manual. Struk bisa dicetak pada kertas 58 atau 80 mm dan dibagikan melalui WhatsApp.

![Kasir Kedai Sore dengan katalog bergambar dan pesanan](docs/screenshots/kasir/v102-desktop.png)

| 1. Pilih ukuran dan tambahan | 2. Periksa pesanan | 3. Hitung kembalian |
| --- | --- | --- |
| ![Varian dan tambahan](docs/screenshots/kasir/v102-pilihan.png) | ![Keranjang di ponsel](docs/screenshots/kasir/v102-keranjang.png) | ![Pembayaran tunai](docs/screenshots/kasir/v102-tunai.png) |

[Ikuti contoh pesanan Rp25.000](docs/PANDUAN-PENGGUNA.md#contoh-pesanan) · [Lihat kondisi koneksi terputus](docs/FEATURES.md#pembayaran-dan-gangguan-koneksi)

### Ringkasan dan laporan

Pemilik memantau omzet, transaksi terakhir dan stok menipis. Laporan menghitung laba kotor sebelum biaya operasional dan menyediakan ekspor CSV. [Telusuri laporan per periode](docs/FEATURES.md#laporan).

| Ringkasan pemilik | Laporan |
| --- | --- |
| ![Grafik dan menu terlaris](docs/screenshots/pemilik/ringkasan.webp) | ![Omzet dan laba kotor](docs/screenshots/pemilik/laporan.webp) |

### Katalog dan stok

Produk, jasa dan suku cadang berada dalam satu katalog. Jasa langsung dapat dijual tanpa tiket. Untuk barang dengan pelacakan stok, pemilik dapat mencatat barang masuk, koreksi dan ambang stok menipis. [Lihat formulir setiap jenis item](docs/FEATURES.md#produk-dan-jasa).

| Katalog | Riwayat persediaan |
| --- | --- |
| ![Produk, jasa dan suku cadang](docs/screenshots/pemilik/katalog.webp) | ![Mutasi stok per barang](docs/screenshots/pemilik/persediaan-riwayat.webp) |

### Transaksi dan sif

Kasir memeriksa struk dan sif sendiri. Pemilik dapat menelusuri transaksi seluruh toko dan mencatat [koreksi penuh](docs/PANDUAN-PENGGUNA.md#koreksi-transaksi). Saat tutup sif, petugas membandingkan uang fisik dengan saldo tunai yang diharapkan.

| Riwayat transaksi | Rekonsiliasi sif |
| --- | --- |
| ![Pencarian penjualan dan akses struk](docs/screenshots/kasir/riwayat.webp) | ![Pemeriksaan kas akhir](docs/screenshots/kasir/rekonsiliasi.webp) |

### Servis dan pelacakan pelanggan

Aktifkan **Pengaturan → Servis** untuk barang titipan. Petugas menerima perangkat, mencetak nota QR, meminta persetujuan biaya, mencatat uang muka, lalu melunasi tiket dan menyerahkan barang. [Ikuti alur servis](docs/SERVIS.md).

![Ringkasan pekerjaan, tagihan dan antrean servis](docs/screenshots/servis/ringkasan.webp)

Pelanggan membuka `/cek/{slug}` milik toko tanpa akun. Masukkan nomor tiket dan empat digit terakhir WhatsApp untuk melihat status. Toko bisa menamai ulang empat tahap. Pelanggan menyetujui atau menolak biaya lewat tautan tersendiri.

| Status pelanggan | Penawaran | Serah terima |
| --- | --- | --- |
| ![Empat tahap servis](docs/screenshots/servis/pelacakan.webp) | ![Keputusan atas penawaran](docs/screenshots/servis/penawaran.webp) | ![Status selesai dan garansi](docs/screenshots/servis/garansi-ponsel.webp) |

### Pendaftaran, pengaturan dan administrasi

[Daftarkan usaha](docs/FEATURES.md#akses-publik-dan-akun), sesuaikan struk, lalu tambahkan akun kasir. Superadmin mengatur tarif, masa uji coba dan perpanjangan manual. Nilai awal Rp35.000 per bulan dengan uji coba 14 hari.

| Halaman publik | Pengaturan usaha | Panel superadmin |
| --- | --- | --- |
| ![Beranda publik](docs/screenshots/publik/beranda.webp) | ![Identitas toko dan kebijakan stok](docs/screenshots/pengaturan/usaha.webp) | ![Daftar usaha dan pengaturan paket](docs/screenshots/admin/usaha.webp) |

Seluruh gambar berasal dari aplikasi lokal dengan data fiktif. [Katalog fitur](docs/FEATURES.md) mencakup formulir, tabel, cetak, kesalahan dan tampilan responsif. Aplikasi menyediakan tema terang. PWA menyimpan aset statis dan memerlukan koneksi saat bertransaksi.

## Instalasi lokal

Gunakan PHP 8.6.1 64-bit dengan PDO SQLite, SQLite3, GD, mbstring, fileinfo, OpenSSL, XML, XMLWriter, DOM, ctype, curl dan ZIP. Siapkan Composer 2, Node.js 24, npm dan disk lokal yang mendukung penguncian SQLite.

Untuk salinan baru, gunakan akun GitHub yang memiliki akses ke repositori privat ini.

```sh
git clone https://github.com/garulangit/pos-dikabari.git
cd pos-dikabari
```

Jika sudah berada di checkout cloud yang disiapkan, gunakan direktori yang ada. Aktifkan PHP dan Composer dengan `source /workspace/runtime/env` bila berkas tersebut tersedia. Periksa `php --version` dan `composer --version` agar keduanya memakai PHP yang sama. Docker memakai 8.6.1 dan CI menerima pembaruan patch pada seri 8.6 mulai dari 8.6.1.

Jalankan langkah berikut sekali pada instalasi baru. Pertahankan berkas `.env`, kunci aplikasi, dan database yang sudah dipakai.

```sh
cp .env.example .env
composer install --prefer-dist --no-interaction
composer check-platform-reqs
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm ci
npm run build
```

### Memperbarui instalasi lokal

Aktifkan PHP 8.6.1 sebelum menjalankan `composer install` dan `composer check-platform-reqs`.

Jika versi sebelumnya belum memuat modul servis, cadangkan database dan unggahan. Periksa `php artisan migrate:status` dan jalankan `php artisan migrate` untuk menerapkan migrasi tertunda. Migrasi katalog menetapkan jenis `product` untuk produk dan baris penjualan lama. Modul servis awalnya nonaktif untuk semua toko.

Bangun kembali aset dengan `npm ci` dan `npm run build`, lalu mulai ulang server lokal agar memakai PHP yang baru.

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

## Peta dokumentasi

Laravel 13 menangani sesi, proses bisnis dan halaman Blade. Livewire 4, Alpine.js dan Tailwind CSS 4 mendukung antarmuka. Data disimpan di SQLite dengan WAL. Paket Docker Compose menjalankan aplikasi PHP dan Caddy. GitHub Actions menguji perubahan tanpa melakukan deployment.

| Kebutuhan | Mulai di sini |
| --- | --- |
| Memahami produk dan batas implementasi | [Konteks proyek](docs/PROJECT_CONTEXT.md) · [Status dan keputusan berikutnya](docs/ROADMAP.md) |
| Mengembangkan aplikasi | [Kontribusi](CONTRIBUTING.md) · [Panduan agen](AGENTS.md) · [Peta kode dan diagnosis](docs/PENGEMBANGAN.md) |
| Memeriksa alur HTTP, uang dan data | [Arsitektur](docs/ARCHITECTURE.md) · [Database](docs/DATABASE.md) · [Keamanan](docs/SECURITY.md) |
| Mengubah tampilan atau menilai kualitas | [Sistem desain](docs/DESIGN_SYSTEM.md) · [Katalog visual](docs/FEATURES.md) · [Pengujian](docs/TESTING.md) |
| Menyiapkan server dan pemulihan | [Deployment](docs/DEPLOYMENT.md) · [Cadangan dan pemulihan](docs/BACKUP-RESTORE.md) · [Serah terima staging](docs/STAGING-HANDOFF.md) |

Kebijakan privasi dan ketentuan layanan masih berupa draf. Kode dan aset asli menggunakan [lisensi proprieter](LICENSE). Lihat [lisensi komponen pihak ketiga](public/licenses.txt).
