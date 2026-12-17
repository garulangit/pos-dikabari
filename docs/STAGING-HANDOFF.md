# Serah terima ke Muse — DIKABARI POS 1.0.0

**Target uji** adalah `staging.dikabari.my.id`. Belum ada pemasangan ke VPS, perubahan DNS, penerbitan sertifikat, atau persetujuan rilis produksi dari pekerjaan pengembangan ini. Muse menyiapkan infrastruktur, menguji keamanan dan beban, lalu melaporkan bukti ke pemilik. Persetujuan eksplisit pemilik diperlukan sebelum produksi.

## Persiapan dan peluncuran

1. Catat revisi yang diuji. Siapkan Linux, Docker dengan Compose v2 dan BuildKit, OpenSSL, curl, SSD lokal dan akses log privat. Sebagai titik awal uji kapasitas sediakan 2 vCPU, RAM 2 GB dan ruang 20 GB atau lebih sesuai data. Arahkan DNS staging ke mesin uji. Buka hanya akses administrasi terbatas, TCP 80/443 dan opsional UDP 443. Jangan mengekspos port 8080 maupun 2019.
2. Ikuti [panduan rilis](DEPLOYMENT.md) untuk membuat `.env.staging` dengan izin 0600 dan `APP_KEY` khusus yang acak. Gunakan `APP_ENV=staging`, `APP_URL=https://staging.dikabari.my.id`, `SITE_ADDRESSES=staging.dikabari.my.id`, `RELEASE=1.0.0-rc1` dan `VOLUME_SET=v1`. Kosongkan `ADMIN_URL` dan `LANDING_URL` karena staging satu host. Atur email kontak, SMTP khusus uji, TLS, dan pengirim. Produksi menggunakan konfigurasi, proyek Compose, kunci, basis data, sertifikat dan unggahan terpisah.
3. Jalankan perintah dari akar rilis. Isi variabel shell `ADMIN_EMAIL` dengan alamat operator uji, lalu masukkan kata sandi unik melalui prompt tersembunyi saat pembuatan superadmin. Gunakan akun ini hanya pada staging. Jangan memuat data demo atau data nyata pedagang.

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
curl -fsS -H 'Accept: application/json' https://staging.dikabari.my.id/up
```

Pastikan kedua layanan sehat, semua migrasi tercatat, dan endpoint memberi HTTP 200 dengan status `up`. Periksa sertifikat, pengalihan HTTP ke HTTPS, halaman utama dan aset. Masuk via `/login`, lalu verifikasi `/admin`, harga awal Rp35.000 per bulan dan masa uji coba awal 14 hari.

## Daftar uji fungsional

- [ ] Buat dua usaha fiktif dengan pemilik berbeda, masing-masing dengan akun kasir sendiri. Periksa logo, alamat, kontak, footer struk, status dan perubahan kata sandi. Uji email pemulihan hingga tautan terpakai dan kedaluwarsa.
- [ ] Buat produk seharga Rp15.000, modal Rp6.000 dan stok 10. Masukkan varian serta tambahan. Uji harga berbeda, stok masuk, koreksi, ambang rendah, batas stok negatif, foto privat dan arsip.
- [ ] Buka sif tunai Rp100.000. Jual dua unit tanpa tambahan dengan diskon Rp2.000 dan bayar Rp50.000. Pastikan nilai transaksi Rp28.000, kembalian Rp22.000, stok 8, HPP Rp12.000 dan laba kotor Rp16.000.
- [ ] Jual satu unit Rp15.000 via QRIS manual. Periksa sistem menolak tanpa konfirmasi dan saldo fisik tetap Rp128.000. Cetak ulang struk 58 dan 80 mm di perangkat sasaran. Periksa isi berbagi WhatsApp sebelum mengirim.
- [ ] Tutup sif tadi dengan Rp127.000 aktual. Periksa selisih minus Rp1.000. Dari sif aktif pemilik yang berbeda dengan saldo awal cukup, kembalikan transaksi tunai pertama. Stok menjadi 9. Sif lama tetap tertutup dan kas sif pemilik turun Rp28.000. Pada laporan tanggal asli tersisa omzet Rp15.000, HPP Rp6.000, laba kotor Rp9.000.
- [ ] Ulangi permintaan yang sama setelah gangguan koneksi. Periksa hanya ada satu penjualan atau satu pengembalian dan satu mutasi stok per baris. Coba pembatalan penjualan terpisah dan pengembalian lintas hari. Cocokkan CSV, ringkasan, penjualan per kasir, metode pembayaran dan riwayat audit.
- [ ] Uji perpanjangan, kedaluwarsa, penangguhan, aktivasi ulang, harga serta masa uji coba baru. Pastikan perubahan tidak membuka akses antarusaha.
- [ ] Coba tampilan ponsel, tablet, desktop, pemasangan PWA dan printer fisik. Putuskan jaringan saat membayar. Pastikan penjualan tidak difinalisasi secara luring. Periksa ulang riwayat setelah tersambung.

## Pemeriksaan tambahan untuk branch servis

- [ ] Siapkan cadangan, jalankan migrasi dan periksa bahwa toko yang sudah ada tidak langsung mengaktifkan fitur servis. Jangan melakukan rollback migrasi setelah toko mencatat tiket karena tabel tiket dan uang muka akan terhapus. Pulihkan cadangan yang sesuai untuk latihan rollback.
- [ ] Jalankan [contoh servis TV](SERVIS.md) dengan dua perangkat. Gunakan nomor uji, cetak nota dan pindai QR. Periksa bahwa hasilnya hanya membuka pelacakan dan bahwa tautan persetujuan yang diganti tidak lagi berlaku.
- [ ] Periksa log proksi dan aplikasi untuk memastikan URL pelanggan tidak terekam. Pastikan tiket, foto dan detail biaya tidak dapat dibuka dari toko lain. Uji pengembalian uang muka, pelunasan lintas sif, pengembalian penuh dan stok akhir.

## Keamanan dan kinerja

- [ ] Pastikan debug dan akun demo tidak aktif. Periksa cookie Secure, HttpOnly dan SameSite, proteksi CSRF, pembatasan login, penolakan kata sandi salah, sesi yang dicabut dan pembatalan tautan pemulihan yang telah digunakan.
- [ ] Pastikan pemilik tidak dapat membaca atau mengubah data usaha lain melalui URL, unggahan, unduhan, laporan atau tindakan kasir. Periksa respons kasir tidak memuat harga modal. Pastikan superadmin tidak dapat melihat laporan usaha.
- [ ] Uji penolakan unggahan yang bukan gambar, gambar terlalu besar dan tampilan aman teks bebas pada struk serta CSV. Periksa log dan cache PWA tidak menyimpan data sensitif. Verifikasi host admin terpisah di lingkungan uji ekuivalen sebelum rilis produksi.
- [ ] Jalankan dua kasir bersamaan pada stok terakhir. Pastikan stok, uang, riwayat dan laporan konsisten. Ukur waktu respons persentil 95, permintaan gagal, penggunaan RAM, ruang disk dan pertumbuhan WAL pada volume data sasaran. Catat kapasitas aktual.
- [ ] Uji restart kontainer, pemulihan cadangan, rollback dan pemantauan layanan. Simpan bukti tersensor tanpa data pelanggan, token atau kata sandi.

## Cadangan, pemulihan dan rollback

Ikuti [prosedur lengkap](BACKUP-RESTORE.md) sebelum setiap migrasi. Hentikan Caddy dan aplikasi, buat arsip di media privat, verifikasi hash dan enkripsi salinan di luar server. Contoh singkat ini mengasumsikan variabel `ARCHIVE` menunjuk nama baru di lokasi privat.

```sh
umask 077
scripts/compose staging stop caddy app
scripts/compose staging run --rm -T --no-deps app pos-backup > "$ARCHIVE"
tar -tzf "$ARCHIVE" > /dev/null
sha256sum "$ARCHIVE" > "$ARCHIVE.sha256"
```

Jangan lanjut bila salah satu perintah gagal. Untuk latihan pemulihan catat nama pasangan volume lama lalu ubah `VOLUME_SET` di `.env.staging` ke nama baru yang kosong. Gunakan arsip tepercaya dan image rilis yang cocok.

```sh
sha256sum -c "$ARCHIVE.sha256"
scripts/compose staging run --rm -T --no-deps app pos-restore < "$ARCHIVE"
scripts/compose staging run --rm --no-deps app php artisan migrate:status
scripts/compose staging up -d --no-build --wait --wait-timeout 120
```

Periksa kesehatan, jumlah transaksi, foto, stok dan saldo. Bila gagal, hentikan layanan, kembalikan image dan konfigurasi sebelumnya serta pasangan volume asli yang kompatibel. Jika skema berubah, pulihkan arsip sebelum migrasi ke volume kosong lain. Rekonsiliasi transaksi sesudah waktu snapshot sebelum menerima penjualan. Hindari penghapusan volume.

## Batasan dan keputusan rilis

SQLite WAL memerlukan disk lokal dan satu penulis pada satu waktu. Cadangan terkoordinasi memerlukan waktu henti. Penggantian kontainer dapat mengakhiri sesi. Pembayaran QRIS dan langganan dicatat manual. Pembatalan serta pengembalian penuh memerlukan sif pemilik. Stok dihitung per produk. Penjualan memerlukan jaringan. Laba kotor belum mencakup biaya operasional. Dokumen hukum memerlukan tinjauan pemilik.

Catat hasil, versi image, waktu pemulihan, batas beban, temuan keamanan dan keputusan pemilik. Pengujian lokal kontainer tidak memverifikasi DNS publik, HTTPS ACME nyata, pengiriman SMTP, pencetakan fisik, penyimpanan di luar server maupun kapasitas VPS.
