# Keamanan dan privasi

[Arsitektur](ARCHITECTURE.md) · [Database](DATABASE.md) · [Pengujian](TESTING.md) · [Deployment](DEPLOYMENT.md)

Laporkan dugaan kebocoran atau kesalahan pembayaran secara privat kepada pemilik layanan. Sertakan versi kode, peran, waktu, dampak dan langkah reproduksi memakai data fiktif. Jangan membuka isu publik berisi data pribadi, token, arsip, tangkapan layar pelanggan atau kredensial.

## Batas akses

| Kemampuan | Superadmin | Pemilik | Kasir |
| --- | --- | --- | --- |
| Harga platform, uji coba, perpanjangan dan penangguhan | Kelola | Lihat paket usaha sendiri | Tidak |
| Identitas usaha dan akun kasir | Lihat daftar usaha dan identitas pemilik | Kelola usaha sendiri dan kasir | Tidak mengelola |
| Katalog, modal, persediaan, laporan dan CSV | Tidak | Usaha sendiri | Hanya data jual, opsi dan ketersediaan stok di kasir |
| Penjualan, struk dan penutupan sif | Tidak | Seluruh usaha sendiri | Milik akun sendiri |
| Mencatat penjualan baru | Tidak | Sif sendiri | Sif sendiri |
| Pembatalan atau pengembalian penuh | Tidak | Sif sendiri, alasan dan konfirmasi | Tidak |
| Konfigurasi servis dan daftar teknisi | Tidak | Kelola | Lihat daftar dan tugaskan teknisi aktif. Pengaturan dan penyuntingan daftar khusus pemilik. |
| Tiket, penawaran, pelanggan dan foto penerimaan | Tidak | Seluruh usaha sendiri | Seluruh usaha sendiri |
| Uang muka dan pelunasan servis | Tidak | Sif sendiri | Sif sendiri |
| Pengembalian uang muka sebelum pelunasan | Tidak | Sif sendiri, alasan dan konfirmasi | Tidak |
| Mengubah kata sandi sendiri | Ya | Ya | Ya |

Setiap pembayaran atau koreksi baru membutuhkan sif aktif. Penugasan teknisi tidak memberi akses masuk. Pengguna kasir bisa melanjutkan pekerjaan servis rekan satu toko, tetapi struk penjualan tetap dibatasi ke akun yang mencatat pelunasan. Superadmin tanpa `merchant_id` hanya melihat audit berawalan `platform.` di [halaman administrasi](../app/Http/Controllers/AdminController.php).

- [Access](../app/Http/Middleware/Access.php) memeriksa akun aktif, versi sesi, peran, host dan status usaha. Operasi toko hanya tersedia dalam masa uji coba atau langganan aktif. Saat kedaluwarsa atau ditangguhkan, halaman pengaturan tetap menyediakan keamanan akun dan, untuk pemilik, informasi paket. Penangguhan menaikkan versi sesi semua akun toko.
- Panggil `forMerchant($id)` dengan ID dari akun masuk atau gunakan relasi yang telah dibatasi. Terapkan cakupan juga pada pencarian, relasi, unduhan dan ekspor. Sejumlah [model](../app/Models) memakai `$guarded = []`. Pilih kolom hasil validasi secara eksplisit dan tentukan sendiri pemilik, status, identitas petugas serta hak akses di server.
- Periksa hak akses dalam aksi server termasuk Livewire. [RenewalEstimate](../app/Livewire/RenewalEstimate.php) memeriksa pemilik aktif dan versi sesi pada setiap render. Nilai estimasi dari klien tidak dapat memperpanjang akses. [Sales::lockAccount](../app/Services/Sales.php) memeriksa ulang akun dan toko dalam transaksi pembayaran.

## Akun dan sesi

[Autentikasi](../config/auth.php) menggunakan guard sesi dan penyedia Eloquent. [Pendaftaran](../app/Http/Controllers/AuthController.php) membuat usaha dan pemilik lalu memulai sesi tanpa tahap verifikasi email. Pemilik menambah kasir melalui pengaturan. [Perintah admin:create](../routes/console.php) meminta kata sandi secara interaktif untuk membuat superadmin.

- [AccountPassword](../app/Rules/AccountPassword.php) mensyaratkan minimal 10 karakter, huruf dan angka, maksimal 72 byte serta tanpa byte nol. Laravel menggunakan hashing bcrypt secara bawaan. Login meregenerasi sesi. Logout membatalkan sesi dan mengganti token CSRF.
- [Rute akun](../routes/accounts.php) membatasi POST login menjadi 30 per menit per IP untuk tamu. Login juga membatasi lima kegagalan per pasangan email dan IP dalam 60 detik. Batas registrasi dan permintaan pemulihan masing-masing lima per menit, pengiriman reset delapan per menit, perubahan sandi di pengaturan lima per menit.
- Permintaan pemulihan memberi respons umum untuk alamat yang dikenal maupun tidak dikenal. [Notifikasi](../app/Notifications/PasswordReset.php) memakai alamat yang dikonfigurasi untuk peran terkait. Tautan hanya dapat dipakai sekali dan kedaluwarsa dalam 60 menit. Broker membatasi penerbitan ulang selama 60 detik.
- [AccountSecurity::revoke](../app/Services/AccountSecurity.php) menaikkan versi sesi, mengganti token pengingat dan menghapus token reset saat kata sandi disetel ulang atau status aktif kasir berubah. Penggantian kata sandi sendiri dari pengaturan mempertahankan perangkat saat ini lewat sesi baru.
- [Contoh lokal](../.env.example) memakai sesi berkas terenkripsi selama 120 menit dan cookie yang dapat dipakai melalui HTTP lokal. `MAIL_MAILER=log` dapat menulis isi email beserta URL pemulihan. Batasi log lokal dan gunakan data fiktif. [Compose](../compose.yaml) menetapkan SMTP, cookie Secure dan HttpOnly khusus host serta enkripsi sesi. [SameSite](../config/session.php) bernilai Lax secara bawaan.

## Host, proksi dan respons

[WebPolicy](../app/Http/Middleware/WebPolicy.php) memeriksa host rute web pada staging dan produksi. Gunakan HTTPS serta host berbeda bila memisahkan layanan.

| Konfigurasi | Perilaku |
| --- | --- |
| `APP_URL` | Host utama aplikasi, termasuk pelacakan servis. Jika `ADMIN_URL` kosong, superadmin juga bisa masuk di sini. |
| `ADMIN_URL` | Jika diisi, login superadmin dibatasi ke host ini. Rute yang diizinkan mencakup beranda, autentikasi selain pendaftaran, pengelolaan platform dan keamanan akun. |
| `LANDING_URL` | Jika terpisah dari host aplikasi, hanya menampilkan beranda dan halaman hukum. GET login dan pendaftaran diarahkan ke host aplikasi. |

[AppServiceProvider](../app/Providers/AppServiceProvider.php) mempercayai header `X-Forwarded-For` dan `X-Forwarded-Proto` dari semua proksi di staging dan produksi. Jaga Apache tetap di jaringan privat di belakang [Caddy](../Caddyfile). Publikasi port aplikasi secara langsung dapat merusak keandalan identitas IP maupun deteksi HTTPS.

Respons web yang melewati kebijakan ini memakai `no-store, private`, `nosniff` dan larangan framing. Saat server pengembangan Vite tidak berjalan, CSP menyertakan nonce skrip. Ekspresi Alpine masih menggunakan `unsafe-eval` dan gaya dinamis memakai `unsafe-inline`. Pertahankan escaping Blade dan periksa sumber HTML mentah. [Ekspor CSV](../app/Http/Controllers/ReportController.php) memberi awalan apostrof pada nama kasir atau nomor transaksi yang berisiko menjadi formula.

## Pelacakan pelanggan

[Rute publik](../routes/tracking.php) di bawah `/cek/{slug}` melewati [TrackingController](../app/Http/Controllers/TrackingController.php). Toko harus mengaktifkan servis dan memiliki langganan atau masa uji coba yang masih berlaku. Alamat yang tidak dapat digunakan menghasilkan 404. Logo membutuhkan persetujuan pemilik lewat opsi tampilan. Nomor kontak toko yang dikonfigurasi untuk portal bersifat publik.

| Jalur akses | Data yang ditampilkan dan pembatasan |
| --- | --- |
| Nomor tiket dan empat digit terakhir WhatsApp | Status terbatas, jenis barang dan tahapan bila berlaku. Tanpa rincian biaya atau tautan QR. POST dibatasi delapan per menit. Setelah 12 kegagalan dengan format valid untuk kombinasi toko dan nomor tiket, pencarian dibatasi dalam jendela 15 menit. |
| QR nota atau tautan `t/{token}` | Status rinci dapat menampilkan merek, model, pesan toko, biaya dan garansi sesuai kondisi tiket. Token acak 48 karakter tidak memiliki tanggal kedaluwarsa tersendiri dalam kode. |
| Tautan `penawaran/{token}` | Token terpisah 48 karakter membuka diagnosis dan rincian biaya. Berlaku tiga hari selama keputusan tertunda dan versi masih aktif. Penggantian penawaran atau jawaban pelanggan membatalkan tautan sebelumnya. POST keputusan memerlukan konfirmasi dan CSRF, dibatasi delapan per menit. Tautan penawaran yang sudah gugur menghasilkan 410 pada toko aktif. |

Siapa pun yang memegang tautan persetujuan aktif dapat menjawab. Verifikasi nomor tujuan sebelum membagikan tautan. [Portal](../resources/views/tracking) tidak menampilkan nomor seri, foto penerimaan, nomor telepon pelanggan, catatan internal atau harga modal sebagai kolom. Jangan menyalin informasi tersebut ke diagnosis, pesan publik atau nama barang. Hindari URL bertoken dalam log, analitik, laporan galat dan tangkapan layar. QR nota sendiri memuat tautan privat. Untuk dokumentasi gunakan tiket lokal sekali pakai.

## Gambar, audit dan penanganan insiden

- Foto dan logo dibatasi ke JPEG, PNG atau WebP, maksimal 2 MB dan 3.000 × 3.000 piksel. [MerchantImage](../app/Services/MerchantImage.php) mendekode gambar dan menyandikan ulang sebagai JPEG dengan sisi terpanjang maksimal 800 piksel serta nama acak. Pertahankan [penyimpanan privat](DATABASE.md#berkas-dan-volume) dan validasi usaha saat menyajikan gambar. Jangan tautkan direktori privat ke web.
- Draf aktif, pesanan tertahan dan permintaan pembayaran yang belum pasti disimpan di IndexedDB dengan AES-GCM. Cakupan kunci berasal dari HMAC server atas usaha, pengguna, versi sesi dan sif. Kunci untuk cakupan aktif tersedia di halaman kasir. Enkripsi tidak melindungi sesi yang dibiarkan terbuka atau skrip berbahaya pada origin yang sama. Batasi akses perangkat dan hindari data pribadi dalam catatan. Lihat [masa simpan dan pemulihan](RELEASE-1.0.2.md).
- Hanya pemilik yang dapat mengganti QRIS dengan kata sandi saat ini. Kasir dan pemilik usaha yang sama dapat membacanya. Selalu verifikasi penerima dan mutasi melalui penyedia.
- [Service worker](../public/sw.js) hanya menyimpan aset build tertentu. Halaman, transaksi, struk dan unggahan tidak disimpan di cache PWA. Membuka WhatsApp untuk membagikan struk atau tiket dapat membawa isi pesan ke pihak ketiga. Minta persetujuan sebelum berbagi.
- [Audit aplikasi](../app/helpers.php) mencakup perubahan akun, platform, produk, stok, transaksi, koreksi, sif dan servis. Keputusan pelanggan dicatat dengan pelaku akun kosong. Audit berada di database aplikasi dan dapat berubah bila operator memiliki akses tulis langsung. Batasi akses dan simpan catatan akses operator secara terpisah.
- Jika terjadi insiden, batasi alur terdampak, amankan bukti audit, cabut akses yang terpapar bersama pemilik, rekonsiliasi transaksi dan tambahkan uji regresi. Enkripsi [cadangan](BACKUP-RESTORE.md) di luar server, pisahkan kunci dan uji pemulihan.
- Sebelum data nyata digunakan, pemilik perlu menetapkan kontak insiden, kebijakan retensi dan prosedur permintaan privasi. Verifikasi konfigurasi TLS, SMTP, log, pembatasan akses dan pemulihan pada staging. Hasil tes repositori tidak mencakup audit penetrasi independen atau kepatuhan hukum.
