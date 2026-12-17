# Berkontribusi pada DIKABARI POS

Repositori ini privat dan menggunakan [lisensi proprieter](LICENSE). Gunakan akun yang memiliki akses. Simpan laporan, data uji dan diskusi di tempat yang disetujui pemilik. Untuk dugaan kebocoran, ikuti [panduan keamanan](docs/SECURITY.md).

## Sebelum mengubah kode

1. Baca [panduan kerja](AGENTS.md) dan [konteks proyek](docs/PROJECT_CONTEXT.md). Ikuti [instalasi lokal](README.md#instalasi-lokal) atau [panduan pengembangan](docs/PENGEMBANGAN.md).
2. Periksa `git status --short --branch` dan `git diff`. Pertahankan perubahan yang sudah ada. Pastikan basis pekerjaan mencakup fitur yang hendak diubah. Untuk pekerjaan baru yang terpisah, gunakan cabang topik dari basis yang disepakati. Lanjutkan di cabang tugas bila sudah tersedia.
3. Nyatakan perilaku sekarang, perubahan yang diminta, siapa yang terpengaruh dan cara menguji hasil. Untuk bug, simpan contoh minimal dengan data uji dan tambahkan tes regresi.

## Implementasi dan pengujian

- Ikuti [.editorconfig](.editorconfig) dan konvensi file di sekitar perubahan. Pisahkan validasi permintaan, otorisasi, perubahan data dan presentasi. Letakkan operasi lintas tabel dalam transaksi. Gunakan [peta modul](docs/ARCHITECTURE.md) dan [aturan keamanan](docs/SECURITY.md).
- Jangan menyertakan pemformatan massal, peningkatan dependensi atau perubahan perilaku di luar lingkup. Bila dependensi berubah, sertakan lockfile terkait, periksa audit dan lisensi aset pihak ketiga.
- Untuk perubahan [skema](docs/DATABASE.md), gunakan migrasi baru agar instalasi lama dapat ditingkatkan. Uji pada database kosong dan salinan terisolasi. Jelaskan dampak terhadap data lama, waktu henti dan cara pemulihan.
- Jalankan tes yang sesuai lalu [rangkaian penuh](docs/TESTING.md) untuk perubahan aplikasi. Perubahan visual perlu pengujian peran, ukuran layar dan cetak yang terkait. Jangan menggunakan data atau akun produksi.

## Menjaga dokumentasi

| Perubahan | Perbarui |
| --- | --- |
| Menu, formulir atau alur | [Panduan pengguna](docs/PANDUAN-PENGGUNA.md) atau [servis](docs/SERVIS.md), [katalog visual](docs/FEATURES.md) dan cuplikan README yang terdampak |
| Izin, perhitungan, skema atau penyimpanan | Dokumen teknis terkait dan tes isolasi atau integritas |
| Operasi, konfigurasi atau CI | Contoh aman [lingkungan](.env.example), panduan deployment, pemulihan atau tes sesuai perubahan |
| Fitur atau perbaikan yang dialami pengguna | Bagian **Belum dirilis** di [changelog](CHANGELOG.md) dengan catatan migrasi bila perlu |

Gunakan tautan relatif, periksa fragmen judul dan kapitalisasi path di Linux. Untuk gambar, jalankan build lokal dengan data fiktif di penyimpanan sementara. Gunakan peramban tanpa bilah alat, tunggu font dan gambar termuat, lalu cek tata letak desktop dan ponsel. Tutup semua token atau QR privat. Simpan WebP yang terbaca di `docs/screenshots/<modul>/`, sertakan teks alternatif dan hapus aset dokumentasi yang sudah diganti setelah memeriksa pemakainya. [Pratinjau publik](public/previews) dipakai halaman aplikasi. Jangan hapus saat memperbarui galeri. Tandai bagian yang baru diverifikasi melalui kode atau templat.

## Review dan pengiriman

```sh
git status --short --branch
git diff --check
git diff --stat
git diff
```

Pilih berkas tugas secara eksplisit untuk staging. Periksa `git diff --cached --check`, `git diff --cached --stat` dan `git diff --cached`. Buka gambar secara visual. Tulis pesan commit yang menyebut perubahan dan lingkupnya. Hindari menulis ulang riwayat bersama.

Periksa aturan cabang di GitHub sebelum push. Ikuti kewajiban pull request bila berlaku. Untuk usulan penggabungan, cantumkan tujuan, dampak per peran, bukti pengujian, tangkapan layar aman, risiko dan prosedur pemulihan. [CI](.github/workflows/ci.yml) berjalan saat push dan pull request. Cocokkan SHA di remote dengan commit lokal dan baca hasil CI untuk SHA tersebut. Penggabungan atau [rilis produksi](docs/DEPLOYMENT.md) memerlukan keputusan terpisah.
