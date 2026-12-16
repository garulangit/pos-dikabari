# Arsitektur DIKABARI POS

## Alur permintaan

Satu aplikasi Laravel 13 berjalan di PHP 8.4. Caddy menerima HTTPS dan meneruskan permintaan ke Apache pada jaringan privat Docker. Blade merender halaman, Tailwind menyediakan gaya, dan Livewire 4 memasok Alpine serta kalkulasi perkiraan biaya langganan. Keranjang hidup di peramban sampai pengguna membayar. Aplikasi menghitung ulang nilai transaksi di server. Tidak diperlukan Redis, layanan frontend terpisah atau proses antrean.

| Bagian | Titik masuk |
| --- | --- |
| Halaman publik, status aplikasi, kebijakan host | `routes/web.php`, `app/Http/Middleware/WebPolicy.php`, `AppServiceProvider` |
| Pendaftaran, akun, usaha, langganan | `routes/accounts.php`, `Access`, `AccountSecurity`, `RenewalEstimate` |
| Katalog dan persediaan | `routes/catalog.php`, `ProductController`, `InventoryController`, `MerchantImage` |
| Pembayaran, pengembalian, struk dan sif | `routes/sales.php`, `app/Services/Sales.php`, `resources/js/pos.js` |
| Ringkasan, laporan dan CSV | `routes/reports.php`, `ReportController` |
| PWA | `public/manifest.webmanifest`, `public/sw.js`, `resources/js/app.js` |

## Data bersama

Setiap usaha memiliki satu profil, pemilik dan sejumlah kasir. Pengguna superadmin tidak terikat usaha. Email akun unik di seluruh platform. SKU dan kode batang unik per usaha, termasuk produk yang diarsipkan. Semua relasi transaksi memakai kunci asing gabungan yang menyertakan ID usaha. Pengambilan data dilakukan melalui relasi milik pengguna atau kueri dengan cakupan usaha eksplisit. Tabel audit mencatat pelaku, usaha bila berlaku, tindakan, rincian, dan waktu.

SQLite menggunakan foreign keys, WAL, batas tunggu 10 detik dan transaksi IMMEDIATE. PHP 8.4 diperlukan agar Laravel menerapkan mode ini. Hanya satu penulis dapat memegang kunci pada satu waktu. Jaga transaksi singkat dan gunakan satu instance aplikasi pada disk lokal. Pada migrasi mendatang ke PostgreSQL, uji kembali penguncian baris, indeks unik parsial, perbandingan waktu, pencarian dan hasil agregat. PostgreSQL belum diuji.

## Penjualan dan stok

1. Saat membuka kasir, aplikasi mengirim harga jual, opsi, ketersediaan, gambar privat dan sidik data katalog. Modal tidak dikirim ke kasir.
2. Server memeriksa peran, masa aktif, versi sesi, sif, dan kunci idempotensi. Permintaan identik mengembalikan struk yang sama. Pemakaian kunci yang sama dengan muatan berbeda ditolak.
3. Server membaca ulang produk, memeriksa sidik katalog, menghitung harga satuan dari harga dasar, varian dan tambahan, lalu mengalikan jumlah. Diskon transaksi berupa rupiah utuh dan total akhir harus positif. Pembayaran tunggal disimpan bersama penjualan. QRIS memerlukan konfirmasi manual.
4. Dalam satu transaksi database, aplikasi menyimpan nomor unik, nama kasir, snapshot nama produk, opsi, catatan, harga, modal, status pelacakan, mutasi stok dan audit. Kegagalan membatalkan seluruh rangkaian.
5. Pemilik dapat membatalkan atau mencatat pengembalian penuh sekali per transaksi setelah mengembalikan dana. Baris produk, nilai awal dan sif asli dipertahankan. Status, alasan, waktu, pelaku dan sif koreksi dicatat. Stok yang dilacak saat penjualan dikembalikan, termasuk untuk produk yang kemudian diarsipkan.

Satuan stok adalah produk. Varian dan tambahan berbagi modal dan stok produk. Untuk resep di versi mendatang, komponen bahan perlu menyimpan kuantitas per baris penjualan agar koreksi menggunakan resep historis. Tidak ada kalkulasi bahan di versi ini.

## Pelaporan dan kas

- Seluruh uang berupa integer rupiah. Waktu bisnis memakai Asia/Jakarta. Format tampilan tanggal dan jam adalah DD/MM/YYYY dan 24 jam.
- Omzet memakai total setelah diskon untuk transaksi selesai. HPP memakai jumlah terjual dikali harga modal historis. Laba kotor adalah omzet dikurangi HPP. Biaya operasional dan pajak tidak dihitung. Rata-rata dibulatkan ke rupiah terdekat.
- Pengembalian penuh atau pembatalan mengoreksi laporan tanggal penjualan asal, termasuk jika koreksi terjadi di periode berikutnya. CSV juga mencantumkan nilai awal, status dan waktu koreksi. Rentang kustom mencakup kedua tanggal.
- Satu pengguna memiliki maksimal satu sif terbuka. Saldo kas yang diharapkan adalah uang awal ditambah penjualan tunai sif itu, dikurangi dana tunai yang dikembalikan pada sif itu. QRIS tidak masuk laci. Selisih adalah saldo aktual dikurangi saldo yang diharapkan. Penutupan ditolak bila nilai yang dilihat pengguna sudah berubah. Pengembalian di sif berikutnya tidak mengubah saldo sif yang sudah ditutup.

## Siklus langganan

Status ditangguhkan didahulukan. Jika tanggal langganan tersedia, tanggal tersebut menentukan status aktif atau kedaluwarsa. Selain itu tanggal uji coba digunakan. Saat perpanjangan, tambahkan bulan kalender tanpa luapan tanggal dari akhir masa yang masih aktif, atau dari saat ini bila sudah berakhir. Perubahan harga dan durasi uji coba berlaku untuk tampilan harga dan pendaftaran berikutnya. Estimasi biaya di halaman langganan tidak memproses pembayaran.
