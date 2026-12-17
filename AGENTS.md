# Panduan agen DIKABARI POS

Repositori privat [garulangit/pos-dikabari](https://github.com/garulangit/pos-dikabari) berisi satu aplikasi Laravel 13 untuk banyak usaha. Gunakan PHP 8.4, SQLite WAL, Node.js 24, Blade, Livewire 4, Alpine dan Tailwind CSS 4.

## Mulai bekerja

1. Jalankan `git status --short --branch` dan periksa perubahan yang sudah ada. Pertahankan pekerjaan pengguna. Setiap tugas cloud sudah terisolasi. Gunakan checkout saat ini dan jangan buat Git worktree kecuali diminta.
2. Ikuti [README](README.md) untuk instalasi pertama. Untuk checkout yang sudah siap, lihat [panduan pengembangan](docs/PENGEMBANGAN.md) untuk menjalankan kembali aplikasi, memilih tes, atau menyelidiki galat.
3. Lacak permintaan mulai dari [rute utama](routes/web.php), lalu baca middleware, pengendali, layanan dan tes fitur terkait. Periksa [aturan bisnis](docs/ARCHITECTURE.md) dan [batas akses](docs/SECURITY.md) sebelum mengubah perilaku.
4. Saat memperbaiki galat, buat tes yang menunjukkan masalahnya. Uji kembali sesudah perubahan dan perbarui panduan atau [catatan perubahan](CHANGELOG.md) jika perilaku pengguna berubah.

## Aturan yang harus tetap berlaku

- **Isolasi usaha.** Ambil ID usaha dari pengguna yang masuk. Batasi kueri, relasi, gambar, dan ekspor dengan `forMerchant($id)` atau relasi milik usaha tersebut. Cakupan ini harus dipanggil secara eksplisit. Uji penolakan saat pengguna mencoba ID dari usaha lain.
- **Peran.** Periksa izin di server, termasuk untuk aksi Livewire. Kasir hanya mengakses penjualan, struk dan sif miliknya. Harga modal dan laporan keuangan tidak boleh muncul dalam respons kasir. Superadmin mengelola platform tanpa akses ke laporan penjualan usaha.
- **Uang dan stok.** Hitung ulang harga dari katalog di server. Simpan rupiah sebagai integer. Jaga agar penjualan, pembayaran, stok dan audit berubah bersama dalam satu transaksi database. Pertahankan idempotensi, harga historis dan saldo sif tertutup. QRIS memerlukan konfirmasi manual dan tidak memengaruhi uang tunai.
- **Servis.** Baca [alur servis](docs/SERVIS.md) dan [aturannya](docs/ARCHITECTURE.md#tiket-servis). Batasi tiket dan pelanggan ke toko aktif yang mengaktifkan modul. Pisahkan token pelacakan dan persetujuan. Penawaran baru memerlukan persetujuan baru. Catat uang muka pada sif penerima, lalu omzet dan mutasi stok sekali saat pelunasan.
- **Data dan berkas.** Validasi unggahan, simpan di direktori privat, dan buat nama berkas di server. Jangan memasukkan kredensial, `.env`, database, unggahan, log, atau data pelanggan ke Git. Gunakan data fiktif untuk tangkapan layar. Akun demo hanya untuk pengembangan lokal.
- **Antarmuka.** Gunakan bahasa Indonesia, zona waktu `Asia/Jakarta`, tanggal `DD/MM/YYYY`, waktu 24 jam dan `rp()` untuk rupiah. Uji kasir dengan layar sentuh. Finalisasi transaksi memerlukan koneksi aktif.

## Sebelum menyerahkan hasil

Gunakan database sementara untuk tes. Hindari `migrate:fresh` dan penghapusan volume pada data kerja. Untuk perubahan aplikasi, jalankan dari akar repositori dengan server Vite dihentikan.

```sh
npm run build
php artisan test
vendor/bin/pint --test
npm run test:browser
npm run test:repairs
```

Jika memakai Chromium sistem, jalankan `export CHROMIUM_PATH=/usr/bin/chromium` sebelum kedua tes peramban. Lihat [pengujian](docs/TESTING.md) untuk detail. Untuk perubahan dokumentasi saja, periksa tautan, contoh perintah dan gambar. Jalankan `git diff --check` dan tinjau berkas yang akan masuk commit.

Sebutkan hasil yang benar-benar dijalankan, yang belum teruji dan kendala tersisa. Ikuti [serah terima staging untuk Muse](docs/STAGING-HANDOFF.md). Pisahkan rahasia, database dan volume staging dari produksi. Jangan melakukan deployment atau mengubah DNS tanpa persetujuan pemilik.
