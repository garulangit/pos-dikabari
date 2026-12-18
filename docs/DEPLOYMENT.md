# Rilis DIKABARI POS

Panduan ini untuk operator staging dan produksi. Repositori menyediakan [image aplikasi](../Dockerfile), [Compose](../compose.yaml), [Caddyfile](../Caddyfile) dan [skrip pemilih lingkungan](../scripts/compose). [CI](../.github/workflows/ci.yml) menguji image tanpa menerbitkannya. Nama host di bawah merupakan contoh target. Ketersediaan VPS, DNS, TLS dan layanan eksternal belum diverifikasi. Mulai di staging dan ikuti [daftar uji](STAGING-HANDOFF.md). Produksi memerlukan persetujuan eksplisit pemilik.

## Infrastruktur

- Gunakan satu mesin Linux per lingkungan dengan SSD lokal yang mendukung penguncian SQLite, Docker Engine dengan BuildKit dan Compose v2 terkini, Git, OpenSSL dan curl. Sediakan ruang untuk build, WAL, arsip serta pemulihan ke dua volume baru. Kebutuhan minimum CPU, RAM dan disk belum terukur. Uji dengan beban dan jumlah gambar yang mewakili toko sasaran.
- Satu aplikasi menangani seluruh usaha. SQLite WAL memiliki satu penulis pada satu waktu. Hindari NFS, beberapa replika penulis dan volume bersama antarlingkungan. Image menjalankan Apache sebagai `www-data` di bawah kunci `flock`. [Dockerfile](../Dockerfile) memakai `php:8.6.1-apache-bookworm` untuk pemasangan dependensi dan layanan aplikasi, serta Composer 2 dan Node.js 24 saat build. Siapkan akses keluar ke Docker Hub, Debian, Packagist, GitHub dan npm.
- Caddy melayani HTTPS, meneruskan ke `app:8080` dan membatasi badan permintaan hingga 10 MB. PHP membatasi unggahan per berkas hingga 5M dan POST hingga 10M. Validasi aplikasi dapat lebih ketat. Siapkan DNS dan TCP 80/443, UDP 443 jika memakai HTTP/3, serta akses ACME. Dua proyek di IP yang sama akan berebut port. Berkas bawaan mengasumsikan host terpisah.
- [Laravel](../app/Providers/AppServiceProvider.php) memercayai `X-Forwarded-For` dan `X-Forwarded-Proto` dari loopback dan jaringan privat secara bawaan. Isi TRUSTED_PROXIES dengan daftar IP atau CIDR proksi yang benar-benar dipakai, dipisahkan koma. Periksa skema HTTPS dan IP klien dari luar sebelum menerima transaksi. Batasi akses langsung ke layanan aplikasi. Jangan publikasikan Apache 8080 atau API Caddy 2019. Batasi SSH dan Docker ke operator. Jaga sinkronisasi waktu, pantau kapasitas disk dan umur cadangan, serta atur rotasi log. Cegah pencatatan URL reset, pelacakan dan penawaran di semua lapisan.
- Siapkan SMTP dengan TLS, identitas pengirim yang disetujui dan akses keluar. Gunakan penangkap email atau penerima khusus uji pada staging. Antrean berjalan sinkron. Compose tidak mendefinisikan worker, penjadwal cadangan atau pemantauan eksternal.

## Isolasi dan variabel

Jalankan dari akar checkout bersih dengan revisi Git yang sudah diuji. Untuk staging baru, gunakan [contoh konfigurasi](../.env.example) sebagai dasar. Perintah ini menolak penimpaan berkas yang sudah ada.

```sh
(
  set -euC
  umask 077
  test ! -e .env.staging
  revision=$(git rev-parse --short=12 HEAD)
  key=$(openssl rand -base64 32)
  sed -e 's/^APP_ENV=.*/APP_ENV=staging/' \
      -e 's|^APP_URL=.*|APP_URL=https://staging.dikabari.my.id|' \
      -e '/^APP_KEY=/d' -e 's/^MAIL_MAILER=.*/MAIL_MAILER=smtp/' \
      -e 's/^SESSION_SECURE_COOKIE=.*/SESSION_SECURE_COOKIE=true/' \
      .env.example > .env.staging
  printf 'APP_KEY=base64:%s\n' "$key" >> .env.staging
  printf 'SITE_ADDRESSES=staging.dikabari.my.id\nRELEASE=rc-%s\nVOLUME_SET=v1\n' "$revision" >> .env.staging
)
```

Lengkapi dengan editor aman. Jangan mengaktifkan pelacakan perintah shell saat menangani rahasia. Pertahankan mode 0600 dan simpan salinan terenkripsi di luar host. Jangan masukkan berkas lingkungan ke Git, lampiran atau log.

| Bidang | Contoh staging | Contoh produksi setelah persetujuan |
| --- | --- | --- |
| Berkas dan `APP_ENV` | `.env.staging`, `staging` | `.env.production` baru, `production` |
| `APP_URL` | `https://staging.dikabari.my.id` | `https://pos.dikabari.my.id` |
| `LANDING_URL` | kosong | `https://dikabari.my.id` |
| `ADMIN_URL` | kosong | `https://admin.dikabari.my.id` |
| `SITE_ADDRESSES` | `staging.dikabari.my.id` | `"dikabari.my.id, pos.dikabari.my.id, admin.dikabari.my.id"` |
| `APP_KEY` | 32 byte acak berformat Laravel | kunci berbeda khusus produksi |
| `RELEASE` | tag berbasis revisi Git, tambah nomor bila membangun ulang | tag rilis unik yang disetujui |
| `VOLUME_SET` | `v1` untuk pemasangan pertama | `v1`, dengan awalan lingkungan berbeda |

- [Kebijakan host](../app/Http/Middleware/WebPolicy.php) dan [otorisasi](../app/Http/Middleware/Access.php) membaca domain yang dikonfigurasi. Dengan satu host semua peran masuk di `/login`. Bila `ADMIN_URL` terisi, masuk sebagai superadmin di host tersebut. Gunakan host `APP_URL` untuk POS, servis dan pelacakan. Pastikan tautan lama tetap dapat dibuka bila berencana mengganti domain.
- Isi `SUPPORT_EMAIL` untuk kontak langganan. Sesuaikan [SMTP](../config/mail.php), termasuk `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_SCHEME` dan `MAIL_PORT`. Contoh TLS langsung ialah `smtps` pada port 465 bila penyedia mendukungnya. Gunakan tanda kutip tunggal untuk nilai literal yang mengandung dolar.
- Selalu gunakan `scripts/compose staging` atau `scripts/compose production`. Pembungkus memeriksa baris `APP_ENV` dan mengatur nama proyek serta berkas lingkungan. Hindari variabel shell `RELEASE` dan `VOLUME_SET` yang mengalahkan isi berkas. Gunakan nilai tag tanpa tanda kutip, satu per baris, untuk perintah di bawah. Jangan mencetak konfigurasi Compose lengkap karena berisi rahasia.
- Compose memaksa SQLite di `/var/www/data/pos.sqlite`, unggahan privat di `/var/www/html/storage/app/private`, SMTP, log stderr, debug nonaktif, sesi terenkripsi serta cookie Secure dan HttpOnly khusus host. Volume database dan unggahan mengikuti `VOLUME_SET`. Volume sertifikat dan konfigurasi Caddy mengikuti nama proyek. Sesi dan cache berkas dapat hilang ketika kontainer aplikasi dibuat ulang. Pertahankan `APP_KEY` antarbuild pada lingkungan yang sama.

## Menyiapkan image staging

Lakukan untuk rilis pertama dan pembaruan. Gunakan tag baru untuk setiap build. Simpan identitas image lama sebelum menarik versi baru. Periksa versi PHP pada image yang baru dibangun sebelum melanjutkan ke migrasi.

```sh
(
  set -eu
  unset RELEASE VOLUME_SET
  tag=$(sed -n 's/^RELEASE=//p' .env.staging)
  test -n "$tag"
  scripts/compose staging config --quiet
  scripts/compose staging pull caddy
  scripts/compose staging build --pull app
  docker run --rm --network none "dikabari-staging:$tag" php --version
  scripts/verify-image.sh "dikabari-staging:$tag"
)
```

## Mulai pertama kali di staging

Pastikan volume baru. Tentukan variabel shell `ADMIN_EMAIL` untuk akun operator uji. [Perintah pembuatan admin](../routes/console.php) meminta kata sandi dan konfirmasi secara tersembunyi. Gunakan terminal interaktif. Jangan menjalankan seeder lokal.

```sh
(
  set -eu
  unset RELEASE VOLUME_SET
  test -n "$ADMIN_EMAIL"
  scripts/compose staging run --rm --no-deps app php artisan migrate --force
  scripts/compose staging run --rm --no-deps app php artisan migrate:status
  scripts/compose staging run --rm --no-deps app php artisan admin:create "$ADMIN_EMAIL"
  scripts/compose staging up -d --no-build --wait --wait-timeout 120
  scripts/compose staging ps
  curl -fsS -H 'Accept: application/json' https://staging.dikabari.my.id/up
)
```

Periksa kedua layanan sehat dan respons eksternal HTTP 200 dengan `{"status":"up"}`. [Pemeriksaan Laravel](../app/Providers/AppServiceProvider.php) membaca konfigurasi platform ID 1 dan tabel `stock_movements`. [Tes kesehatan](../tests/Feature/PublicTest.php) mengharapkan HTTP 500 dan `{"status":"down"}` bila baris platform hilang dan debug nonaktif. Healthcheck Caddy hanya memeriksa API konfigurasi internal. Periksa sendiri TLS, aset, login, SMTP, transaksi dan tabel servis.

## Pembaruan terencana

1. Simpan revisi sumber, image aplikasi dan Caddy beserta ID, konfigurasi dan `VOLUME_SET` lama. Siapkan direktori rilis baru, pertahankan kunci serta volume dan uji image baru. Periksa [migrasi](DATABASE.md) pada salinan terisolasi sebelum jadwal pemeliharaan.
2. Umumkan waktu henti, selesaikan transaksi dan tutup akses. Dari rilis lama buat [cadangan konsisten](BACKUP-RESTORE.md). Biarkan layanan berhenti. Tunda pembaruan jika validasi arsip gagal.
3. Dari rilis baru pastikan proyek dan pasangan volume cocok. Jalankan migrasi sekali, cocokkan status dengan [daftar migrasi](../database/migrations) dan hentikan proses jika ada migrasi tertunda atau galat.

```sh
(
  set -eu
  unset RELEASE VOLUME_SET
  scripts/compose staging config --quiet
  scripts/compose staging run --rm --no-deps app php artisan migrate --force
  scripts/compose staging run --rm --no-deps app php artisan migrate:status
)
```

4. Setelah migrasi terverifikasi, jalankan `scripts/compose staging up -d --no-build --wait --wait-timeout 120`, lalu `scripts/compose staging ps`. Jika Caddyfile berubah, gunakan juga `--force-recreate` pada perintah `up` untuk memastikan konfigurasi dimuat ulang. Uji kesehatan, login, unggahan, jumlah transaksi, stok dan tiket sebelum membuka akses. Catat hasil. Untuk produksi yang telah disetujui, sesuaikan seluruh target, berkas, nama image dan host.

## Rollback

Hentikan akses tulis dan amankan keadaan terkini. Gunakan kembali direktori rilis, image dan konfigurasi lama. Bila skema dan data masih kompatibel, pertahankan volume saat ini. Jika migrasi gagal atau kompatibilitas diragukan, [pulihkan cadangan sebelum migrasi ke volume baru](BACKUP-RESTORE.md) bersama image lama. Rollback migrasi servis dapat menghapus tiket dan uang muka. Hindari `migrate:fresh`, `db:wipe` dan `down -v` pada lingkungan berisi data.

Rekonsiliasi transaksi tunai, QRIS, uang muka, keputusan pelanggan dan penyerahan perangkat yang terjadi sesudah snapshot. Verifikasi kesehatan, sesi, unggahan, stok dan laporan bersama pemilik sebelum membuka kembali. Pertahankan volume lama sampai rekonsiliasi selesai.
