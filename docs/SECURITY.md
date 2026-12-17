# Keamanan dan privasi

## Batas akses

| Kemampuan | Superadmin | Pemilik | Kasir |
| --- | --- | --- | --- |
| Data platform, langganan, penangguhan | Kelola | Lihat paket sendiri | Tidak |
| Katalog, modal, stok, laporan dan ekspor | Tidak | Usaha sendiri | Hanya menu jual dan ketersediaan |
| Penjualan, struk dan sif | Tidak | Seluruh usaha sendiri | Milik akun sendiri |
| Koreksi transaksi | Tidak | Penuh dengan sif aktif | Tidak |
| Pengaturan servis dan daftar teknisi | Tidak | Kelola | Tidak |
| Tiket, pelanggan dan foto penerimaan | Tidak | Usaha sendiri | Usaha sendiri |
| Uang muka dan pelunasan | Tidak | Sif aktif sendiri | Sif aktif sendiri |
| Pengembalian uang muka | Tidak | Sif aktif sendiri | Tidak |
| Manajemen kasir dan pengaturan usaha | Tidak | Usaha sendiri | Tidak |
| Kata sandi pribadi | Ya | Ya | Ya |

- Middleware memeriksa sesi, status akun, peran, host dan status usaha. Setelah masa aktif berakhir atau usaha ditangguhkan, akses operasional terkunci. Pengaturan keamanan tetap tersedia, dan pemilik bisa melihat paket. Penangguhan mencabut sesi lama.
- Laravel menangani token CSRF, hashing bcrypt, regenerasi sesi, dan tautan reset satu kali dengan masa berlaku 60 menit. Tautan menggunakan alamat dari konfigurasi. Pemulihan memberi respons umum untuk email yang tidak dikenal. Aktivasi ulang, penonaktifan dan perubahan kata sandi kasir mencabut sesi serta token lama. Batasi akses kotak surat dan log.
- Login memiliki pembatasan per IP dan kombinasi akun dengan IP. Gunakan TLS, cookie terenkripsi Secure, HttpOnly, SameSite Lax, dan domain cookie khusus host. Jangan menerbitkan port aplikasi atau mempercayai proksi tambahan secara sembarangan.
- Pastikan setiap kueri usaha menyaring ID dari pengguna terautentikasi. Jangan mengisi model dari seluruh permintaan. Produk nonaktif, arsip, atau milik usaha lain tak boleh dijual. Otorisasi harus tetap ada untuk ekspor, relasi, serta rute gambar.
- Gambar JPEG, PNG dan WebP maksimal 2 MB dan 3.000 × 3.000 piksel diperiksa, didekode lalu disimpan ulang sebagai JPEG dengan nama acak di penyimpanan privat per usaha. Jangan buat tautan publik ke direktori tersebut.
- Blade melakukan escaping pada data pengguna. Peramban menggunakan CSP dengan nonce untuk skrip konfigurasi. Evaluasi ekspresi Alpine masih memerlukan `unsafe-eval` dan tampilan dinamis memerlukan gaya sebaris. Tinjau perubahan JavaScript dengan hati-hati. CSV mengawali teks berisiko formula dengan apostrof.
- Service worker hanya menyimpan aset beralamat versi di `/build/assets/`. Halaman, struk, unggahan dan permintaan transaksi tidak disimpan di cache PWA. Pengiriman struk melalui WhatsApp membawa isi struk ke pihak ketiga. Bagikan hanya dengan persetujuan.
- Audit mencakup perubahan akun, platform, produk, stok, transaksi, koreksi dan sif. Audit merupakan catatan aplikasi di database yang sama. Batasi dan catat akses operator ke database dan arsip secara terpisah.

## Pelacakan pelanggan

- Setiap rute publik memeriksa alamat toko, status usaha dan aktivasi servis. Logo hanya dipublikasikan bila pemilik memilihnya. Batasi data yang diketik di kolom publik, termasuk diagnosis dan pesan pelanggan.
- Nomor tiket dan empat digit terakhir WhatsApp hanya membuka status terbatas. Aplikasi membatasi percobaan pencarian per IP dan per nomor tiket. Kode QR berisi tautan pribadi yang juga menampilkan ringkasan biaya dan garansi. Halaman publik tidak memuat nomor seri, foto penerimaan, nomor telepon pelanggan, catatan internal atau harga modal.
- Tautan persetujuan memiliki token tersendiri yang berlaku tiga hari dan gugur setelah pelanggan menjawab atau penawaran diganti. Keputusan memerlukan konfirmasi dan permintaan POST dengan CSRF. Siapa pun yang memegang tautan aktif bisa menjawab. Verifikasi nomor tujuan sebelum membagikannya.
- Jangan merekam URL bertoken pada log proksi, alat analitik, tiket bantuan atau gambar dokumentasi. Gunakan HTTPS. Lindungi cadangan database yang berisi tautan serta data kontak dan batasi akses ke foto. Akun kasir dapat melihat tiket rekan satu toko untuk melanjutkan pekerjaan antarsif. Tetap batasi struk penjualan pada kasir yang mencatatnya.

## Sebelum memakai data nyata

Jalankan pengujian keamanan dan beban independen pada staging. Periksa izin jaringan, domain, konfigurasi SMTP, rotasi log, pembatasan akses operator dan pembaruan dependensi. Ganti kunci yang pernah terekspos dan cabut sesi terkait. Enkripsi cadangan di luar server, pisahkan kunci dari arsip dan uji pemulihan. Jangan menggunakan data pelanggan saat pengujian. Pemilik layanan perlu menetapkan prosedur retensi data, permintaan privasi dan kontak insiden sebelum peluncuran.

Jika menemukan masalah isolasi atau perhitungan pembayaran, hentikan alur terdampak, pertahankan bukti audit, laporkan secara privat kepada pemilik, rekonsiliasi transaksi dan tambah pengujian regresi. Jangan menyertakan kredensial atau data pribadi dalam isu atau log pengujian.
