# Cadangan dan pemulihan

Arsip aplikasi berisi basis data SQLite yang konsisten dan direktori unggahan privat. Nama usaha, data penjualan, hash kata sandi dan berkas pedagang bersifat rahasia. Arsip tidak berisi konfigurasi lingkungan, kunci aplikasi, image, sesi, cache, log, atau sertifikat Caddy. Simpan kunci dan konfigurasi di pengelola rahasia yang berbeda, serta catat revisi sumber dan image yang cocok dengan setiap arsip.

## Membuat cadangan

Jadwalkan di luar jam operasional dan sebelum tiap migrasi. Sepakati frekuensi dengan pemilik berdasarkan batas kehilangan transaksi yang dapat diterima. Setiap pengambilan arsip memerlukan waktu henti singkat agar unggahan dan basis data konsisten satu sama lain. Pastikan tidak ada proses aplikasi, migrasi, atau operator lain yang menulis data. Jangan menyalin berkas SQLite yang sedang aktif karena transaksi yang sudah sah bisa masih berada di WAL.

Contoh berikut untuk staging, dari akar rilis. Atur ruang kerja privat di media terenkripsi. Gunakan direktori terpisah untuk produksi dan gunakan target Compose yang sesuai.

```sh
(
  set -eu
  umask 077
  dir="$HOME/dikabari-backups/staging"
  mkdir -p "$dir"
  file="$dir/pos-$(date -u +%Y%m%dT%H%M%SZ).tar.gz"
  test ! -e "$file"
  scripts/compose staging stop caddy app
  scripts/compose staging run --rm -T --no-deps app pos-backup > "$file.part"
  tar -tzf "$file.part" > /dev/null
  mv "$file.part" "$file"
  sha256sum "$file" > "$file.sha256"
  sha256sum -c "$file.sha256"
)
```

Periksa kode keluar. `-T` mempertahankan aliran biner. Jangan menggabungkan stderr ke stdout. Skrip `pos-backup` di dalam image memperoleh kunci eksklusif, memanggil SQLite `.backup`, memeriksa integritas, referensi asing dan keberadaan migrasi, lalu mengarsipkan salinan beserta unggahan. Jika gagal, perlakukan berkas parsial sebagai tidak valid, periksa ruang disk dan izin, pertahankan cadangan terakhir yang valid, dan tangguhkan pembaruan. Setelah cadangan rutin atau kegagalan yang tidak mengubah data asli, pulihkan layanan semula. Saat melakukan migrasi atau pemulihan, tunggu hingga prosedur itu selesai.

```sh
scripts/compose staging up -d --no-build --wait --wait-timeout 120
curl -fsS -H 'Accept: application/json' https://staging.dikabari.my.id/up
```

## Salinan di luar server

1. Enkripsi salinan di server sebelum mengirimnya. Contoh berikut memakai `age` dan kunci publik penerima terpisah. Tentukan `FILE` sebagai jalur arsip lengkap, `AGE_RECIPIENT` sebagai kunci publik tim pemulihan, dan `OFFSITE` sebagai tujuan SSH yang telah diverifikasi. Simpan kunci privat di luar server aplikasi.
2. Gunakan penyimpanan privat dengan akses tulis terbatas dan retensi yang tidak bisa dipersingkat oleh akun aplikasi. Pisahkan staging dan produksi. Catat checksum di lokasi tepercaya atau tandatangani metadata agar perubahan dapat dideteksi. SHA-256 sendiri tidak membuktikan asal arsip.

```sh
(
  set -eu
  umask 077
  age -r "$AGE_RECIPIENT" -o "$FILE.age" "$FILE"
  cd "$(dirname "$FILE")"
  name=$(basename "$FILE.age")
  sha256sum "$name" > "$name.sha256"
  scp "$name" "$name.sha256" "$OFFSITE"
)
```

3. Di tujuan, verifikasi checksum terhadap catatan tepercaya dan uji dekripsi dengan `age -d -i "$AGE_IDENTITY" -o "$RESTORE_FILE" "$ENCRYPTED_FILE"` di ruang kerja terenkripsi. Pilih nama keluaran baru. Batasi masa simpan berkas terbuka. Pastikan menit terakhir penjualan tercakup sesuai kebijakan pemilik. Pantau umur cadangan terakhir yang berhasil.
4. Uji pemulihan berkala di mesin terisolasi. Catat durasi pemulihan, ukuran, waktu snapshot, versi image dan hasil pengecekan transaksi serta unggahan. Jangan mengirim salinan produksi ke staging.

## Pemulihan tanpa menimpa data

Gunakan hanya arsip yang sumber dan keutuhannya sudah diverifikasi. Perlakukan arsip sebagai input tepercaya karena skrip mengekstrak tar. Simpan data saat ini jika masih dapat dibaca. Sediakan ruang kosong untuk ekstraksi sementara serta kedua volume baru. Gunakan rilis, `APP_KEY`, konfigurasi dan versi skema yang cocok dengan cadangan.

1. Hentikan penulisan dan catat nilai `VOLUME_SET` sekarang. Jalankan `scripts/compose staging stop caddy app`.
2. Pilih nilai `VOLUME_SET` yang benar-benar baru dalam `.env.staging`, misalnya `restore-20260101-01`. Pastikan shell tidak memiliki variabel dengan nama sama. Jangan menjalankan migrasi sebelum mengimpor arsip.
3. Tetapkan `RESTORE_FILE` ke jalur arsip tar.gz yang sudah didekripsi dan diverifikasi, kemudian jalankan langkah berikut.

```sh
(
  set -eu
  scripts/compose staging config --quiet
  scripts/compose staging run --rm -T --no-deps app pos-restore < "$RESTORE_FILE"
  scripts/compose staging run --rm -T --no-deps app php artisan migrate:status
)
```

Skrip menolak volume berisi data, mengunci penulis, memeriksa tipe berkas, integritas SQLite, relasi dan migrasi, kemudian menyalin unggahan dan basis data. Bila gagal karena ruang disk atau data rusak, pertahankan aplikasi berhenti, perbaiki akar masalah dan pilih pasangan volume kosong baru. Pastikan semua migrasi rilis yang diharapkan tercatat. Untuk memperbarui skema ikuti [prosedur rilis](DEPLOYMENT.md) terpisah.

4. Dengan akses publik tetap dibatasi, jalankan `scripts/compose staging up -d --no-build --wait --wait-timeout 120`. Periksa `/up`, akses akun, foto privat, jumlah transaksi, stok, mutasi, saldo sif, laba kotor dan transaksi terakhir. Rekonsiliasi perubahan sejak waktu arsip sebelum membuka akses. Saat menangani insiden keamanan, batalkan token dan ubah kredensial yang berpotensi kembali aktif.
5. Jika hasilnya tidak sesuai, hentikan kedua layanan, kembalikan `VOLUME_SET` dan image semula lalu mulai ulang. Hindari penghapusan volume hingga data diverifikasi pemilik. Jangan menggunakan `docker compose down -v` atau pemangkasan volume otomatis.
