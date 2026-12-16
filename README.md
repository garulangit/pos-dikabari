# DIKABARI POS 1.0.0

**Kasir simpel. Bisnis terkendali.** Aplikasi kasir untuk gerai makanan dan minuman Indonesia. Satu instalasi melayani beberapa usaha dengan akses terpisah. Versi ini merupakan kandidat uji staging. Rilis produksi menunggu verifikasi Muse dan persetujuan pemilik.

![Kasir dengan pesanan dan katalog contoh Kedai Sore](public/previews/pos.webp)

## Menjalankan secara lokal

Siapkan PHP 8.4 64-bit dengan PDO SQLite, SQLite3, GD, mbstring, fileinfo, OpenSSL, XML, DOM, ctype, curl dan ZIP, Composer 2 terbaru, Node.js 24 dan npm. Gunakan disk lokal yang mendukung penguncian SQLite. Jalankan dari akar checkout baru.

```sh
cp .env.example .env
composer install --prefer-dist --no-interaction
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm ci
npm run build
php artisan db:seed
php artisan serve --host=127.0.0.1 --port=3000 --no-reload
```

Buka alamat yang ditampilkan server. Di cloud pengembangan yang sudah disiapkan, jalankan `source /workspace/runtime/env` untuk mengaktifkan PHP dan Composer bila direktori itu ada. Untuk menjalankan ulang, gunakan perintah terakhir. Jangan mengganti berkas lingkungan atau kunci yang sudah digunakan. Gunakan `npm run dev` di terminal lain saat mengubah tampilan, atau ulangi build.

### Akun dan alur demo

Seeder opsional hanya berjalan pada lingkungan `local` yang belum berisi usaha atau pengguna. Seeder menampilkan kata sandi acak bersama untuk tiga akun fiktif setelah berhasil. Simpan secara privat. Seeder tidak mengganti kata sandi saat diulang dan tidak ikut dalam image rilis.

| Akun | Peran dan langkah pertama |
| --- | --- |
| `owner@example.test` | Buka ringkasan, produk, stok, laporan, dan pengaturan Kedai Sore. |
| `cashier@example.test` | Pilih menu, ubah jumlah dan catatan, lalu selesaikan pembayaran tunai atau QRIS manual. |
| `superadmin@example.test` | Kelola harga, durasi uji coba, akses usaha, dan perpanjangan. |

Kedai Sore memiliki sembilan produk, riwayat penjualan, dan sif yang sudah dibuka. Untuk mencoba dari awal, daftarkan usaha melalui `/register`, buat produk, lalu buka sif. Pemilik bisa membuat akun kasir di **Pengaturan → Kasir**. Pemilik perlu sif aktif sendiri untuk mencatat pengembalian penuh. Pembatalan dan pengembalian tidak mentransfer uang.

Tarif awal Rp35.000 per bulan dan uji coba 14 hari dapat diubah oleh superadmin. Isi `SUPPORT_EMAIL` agar tombol kontak pengelola muncul. Atur SMTP untuk mengirim tautan pemulihan akun. Konfigurasi lokal bawaan tidak mengirim email keluar.

## Menjalankan pengujian

```sh
php artisan test
vendor/bin/pint --test
npx playwright install chromium
npm run test:browser
```

Bila Chromium sudah tersedia, lewati pemasangan peramban dan gunakan `CHROMIUM_PATH=/usr/bin/chromium npm run test:browser`. Lihat [cakupan pengujian](docs/TESTING.md) untuk basis data sementara, audit dan pemeriksaan kontainer.

## Pengoperasian

- [Arsitektur dan perhitungan](docs/ARCHITECTURE.md)
- [Keamanan dan batas akses](docs/SECURITY.md)
- [Rilis Docker, Caddy dan migrasi](docs/DEPLOYMENT.md)
- [Cadangan dan pemulihan](docs/BACKUP-RESTORE.md)
- [Serah terima staging untuk Muse](docs/STAGING-HANDOFF.md)
- [Catatan versi](CHANGELOG.md)

Kebijakan privasi dan ketentuan layanan masih berupa draf. Pemilik layanan harus meninjau dan melengkapinya sebelum menerima pengguna nyata. Penggunaan produk tunduk pada [lisensi proprieter](LICENSE). Lihat juga [lisensi komponen pihak ketiga](public/licenses.txt).

## Publikasi kode privat

Target yang diminta adalah `garulangit/dikabari-pos`. Jalankan perintah berikut dari salinan Git lengkap pada akun yang boleh membuat repositori privat. Perintah memakai nama remote baru agar tidak mengganti origin yang ada. Hanya jalankan bila target belum ada.

```sh
gh auth status
gh repo create garulangit/dikabari-pos --private --source=. --remote=release --push
gh repo view garulangit/dikabari-pos --json visibility,url
git ls-remote release refs/heads/main
```

Jika repositori sudah dibuat secara terpisah, periksa identitas, visibilitas privat, dan riwayatnya terlebih dahulu. Untuk target yang benar dan masih kosong, gunakan `git remote add release https://github.com/garulangit/dikabari-pos.git` dan `git push -u release main`. Jangan lakukan force push.
