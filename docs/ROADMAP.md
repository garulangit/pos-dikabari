# Status, risiko dan keputusan berikutnya

Dokumen ini merangkum temuan pada [basis audit](PROJECT_CONTEXT.md#ruang-lingkup-dan-versi). Lihat [changelog](../CHANGELOG.md) untuk riwayat dan [katalog](FEATURES.md) untuk fitur yang dapat dicoba.

## Status implementasi

| Kategori | Kondisi yang dapat dibuktikan |
| --- | --- |
| Diimplementasikan | Kasir, katalog, stok, sif, laporan, pengaturan usaha, akun, langganan manual, servis opsional dan portal pelanggan tersedia di main. [1.0.2](RELEASE-1.0.2.md) menambah draf kasir, tema dan bantuan saat offline di cabang fitur. Periksa [cakupan tes](TESTING.md) untuk batas verifikasi. |
| Eksperimental | Tidak ditemukan fitur dengan penanda eksperimental resmi. Servis memakai sakelar per toko. |
| Deprecated | Tidak ditemukan pemberitahuan penghentian fitur produk. Galeri lama telah dikonsolidasikan ke [FEATURES.md](FEATURES.md). |
| Direncanakan untuk verifikasi | [Serah terima staging](STAGING-HANDOFF.md) menyediakan daftar pemeriksaan sebelum keputusan rilis. Hasil di server tujuan dan tanggal rilis belum dikonfirmasi. |

## Keputusan pemilik sebelum rilis

| Keputusan | Bukti yang perlu disiapkan |
| --- | --- |
| Revisi yang akan dirilis dan toko yang boleh mengaktifkan servis | Tinjau perubahan dari versi terpasang, hasil CI, latihan migrasi dan penjualan pada toko dengan modul aktif serta nonaktif. |
| Domain, operator dan kontak dukungan | Tetapkan host aplikasi, admin dan beranda, SMTP, kontak langganan, jalur insiden, tarif dan masa uji. Uji reset kata sandi pada masing-masing host. |
| Privasi pelanggan | Tinjau draf [halaman hukum](../resources/views/legal.blade.php), persetujuan berbagi WhatsApp, retensi foto dan tiket, serta prosedur pencabutan tautan pelacakan. |
| Batas kehilangan data dan waktu pemulihan | Tentukan frekuensi cadangan, retensi, enkripsi dan target waktu layanan pulih. Latih [pemulihan](BACKUP-RESTORE.md) dan rekonsiliasi pembayaran yang terjadi sesudah cadangan. |
| Perangkat dan beban toko | Validasi printer 58/80 mm, pemindai, jaringan kasir, instalasi PWA, pembayaran manual dan kapasitas penulisan serentak pada perangkat sasaran. |

## Batas teknis dan utang yang perlu dipantau

- **Tautan privat.** Token pelacakan tidak memiliki waktu kedaluwarsa tersendiri. Tautan penawaran berlaku tiga hari dan dapat gugur lebih awal. Simulasi pemulihan perlu memeriksa apakah tautan atau keputusan lama kembali berlaku. Rujuk [keamanan portal](SECURITY.md#pelacakan-pelanggan).
- **Isolasi data.** Cakupan usaha pada Eloquent dipanggil eksplisit. Setiap tambahan endpoint memerlukan uji lintas usaha. [Kebijakan CSP](../app/Http/Middleware/WebPolicy.php) masih mengizinkan `unsafe-eval` dan `unsafe-inline` pada direktif terkait. Uji perubahan kebijakan terhadap Alpine, Livewire dan cetak.
- **Koneksi dan pembayaran.** Cache PWA terbatas pada aset statis. Draf dan permintaan pembayaran yang belum pasti disimpan terenkripsi di perangkat pada 1.0.2. Finalisasi tetap memerlukan server. Periksa riwayat setelah memuat ulang. QRIS dan pengembalian dana perlu rekonsiliasi eksternal oleh petugas.
- **Kapasitas dan ketersediaan.** SQLite WAL mengizinkan satu penulis pada satu waktu. [Pemeriksaan kesehatan](../app/Providers/AppServiceProvider.php) hanya menyentuh sebagian skema. Belum ada angka kapasitas produksi yang terverifikasi. Ukur latensi penulisan, kunci dan pertumbuhan unggahan sebelum mengubah arsitektur.

## Opsi yang belum disepakati

Akun teknisi terpisah, notifikasi otomatis, finalisasi transaksi offline dan integrasi pembayaran otomatis belum diimplementasikan. Menjalankan aplikasi langsung di Cloudflare Workers juga memerlukan rancangan runtime, penyimpanan, sesi dan transaksi yang berbeda dari [paket PHP saat ini](DEPLOYMENT.md). Usulan tersebut belum memiliki komitmen atau jadwal.
