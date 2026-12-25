# Database dan penyimpanan

[Arsitektur dan aturan bisnis](ARCHITECTURE.md) · [Keamanan](SECURITY.md) · [Cadangan dan pemulihan](BACKUP-RESTORE.md)

## Konfigurasi dan batas operasi

[Konfigurasi database](../config/database.php) menggunakan SQLite. Secara lokal, berkas bawaan berada di `database/database.sqlite`. `DB_DATABASE` dapat menunjuk ke jalur absolut lain. [Compose](../compose.yaml) menggunakan `/var/www/data/pos.sqlite` pada volume `database` terpisah per lingkungan dan `VOLUME_SET`.

- Pertahankan foreign key aktif, mode jurnal WAL, batas tunggu 10.000 ms dan transaksi `IMMEDIATE`. Dengan konfigurasi ini Laravel menjalankan `BEGIN IMMEDIATE TRANSACTION` untuk memulai transaksi SQLite. Transaksi penulisan berikutnya harus menunggu meski transaksi pertama masih membaca.
- Gunakan disk lokal dengan satu instance aplikasi. Jaga transaksi singkat dan hindari akses jaringan di dalam transaksi. `lockForUpdate()` di kode tidak memberi SQLite penguncian per baris.
- Konfigurasi koneksi lain tersedia dalam kerangka Laravel. Portabilitas skema dan perilaku transaksi ke PostgreSQL atau MySQL belum diverifikasi. Uji ulang indeks parsial, kunci asing gabungan, pencarian, waktu lokal, laporan dan konkurensi sebelum mengganti mesin.

## Urutan migrasi

Sumber skema adalah [sebelas migrasi](../database/migrations). Laravel juga membuat tabel `migrations` untuk mencatat batch. Pada database SQLite baru ada 22 tabel termasuk `migrations`, di luar tabel internal SQLite.

| Urutan | Migrasi | Isi dan batasan |
| --- | --- | --- |
| 1 | [Akun dan platform](../database/migrations/0001_01_01_000000_create_users_table.php) | `platforms` berisi baris pengaturan ID 1 dengan nilai awal Rp35.000 dan 14 hari. `merchants` menyimpan profil, struk, aturan stok dan masa akses. `users` menyimpan peran serta versi sesi. `password_reset_tokens` memakai email sebagai kunci. `audit_logs` mencatat tindakan, rincian JSON, waktu, usaha dan pelaku bila tersedia. |
| 2 | [Cache](../database/migrations/0001_01_01_000001_create_cache_table.php) | `cache`, `cache_locks`. Konfigurasi contoh memakai cache berkas. |
| 3 | [Antrean](../database/migrations/0001_01_01_000002_create_jobs_table.php) | `jobs`, `job_batches`, `failed_jobs`. Konfigurasi contoh menjalankan pekerjaan secara sinkron. |
| 4 | [POS](../database/migrations/2026_01_01_000000_create_pos_tables.php) | `products`, `shifts`, `sales`, `sale_items`, `stock_movements`. Baris penjualan menyalin nama, harga, modal, opsi dan status pelacakan stok saat transaksi. |
| 5 | [Indeks detail penjualan](../database/migrations/2026_01_02_000000_index_sale_items.php) | Menambah indeks `(merchant_id, sale_id)` pada `sale_items`. |
| 6 | [Jenis katalog](../database/migrations/2026_02_01_000001_add_catalog_kinds.php) | Menambah `kind` pada produk dan baris penjualan. Data lama menggunakan `product`. Jenis lain adalah `service` dan `part`. Produk mendapat `flexible_price` dengan nilai awal nonaktif. |
| 7 | [Konfigurasi servis](../database/migrations/2026_02_01_000002_add_repair_settings.php) | Menambah pengaturan servis pada `merchants` dan tabel `repair_technicians`. Modul nonaktif secara bawaan. Label, jenis barang dan kolom tambahan disimpan sebagai JSON. |
| 8 | [Pelanggan dan tiket](../database/migrations/2026_02_01_000003_create_repair_tickets.php) | `repair_customers`, `repair_tickets`, `repair_events`, `repair_quote_history`. Penawaran terbaru berada di tiket. Versi yang diganti disimpan per tiket dan versi tanpa menyertakan token persetujuan. |
| 9 | [Uang muka](../database/migrations/2026_02_01_000004_create_repair_deposits.php) | Menambah `repair_reference`, `deposit`, `deposit_method` pada `sales`. Tabel `repair_deposits` menghubungkan tiket, penerima, sif, pelunasan dan pengembalian bila ada. |
| 10 | [Pendaftaran](../database/migrations/2026_12_18_000001_registration.php) | Username unik, email opsional, persetujuan usaha dan batas diskon kasir. |
| 11 | [QRIS](../database/migrations/2026_12_19_000001_add_qris_image_to_merchants.php) | Menambah jalur privat opsional `merchants.qris_image`. |

## Relasi yang harus dipertahankan

- **Isolasi usaha.** [BelongsToMerchant](../app/Models/BelongsToMerchant.php) menyediakan cakupan lokal `forMerchant($id)`. Panggil secara eksplisit atau gunakan relasi usaha yang sudah diperiksa. Referensi transaksi POS dan servis menyertakan `merchant_id` pada kedua sisi kunci asing gabungan. Tabel audit memiliki kunci asing terpisah karena superadmin dapat bertindak atas usaha lain dan pelanggan dapat memberi keputusan tanpa akun.
- **Identitas.** Email akun, nomor penjualan, alamat pelacakan dan masing-masing kolom token tiket unik secara global. SKU dan kode batang unik per usaha bila terisi, termasuk saat diarsipkan. Nomor telepon pelanggan, nama teknisi dan nomor tiket unik per usaha. Aplikasi membuat satu pemilik saat pendaftaran. Skema tidak memberi indeks unik khusus untuk satu pemilik per usaha.
- **Penjualan dan stok.** Satu penjualan memiliki banyak baris dan dapat memiliki banyak mutasi. `products.stock` menyimpan saldo saat ini. `stock_movements.quantity` menyimpan perubahan bertanda, `balance` menyimpan saldo setelah perubahan. `sale_id` boleh kosong pada mutasi manual. Gunakan data historis baris penjualan untuk perhitungan HPP dan koreksi.
- **Sif.** Indeks unik parsial `shifts_one_open` berlaku pada `(merchant_id, user_id)` saat `closed_at IS NULL`. Kolom `shift_id` dan `refund_shift_id` memisahkan penerimaan dari pengembalian.
- **Servis.** Tiket mengacu ke pelanggan dan petugas penerima, dengan teknisi dan penjualan opsional. Hubungan ke penjualan memakai `sale_id`. Nomor `sales.repair_reference` ditampilkan di struk. Indeks `repair_deposits_unreturned` membatasi satu uang muka per tiket selama `refunded_at IS NULL`. Satu penjualan hanya dapat dirujuk satu tiket dan satu baris uang muka dalam usaha itu.
- **Pengiriman ulang.** Kunci penerimaan tiket, pembayaran POS dan penerimaan uang muka masing-masing unik per usaha dalam tabelnya. Kode layanan juga memeriksa kecocokan pengguna dan isi permintaan. Jangan menghapus riwayat untuk mengatasi konflik kunci.

## Berkas dan volume

[Disk lokal privat](../config/filesystems.php) berakar di `storage/app/private` dengan penyajian langsung dinonaktifkan. [MerchantImage](../app/Services/MerchantImage.php) menyimpan JPEG di `products/{merchant_id}/`, `logos/{merchant_id}/` atau `repairs/{merchant_id}/`. Kolom `products.image`, `merchants.logo` dan `repair_tickets.photo` menyimpan jalur relatif. Gambar QRIS disimpan sebagai PNG di `qris/{merchant_id}/`. Pratinjau produk di `thumbnails/products/{merchant_id}/` dapat dibuat ulang dari gambar utama. Perubahan berkas berada di luar transaksi SQL. Saat memulihkan data, cocokkan referensi database dengan isi unggahan.

Compose memasang volume `uploads` di `/var/www/html/storage/app/private`. Sesi dan cache berkas berada di luar kedua volume aplikasi sehingga penggantian kontainer dapat mengakhiri sesi dan mengosongkan penghitung pembatasan akses. Jangan membagikan volume antarlingkungan.

## Pemeriksaan perubahan skema

Pada audit cabang servis, migrasi berhasil dari SQLite kosong dan dari lima migrasi versi `d9b148f` dengan satu transaksi fiktif. Setelah empat migrasi tambahan, harga, modal dan total transaksi lama tetap sama. Jenis item lama menjadi `product`, uang muka nol, servis nonaktif, dan kedua pemeriksaan integritas lulus. Pengujian ini terbatas pada berkas lokal sementara.

Pada database lokal terpisah yang telah disiapkan sesuai [README](../README.md), pastikan koneksi dan jalur berkas benar sebelum menjalankan migrasi.

```sh
php artisan migrate --no-interaction
php artisan migrate:status
php artisan test --filter=IntegrityTest
php artisan test --filter=ConcurrencyTest
```

Periksa juga [prasyarat pengujian](TESTING.md). [Seeder contoh](../database/seeders/DatabaseSeeder.php) hanya berjalan di lingkungan lokal dan melewati pengisian jika sudah ada pengguna atau usaha. Jaga hasil cetak kata sandi demo tetap privat.

Untuk perubahan berikutnya, tambahkan migrasi baru dan uji pada database kosong serta salinan uji versi sebelumnya. Periksa `PRAGMA integrity_check` dan `PRAGMA foreign_key_check` pada SQLite hasil migrasi. Hasil yang diharapkan adalah `ok` dan nol baris pelanggaran. Hindari `migrate:fresh` pada data kerja. Metode `down()` dapat menghapus riwayat. Ikuti [prosedur backup dan restore](BACKUP-RESTORE.md) agar database WAL, unggahan dan versi aplikasi tetap berpasangan.
