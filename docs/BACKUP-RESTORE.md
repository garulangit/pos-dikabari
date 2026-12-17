# Cadangan dan pemulihan

[Skrip cadangan](../scripts/backup.sh) dan [skrip pemulihan](../scripts/restore.sh) dipasang sebagai `pos-backup` dan `pos-restore` di [image aplikasi](../Dockerfile). Jalankan keduanya melalui [Compose](../compose.yaml). Arsip tar.gz berisi `pos.sqlite` dan direktori unggahan `private/`. Perlakukan seluruh arsip sebagai rahasia. Isinya mencakup hash kata sandi, transaksi, kontak pelanggan, foto, nomor seri, catatan internal, uang muka serta token pelacakan dan persetujuan servis.

Kompresi tar.gz tidak mengenkripsi isi arsip. Arsip tidak berisi konfigurasi lingkungan, kunci aplikasi, image, sesi, cache, log, atau sertifikat Caddy. Simpan kunci dan konfigurasi di pengelola rahasia yang berbeda, serta catat revisi sumber dan image yang cocok dengan setiap arsip.

## Membuat cadangan

Jadwalkan di luar jam operasional dan sebelum tiap migrasi. Sepakati frekuensi dengan pemilik berdasarkan batas kehilangan transaksi yang dapat diterima. Setiap pengambilan arsip memerlukan waktu henti singkat agar unggahan dan basis data konsisten satu sama lain. Pastikan tidak ada proses aplikasi, migrasi, atau operator lain yang menulis data. Jangan menyalin berkas SQLite yang sedang aktif karena transaksi yang sudah sah bisa masih berada di WAL.

Contoh berikut untuk staging, dari akar rilis yang sedang berjalan. Periksa [konfigurasi lingkungan](DEPLOYMENT.md), kosongkan variabel shell `RELEASE` dan `VOLUME_SET` dengan `unset RELEASE VOLUME_SET`, lalu pastikan pasangan volume saat ini benar. Gunakan ruang kerja privat di media terenkripsi. Pisahkan lokasi penyimpanan dan target Compose produksi. Untuk basis data berukuran besar, sediakan ruang sementara di dalam kontainer untuk salinan SQLite.

```sh
(
  set -eu
  umask 077
  dir="$HOME/dikabari-backups/staging"
  mkdir -p "$dir"
  file="$dir/pos-$(date -u +%Y%m%dT%H%M%SZ).tar.gz"
  test ! -e "$file"
  test ! -e "$file.part"
  test ! -e "$file.sha256"
  scripts/compose staging stop caddy app
  scripts/compose staging run --rm -T --no-deps app pos-backup > "$file.part"
  tar -tzf "$file.part" > /dev/null
  mv "$file.part" "$file"
  sha256sum "$file" > "$file.sha256"
  sha256sum -c "$file.sha256"
  printf '%s\n' "$file"
)
```

Periksa kode keluar. `-T` mempertahankan aliran biner. Jangan menggabungkan stderr ke stdout. Skrip `pos-backup` menolak operasi bila kunci `/var/www/data/pos.lock` dipegang Apache. Perintah Artisan terpisah tidak otomatis mengambil kunci tersebut. Setelah memperoleh kunci, skrip memanggil SQLite `.backup`, menjalankan `integrity_check` dan `foreign_key_check`, memeriksa keberadaan setidaknya satu baris migrasi lalu mengarsipkan salinan beserta unggahan. Skrip tidak membandingkan skema dengan semua migrasi rilis.

Jika gagal, perlakukan berkas parsial sebagai tidak valid, periksa ruang disk dan izin, pertahankan cadangan terakhir yang valid, dan tangguhkan pembaruan. Setelah cadangan rutin atau kegagalan yang tidak mengubah data asli, pulihkan layanan semula. Saat melakukan migrasi atau pemulihan, tunggu hingga prosedur itu selesai.

```sh
scripts/compose staging up -d --no-build --wait --wait-timeout 120
curl -fsS -H 'Accept: application/json' https://staging.dikabari.my.id/up
```

## Salinan di luar server

1. Enkripsi salinan di server sebelum mengirimnya. Contoh berikut memakai `age` dan kunci publik penerima terpisah. Tetapkan `FILE` ke jalur lengkap yang dicetak pada akhir langkah cadangan, `AGE_RECIPIENT` sebagai kunci publik tim pemulihan, dan `OFFSITE` sebagai tujuan SSH yang telah diverifikasi. Gunakan tujuan berbentuk `pengguna@host:/lokasi-privat/` dengan direktori yang telah disiapkan. Simpan kunci privat di luar server aplikasi.
2. Gunakan penyimpanan privat dengan akses tulis terbatas dan retensi yang tidak bisa dipersingkat oleh akun aplikasi. Pisahkan staging dan produksi. Catat checksum di lokasi tepercaya atau tandatangani metadata agar perubahan dapat dideteksi. SHA-256 sendiri tidak membuktikan asal arsip.

```sh
(
  set -eu
  umask 077
  test -s "$FILE"
  test ! -e "$FILE.age"
  sha256sum -c "$FILE.sha256"
  age -r "$AGE_RECIPIENT" -o "$FILE.age" "$FILE"
  cd "$(dirname "$FILE")"
  name=$(basename "$FILE.age")
  sha256sum "$name" > "$name.sha256"
  scp "$name" "$name.sha256" "$OFFSITE"
)
```

3. Di direktori tujuan, verifikasi checksum berkas terenkripsi terhadap catatan tepercaya. Siapkan `AGE_IDENTITY` (berkas kunci privat), `ENCRYPTED_FILE` (arsip terenkripsi) dan `RESTORE_FILE` (jalur keluaran). Uji dekripsi dengan `age -d -i "$AGE_IDENTITY" -o "$RESTORE_FILE" "$ENCRYPTED_FILE"` di ruang kerja terenkripsi. Pilih nama keluaran baru. Cocokkan SHA-256 hasil dekripsi dengan catatan asli arsip tar.gz. Batasi masa simpan berkas terbuka. Pastikan menit terakhir penjualan tercakup sesuai kebijakan pemilik. Pantau umur cadangan terakhir yang berhasil.
4. Uji pemulihan berkala di mesin terisolasi. Catat durasi pemulihan, ukuran, waktu snapshot, versi image dan hasil pengecekan transaksi serta unggahan. Jangan mengirim salinan produksi ke staging.

## Pemulihan tanpa menimpa data

Gunakan hanya arsip yang sumber dan keutuhannya sudah diverifikasi. Perlakukan arsip sebagai input tepercaya karena skrip mengekstrak tar. Simpan data saat ini jika masih dapat dibaca. Sediakan ruang kosong untuk ekstraksi sementara serta kedua volume baru. Gunakan rilis, `APP_KEY`, konfigurasi dan versi skema yang cocok dengan cadangan.

1. Hentikan penulisan dan catat nilai `VOLUME_SET` sekarang. Jalankan `scripts/compose staging stop caddy app`.
2. Pilih nilai `VOLUME_SET` yang benar-benar baru dalam `.env.staging`, misalnya `restore-uji-01`. Pilihan ini mengganti volume database dan unggahan sekaligus, sementara sertifikat dan konfigurasi Caddy tetap pada proyek yang sama. Pastikan shell tidak memiliki variabel dengan nama sama. Jangan menjalankan migrasi sebelum mengimpor arsip.
3. Tetapkan `RESTORE_FILE` ke jalur arsip tar.gz yang sudah didekripsi dan diverifikasi, kemudian jalankan langkah berikut.

```sh
(
  set -eu
  unset RELEASE VOLUME_SET
  test -s "$RESTORE_FILE"
  scripts/compose staging config --quiet
  scripts/compose staging run --rm -T --no-deps app pos-restore < "$RESTORE_FILE"
  scripts/compose staging run --rm -T --no-deps app php artisan migrate:status
)
```

Skrip menolak volume berisi data, mengunci penulis, memeriksa tipe berkas, integritas SQLite, relasi dan migrasi, kemudian menyalin unggahan dan basis data. Bila gagal karena ruang disk atau data rusak, pertahankan aplikasi berhenti, perbaiki akar masalah dan pilih pasangan volume kosong baru. Pastikan semua migrasi rilis yang diharapkan tercatat. Untuk memperbarui skema ikuti [prosedur rilis](DEPLOYMENT.md) terpisah.

4. Dengan akses publik tetap dibatasi, jalankan `scripts/compose staging up -d --no-build --wait --wait-timeout 120`. Periksa `/up`, akses akun, foto privat, jumlah transaksi, stok, mutasi, saldo sif, laba kotor dan transaksi terakhir. Cocokkan juga tiket terbuka, uang muka, keputusan pelanggan, garansi dan serah terima. Pemulihan bisa mengaktifkan kembali akun lama atau tautan penawaran yang sudah dipakai sesudah arsip dibuat. Batasi akses hingga risiko tersebut ditinjau dan perbedaan direkonsiliasi bersama pemilik. Tidak ada perintah khusus di [konsol aplikasi](../routes/console.php) untuk mencabut semua tautan servis. Rotasi `APP_KEY` saja tidak membatalkan token yang tersimpan di [tabel tiket](../database/migrations/2026_02_01_000003_create_repair_tickets.php).
5. Jika hasilnya tidak sesuai, hentikan kedua layanan, kembalikan `VOLUME_SET` dan image semula lalu mulai ulang. Hindari penghapusan volume hingga data diverifikasi pemilik. Jangan menggunakan `docker compose down -v` atau pemangkasan volume otomatis.

## Bukti dan batas verifikasi

[Verifikasi image](../scripts/verify-image.sh) menguji penolakan saat aplikasi aktif, satu putaran cadangan dan pemulihan lokal, serta penolakan volume berisi data. Jadwal otomatis, enkripsi, pengiriman eksternal, retensi, pemulihan penuh dari luar server dan target waktu pemulihan perlu disiapkan dan diuji operator. Catat hasil pada [serah terima staging](STAGING-HANDOFF.md).
