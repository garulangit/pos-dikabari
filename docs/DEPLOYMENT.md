# Panduan rilis DIKABARI POS 1.0.0

Muse menjalankan langkah ini pada infrastruktur yang disiapkannya. Mulai di staging. Produksi memerlukan persetujuan eksplisit pemilik sesudah pengujian independen. Repositori dan CI tidak menjalankan deployment.

## Infrastruktur

- Gunakan satu mesin Linux per lingkungan. Titik awal uji kapasitas untuk beban kecil ialah 2 vCPU, RAM 2 GB, SSD lokal 20 GB, Docker Engine dengan BuildKit dan Compose v2 terbaru, OpenSSL, dan curl. Ini perkiraan. Ukur ulang dengan data serta beban sebenarnya. Sediakan ruang untuk build, WAL, arsip, dan pemulihan ke dua volume baru.
- Pastikan penyimpanan lokal mendukung penguncian SQLite. Hindari NFS, beberapa replika penulis dan berbagi satu volume antarinstans. Satu aplikasi menangani seluruh pedagang. Satu penulis dapat memegang kunci SQLite setiap saat.
- Caddy memerlukan DNS A/AAAA yang benar, 80 dan 443 TCP, 443 UDP bila menggunakan HTTP/3, serta akses keluar untuk ACME. Kedua konfigurasi menggunakan port yang sama. Bila hanya satu VPS, jalankan satu lingkungan per alamat atau siapkan satu proksi tepi yang memisahkan jaringan dan rute. Berkas Compose bawaan mengasumsikan host terpisah.
- Port internal Apache 8080 dan API Caddy 2019 tidak boleh diekspos ke internet. Laravel mempercayai header IP dan protokol dari proksi di jaringan privat. Batasi akses Docker dan SSH ke operator. Aktifkan pembaruan OS, pemantauan ruang disk, sinkronisasi waktu, pembatasan rotasi log, serta alarm saat cadangan gagal.
- Siapkan SMTP dengan enkripsi TLS, identitas pengirim yang disetujui, dan akses keluar. Untuk staging gunakan kotak surat uji atau SMTP penangkap email. Build memerlukan akses Docker Hub, Debian, Packagist, GitHub dan npm. PHP, Node, dan Composer tersedia dalam proses build. Tidak ada worker antrean terpisah.

## Isolasi dan variabel

Jalankan perintah di akar rilis. Buat berkas baru sekali saja dengan kunci acak yang tidak dicetak ke terminal.

```sh
(
  set -eu
  umask 077
  test ! -e .env.staging
  sed -e 's/^APP_ENV=.*/APP_ENV=staging/' \
      -e 's|^APP_URL=.*|APP_URL=https://staging.dikabari.my.id|' \
      -e '/^APP_KEY=/d' -e 's/^MAIL_MAILER=.*/MAIL_MAILER=smtp/' \
      -e 's/^SESSION_SECURE_COOKIE=.*/SESSION_SECURE_COOKIE=true/' \
      .env.example > .env.staging
  printf 'APP_KEY=base64:%s\n' "$(openssl rand -base64 32)" >> .env.staging
  printf 'SITE_ADDRESSES=staging.dikabari.my.id\nRELEASE=1.0.0-rc1\nVOLUME_SET=v1\n' >> .env.staging
)
```

Lengkapi konfigurasi melalui editor aman. Simpan izin 0600. Pisahkan rahasia, akun, penyimpanan dan akses admin kedua lingkungan. Jangan menyalin data produksi ke staging.

| Bidang | Staging | Produksi setelah persetujuan |
| --- | --- | --- |
| Nama berkas | `.env.staging` | `.env.production` baru |
| `APP_ENV` | `staging` | `production` |
| `APP_URL` | `https://staging.dikabari.my.id` | `https://pos.dikabari.my.id` |
| `LANDING_URL` | kosong | `https://dikabari.my.id` |
| `ADMIN_URL` | kosong | `https://admin.dikabari.my.id` |
| `SITE_ADDRESSES` | `staging.dikabari.my.id` | `"dikabari.my.id, pos.dikabari.my.id, admin.dikabari.my.id"` |
| `APP_KEY` | 32 byte acak berformat Laravel | kunci baru khusus produksi |
| `RELEASE` | tag unik setiap build kandidat | tag rilis unik yang disetujui |
| `VOLUME_SET` | `v1` | `v1`, nama volume memiliki awalan lingkungan berbeda |

Isi `SUPPORT_EMAIL` untuk kontak langganan. Atur `MAIL_MAILER=smtp`, `MAIL_SCHEME=smtps` dan `MAIL_PORT=465` untuk SMTP dengan TLS langsung bila didukung penyedia, kemudian isi `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD`, dan `MAIL_FROM_ADDRESS`. Gunakan tanda kutip tunggal untuk nilai literal yang mengandung dolar. Simpan salinan berkas konfigurasi termasuk kunci dalam penyimpanan rahasia terpisah. Jangan menjalankan `config` tanpa `--quiet` di log CI atau membagikan hasilnya karena bisa berisi rahasia.

Gunakan `scripts/compose staging` atau `scripts/compose production` agar proyek dan volume terpisah. Jangan mengekspor `RELEASE` atau `VOLUME_SET` di shell kecuali untuk penggantian sementara yang disengaja. Compose memaksa SQLite, cookie aman khusus host, sesi terenkripsi, SMTP, log stderr dan debug nonaktif. Volume basis data dipasang di `/var/www/data`, unggahan privat di `/var/www/html/storage/app/private`. Caddy menyimpan sertifikat di volume tersendiri. Sesi dan cache berkas berumur sepanjang kontainer aplikasi, sehingga pembuatan ulang bisa memerlukan login baru.

## Mulai pertama kali di staging

```sh
scripts/compose staging config --quiet
scripts/compose staging pull caddy
scripts/compose staging build --pull app
scripts/verify-image.sh dikabari-staging:1.0.0-rc1
scripts/compose staging run --rm --no-deps app php artisan migrate --force
scripts/compose staging run --rm --no-deps app php artisan migrate:status
scripts/compose staging run --rm --no-deps app php artisan admin:create "$ADMIN_EMAIL"
scripts/compose staging up -d --no-build --wait --wait-timeout 120
scripts/compose staging ps
curl --fail --show-error -H 'Accept: application/json' https://staging.dikabari.my.id/up
```

Tentukan `ADMIN_EMAIL` di shell sebelum menjalankan perintah pembuatan akun, lalu masukkan kata sandi unik melalui prompt tersembunyi di terminal. Jangan mengaktifkan akun demo. Staging menyatukan semua peran di `/login`. Produksi menggunakan host admin khusus. Periksa `/up` menghasilkan HTTP 200 dengan status `up`, lalu uji halaman masuk, pendaftaran, CSS/JS, pengiriman email dan satu transaksi fiktif. Pemeriksaan internal Apache menguji Laravel dan tabel basis data. Pemeriksaan internal Caddy menguji API konfigurasi lokal. Keduanya perlu dilengkapi pengujian HTTPS dari luar.

## Pembaruan terencana

1. Simpan ID image, revisi sumber, konfigurasi dan `VOLUME_SET` saat ini. Arsipkan image aplikasi dan Caddy yang berjalan di lokasi privat. Siapkan rilis baru dari revisi yang sudah diuji, dengan tag baru. Bangun dan periksa image sebelum masa pemeliharaan.
2. Umumkan waktu henti, minta kasir menyelesaikan transaksi, hentikan penerimaan permintaan, lalu buat [cadangan konsisten](BACKUP-RESTORE.md). Selama pembaruan biarkan layanan berhenti. Jangan lanjutkan bila validasi arsip gagal.
3. Dari direktori rilis baru pastikan proyek dan `VOLUME_SET` masih benar. Jalankan perintah berikut. Hindari `migrate:fresh`, `db:wipe`, dan `down -v` pada lingkungan berisi data.

```sh
scripts/compose staging config --quiet
scripts/compose staging run --rm --no-deps app php artisan migrate --force
scripts/compose staging run --rm --no-deps app php artisan migrate:status
scripts/compose staging up -d --no-build --wait --wait-timeout 120
scripts/compose staging ps
```

4. Periksa kesehatan, log, login, jumlah transaksi dan stok sebelum membuka akses. Untuk perubahan Caddyfile, buat ulang layanan Caddy agar konfigurasi dibaca kembali. Catat hasil uji. Setelah persetujuan pemilik, operator produksi memakai langkah setara dengan target dan variabel produksi.

## Rollback

Hentikan akses tulis dan ambil cadangan kondisi terkini. Gunakan kembali direktori rilis, image dan konfigurasi sebelumnya. Bila tidak ada perubahan skema atau data yang tidak kompatibel, pertahankan volume saat ini dan jalankan `up -d --no-build --wait`. Jika migrasi gagal atau kompatibilitas diragukan, [pulihkan cadangan sebelum migrasi ke volume baru](BACKUP-RESTORE.md) bersama image lama. Jangan menjalankan rollback skema secara membabi buta. Pemulihan ke waktu lampau menghilangkan perubahan yang terjadi kemudian dari basis data aktif. Catat perbedaan dan rekonsiliasi transaksi tunai maupun QRIS dengan pemilik sebelum membuka kembali. Verifikasi kesehatan, sesi, unggahan, stok dan laporan. Simpan volume lama sampai rekonsiliasi selesai.
