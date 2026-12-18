# Serah terima staging untuk Muse

Gunakan daftar ini sesudah [pengujian otomatis](TESTING.md) dan sebelum keputusan produksi. Kotak kosong menandakan langkah yang perlu dibuktikan pada lingkungan sasaran. Contoh host `staging.dikabari.my.id` belum diverifikasi daring. Dokumen ini tidak memberikan izin mengubah DNS, mengirim pesan ke pelanggan atau merilis ke produksi.

## Persiapan dan peluncuran

- [ ] Catat SHA, ID image aplikasi dan Caddy, waktu uji, lingkungan, perangkat dan operator. Gunakan infrastruktur, kunci, DNS, SMTP uji, akun dan penyimpanan khusus staging. Jangan menyalin data produksi. Daftarkan toko fiktif melalui UI.
- [ ] Ikuti [panduan rilis](DEPLOYMENT.md) untuk konfigurasi, build, verifikasi image, migrasi, superadmin dan pemeriksaan layanan. Untuk pembaruan, jalankan [prosedur cadangan](BACKUP-RESTORE.md) dan simpan hasil rekonsiliasi sebelum migrasi.
- [ ] Periksa sertifikat, pengalihan HTTP ke HTTPS, halaman utama, aset, `/login`, `/admin` dan `/up`. Database baru memiliki harga awal Rp35.000 per bulan dan masa uji 14 hari sesuai [migrasi platform](../database/migrations/0001_01_01_000000_create_users_table.php). Untuk instalasi lama, cocokkan harga dan masa uji dengan nilai sebelum migrasi.

## Alur toko dan kasir

Bandingkan dengan [katalog antarmuka](FEATURES.md). Pisahkan produk untuk uji opsi dan koreksi dari produk acuan berikut agar saldo bisa dihitung ulang.

- [ ] Buat dua usaha fiktif dengan pemilik berbeda, masing-masing dengan kasir sendiri. Periksa logo, alamat, kontak, footer struk, status, penggantian kata sandi dan email pemulihan hingga tautan terpakai atau kedaluwarsa.
- [ ] Uji varian dan tambahan, stok masuk, koreksi, ambang rendah, pencegahan stok negatif, foto privat dan arsip. Untuk uji saldo buat produk acuan tanpa opsi, harga Rp15.000, modal Rp6.000 dan stok 10. Mulai dengan periode laporan tanpa transaksi lain.
- [ ] Buka sif kasir dengan kas awal Rp100.000. Jual dua unit produk acuan dengan diskon Rp2.000 dan terima Rp50.000. Pastikan total Rp28.000, kembalian Rp22.000, stok 8, HPP Rp12.000 dan laba kotor Rp16.000.
- [ ] Jual satu unit Rp15.000 via QRIS manual. Verifikasi konfirmasi wajib, stok 7 dan saldo tunai tetap Rp128.000. Cetak ulang struk 58 dan 80 mm di perangkat sasaran. Tinjau isi pesan WhatsApp tanpa mengirim ke pelanggan.
- [ ] Tutup sif dengan Rp127.000 aktual. Pastikan selisih minus Rp1.000. Dari sif aktif pemilik dengan saldo awal yang cukup, kembalikan transaksi tunai pertama. Stok menjadi 9, sif kasir tetap tertutup dan kas pemilik turun Rp28.000. Pada laporan tanggal asli tersisa omzet Rp15.000, HPP Rp6.000 dan laba kotor Rp9.000.
- [ ] Ulangi permintaan identik setelah gangguan koneksi. Periksa pencatatan tunggal per penjualan atau pengembalian serta satu mutasi stok per baris yang dilacak untuk tiap operasi. Uji pembatalan terpisah dan pengembalian lintas hari. Cocokkan CSV, ringkasan, penjualan per kasir, metode pembayaran dan audit.
- [ ] Uji perpanjangan, kedaluwarsa, penangguhan, aktivasi ulang serta perubahan harga dan masa uji. Periksa batas akses selama tiap perubahan.
- [ ] Uji ponsel, tablet, desktop dan instalasi PWA. Putuskan koneksi ketika membayar. Pastikan pembayaran memerlukan koneksi. Saat tersambung kembali, periksa dahulu riwayat untuk memastikan apakah server sudah memproses transaksi.

## Servis dan portal pelanggan

- [ ] Verifikasi toko lama tetap menonaktifkan servis setelah migrasi pertama fitur ini. Aktifkan untuk satu toko. Atur alamat pelacakan, label, teknisi, garansi dan isian tambahan. Pastikan toko lain tidak ikut berubah.
- [ ] Jalankan [contoh servis TV](SERVIS.md) pada dua perangkat. Gunakan nomor uji, cetak nota dan pindai QR. Coba pencarian manual melalui nomor dan empat digit terakhir. Bandingkan hasilnya dengan catatan publik di tautan pelacakan. Pastikan QR tidak memberikan akses mengambil keputusan.
- [ ] Revisi penawaran saat tautan lama masih terbuka. Coba menolak, menyetujui dan mengirim ulang keputusan pada kasus terpisah. Pastikan hanya revisi terkini yang belum kedaluwarsa dapat ditanggapi sekali. Uji kegagalan akses saat toko ditangguhkan.
- [ ] Periksa pembayaran uang muka lintas sif, kombinasi QRIS dan tunai, pengembalian uang muka sebelum pembatalan, pelunasan, pengembalian penuh, stok suku cadang dan garansi setelah serah terima. Cocokkan saldo sif penerima dengan mutasi fisik serta omzet pada saat transaksi diselesaikan.

## Keamanan, kapasitas dan pemulihan

- [ ] Ikuti [batas keamanan](SECURITY.md). Periksa debug nonaktif, ketiadaan akun demo, cookie Secure, HttpOnly dan SameSite, CSRF, pembatasan login dan pencarian tiket, pencabutan sesi, serta masa berlaku reset. Uji host admin terpisah pada lingkungan setara sebelum rilis dengan beberapa host.
- [ ] Pastikan data toko lain tidak dapat diakses melalui URL, unggahan, laporan atau aksi pengguna. Periksa respons kasir tidak memuat harga modal dan superadmin tidak dapat melihat laporan usaha. Portal publik harus melindungi nomor telepon lengkap, catatan internal, nomor seri, teknisi dan foto perangkat.
- [ ] Uji penolakan unggahan tak valid atau terlalu besar dan keamanan teks bebas pada struk serta CSV. Periksa header, log aplikasi dan proksi, termasuk URL pelanggan dan reset. [Cache PWA](../public/sw.js) hanya boleh berisi aset statis yang diizinkan.
- [ ] Uji dua kasir pada stok terakhir. Catat konsistensi stok, uang dan laporan, waktu respons persentil 95, permintaan gagal, penggunaan RAM, ruang disk dan pertumbuhan WAL pada volume sasaran.
- [ ] Uji restart, pemantauan, pemulihan arsip staging dari luar server ke volume baru dan rollback. Catat waktu henti, waktu pemulihan, transaksi terakhir dan hasil rekonsiliasi tiket, keputusan, uang muka, stok, unggahan serta kas. Simpan volume lama hingga pemeriksaan selesai.

## Keputusan rilis

Laporkan hasil per langkah, bukti tersensor, pemeriksaan yang belum berjalan, dampak kegagalan dan penanggung jawab perbaikan. Jangan lampirkan data pelanggan, token, QR aktif, berkas lingkungan atau log mentah. Pemilik perlu meninjau draf hukum, batas beban, waktu henti, retensi data, toleransi kehilangan transaksi dan kesiapan operator sebelum memberi persetujuan produksi.
