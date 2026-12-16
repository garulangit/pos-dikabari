# Panduan DIKABARI POS

[Beranda proyek](../README.md) · [Galeri aplikasi](GALERI.md)

Ikuti contoh Kedai Sore untuk mencoba satu penjualan dari awal sampai uang di laci dihitung. Jika memakai akun demo, produk dan sif sudah tersedia. Langsung ke [contoh pesanan](#contoh-pesanan).

| Saya bertugas sebagai | Mulai di sini |
| --- | --- |
| Pemilik | [Siapkan usaha](#siapkan-usaha), [periksa stok dan laporan](#stok-dan-laporan), atau [koreksi transaksi](#koreksi-transaksi) |
| Kasir | [Buka sif](#buka-sif), [terima pembayaran](#terima-pembayaran), lalu [tutup sif](#tutup-sif) |
| Superadmin | [Kelola langganan](#kelola-langganan) |

Di ponsel, ketuk ikon menu di kiri atas untuk berpindah halaman. Ketik nominal dalam rupiah utuh, misalnya `50000` untuk Rp50.000. Waktu transaksi mengikuti WIB.

## Siapkan usaha

1. Pilih **Daftar usaha**. Isi nama usaha, nama pemilik, email, kata sandi, dan konfirmasi. Periksa masa uji coba serta harga yang tertera sebelum mendaftar.
2. Di **Pengaturan → Usaha**, masukkan alamat, telepon, logo, pesan di akhir struk, dan lebar kertas. Centang **Cegah stok negatif** jika penjualan harus berhenti saat stok tidak mencukupi. Pilih **Simpan pengaturan**.
3. Buka **Produk → Tambah produk**. Untuk mengikuti contoh, buat *Es Kopi Susu* dalam kategori *Kopi*, dengan harga jual Rp18.000 dan modal Rp7.000 per gelas.
4. Pilih **+ Ukuran**. Isi tambahan harga *Reguler* Rp0 dan *Besar* Rp5.000. Pilih **+ Topping**, lalu isi tambahan *Boba* Rp3.000. Harga pilihan ditambahkan ke harga dasar.
5. Centang **Produk aktif**, **Tersedia**, dan **Lacak stok**. Isi stok awal sesuai hitungan fisik, lalu pilih **Simpan produk**. Seluruh ukuran dan topping memakai stok serta modal produk yang sama.
6. Di **Pengaturan → Kasir**, gunakan **Tambah kasir** untuk setiap pegawai. Berikan kata sandi awal secara pribadi. Minta kasir menggantinya lewat **Pengaturan → Keamanan**. Jika pegawai berhenti, buka namanya, hapus centang **Akun aktif**, dan simpan.

## Buka sif

Masuk dengan akun sendiri agar penjualan tercatat atas nama yang benar. Hitung uang tunai di laci. Di **Sif kasir**, masukkan **Saldo awal tunai (Rp)** lalu pilih **Buka sif**. Satu akun hanya bisa membuka satu sif pada satu waktu.

Jika layar menampilkan **Sif Anda aktif**, pilih **Ke kasir**. Kasir hanya melihat transaksi dan sif miliknya sendiri. Pemilik dapat memeriksa seluruh sif usahanya.

## Contoh pesanan

1. Buka **Kasir** dan cari **Es Kopi Susu**. Pilih ukuran **Besar** dan topping **Boba**. Tambahkan catatan seperti *Gelas kertas*, lalu ketuk **Tambah**.
2. Di ponsel, ketuk **Pesanan** di bagian bawah. Pilih **Makan di tempat** atau **Bawa pulang**. Periksa jumlah gelas dengan tombol **−** dan **+**.
3. Masukkan `1000` di **Diskon (Rp)** untuk seluruh pesanan. Pastikan angka pada tombol **Bayar** sesuai dengan perhitungan berikut.

| Rincian satu gelas | Nilai |
| --- | ---: |
| Es Kopi Susu | Rp18.000 |
| Ukuran Besar | +Rp5.000 |
| Topping Boba | +Rp3.000 |
| Subtotal | Rp26.000 |
| Diskon pesanan | −Rp1.000 |
| **Total tagihan** | **Rp25.000** |

## Terima pembayaran

Ketuk **Bayar**, lalu pilih satu metode.

- **Tunai** — Jika pelanggan menyerahkan Rp50.000, ketik `50000` di **Uang diterima (Rp)**. Periksa kembalian **Rp25.000**, lalu pilih **Selesaikan pembayaran**. Serahkan kembaliannya.
- **QRIS** — Minta pelanggan memindai kode QRIS usaha. Periksa mutasi di aplikasi penyedia QRIS milik usaha. Setelah Rp25.000 benar-benar masuk, centang konfirmasi dan pilih **Selesaikan pembayaran**. DIKABARI POS mencatat konfirmasi kasir secara manual.

Setelah muncul **Pembayaran berhasil**, periksa nomor transaksi. Pilih kertas **58 mm** atau **80 mm** lalu **Cetak struk**, atau gunakan **Bagikan via WhatsApp** dengan persetujuan pelanggan. Periksa penerima sebelum mengirim. Untuk cetak ulang, buka **Transaksi**, cari berdasarkan nomor, tanggal, atau metode pembayaran, lalu pilih **Lihat struk**.

> **Koneksi terputus saat membayar?** Jangan menagih pelanggan dua kali. Sambungkan kembali internet. Jika pembayaran masih menunggu, tombol **Coba lagi** mengirim ulang pesanan yang sama. Bila ragu, pilih **Periksa riwayat transaksi** dan cocokkan waktu, jumlah, metode, serta nomor transaksi sebelum memasukkan pesanan baru. Aplikasi tidak menyinkronkan transaksi luring.

## Tutup sif

1. Buka **Sif kasir → Periksa dan tutup sif**. Hitung semua uang tunai di laci.
2. Ketik nominal yang benar-benar ada di **Saldo akhir di laci (Rp)**. Bandingkan dengan **Saldo seharusnya**. Jika ada selisih, periksa daftar transaksi dan pengembalian, lalu hitung ulang.
3. Pilih **Tutup sif** dan konfirmasi. Sif yang sudah ditutup tidak dapat diubah. Pilih **Keluar** sebelum menyerahkan perangkat kepada kasir berikutnya.

Misalnya, saldo awal Rp100.000 dan hanya ada satu pesanan contoh. Jika dibayar tunai, saldo seharusnya **Rp125.000**. Jika uang aktual Rp124.000, aplikasi menampilkan kekurangan Rp1.000. Jika pesanan dibayar lewat QRIS, saldo tunai tetap **Rp100.000**.

## Stok dan laporan

Pemilik dapat melihat **Ringkasan** untuk mengetahui produk terlaris dan stok yang menipis. Penjualan satu gelas pada contoh mengurangi stok Es Kopi Susu satu unit.

- Di **Stok**, pilih produk untuk melihat riwayat. Gunakan **Stok masuk** untuk jumlah tambahan dan **Sesuaikan stok** untuk jumlah akhir hasil penghitungan. Jika tersisa 8 gelas dan ada tambahan 5, masukkan `5` pada **Stok masuk**. Jika hasil penghitungan fisik ternyata 12, masukkan `12` pada **Sesuaikan stok**. Isi catatan dan pilih **Simpan perubahan**.
- Di **Laporan**, pilih **Hari ini**, **Minggu ini**, atau **Bulan ini**. Untuk periode tertentu, isi **Dari tanggal** dan **Sampai tanggal** lalu ketuk **Terapkan**. Pilih **Unduh CSV** untuk membuka data di aplikasi lembar kerja.

Pesanan contoh menambah omzet Rp25.000 dan harga pokok penjualan (HPP) Rp7.000. Laba kotor bertambah **Rp18.000**. Biaya sewa, listrik, dan gaji belum dikurangkan.

## Koreksi transaksi

Hanya pemilik yang dapat mencatat pembatalan atau pengembalian dana. Keduanya berlaku untuk **seluruh nilai transaksi** dan hanya dapat dilakukan sekali.

1. Pastikan sif pemilik aktif. Buka **Transaksi → Lihat struk** dan cocokkan nomor, produk, nilai, serta metode pembayaran.
2. Pilih **Batalkan atau kembalikan dana**. Pilih **Batalkan transaksi** atau **Kembalikan seluruh dana**, lalu tulis alasannya.
3. Kembalikan uang kepada pelanggan secara langsung atau melalui penyedia QRIS. Aplikasi tidak mentransfer uang. Setelah dana dikembalikan, centang konfirmasi, tekan **Catat pengembalian**, lalu konfirmasi.

Stok yang dilacak saat penjualan akan kembali. Laporan mengoreksi omzet dan HPP pada **tanggal penjualan semula**. Pengembalian tunai mengurangi saldo **sif pemilik saat uang dikembalikan**. Saldo sif lama yang sudah ditutup tetap sama.

## Kelola langganan

**Pemilik** dapat membuka **Pengaturan → Langganan** untuk melihat ID usaha, masa aktif, tarif, dan perkiraan biaya perpanjangan. Hubungi pengelola dengan menyertakan ID usaha. Memilih durasi di layar perkiraan belum mengaktifkan langganan.

**Superadmin** membuka **Kelola usaha**, mencari nama usaha atau email pemilik, lalu memilih **Kelola**. Cocokkan ID dan pembayaran yang diterima. Pilih durasi 1–12 bulan dan tekan **Aktifkan langganan** atau **Perpanjang langganan**. Periksa tanggal akhir serta **Riwayat aktivitas admin**.

- **Tangguhkan usaha** menghentikan akses operasional pemilik dan kasir. **Cabut penangguhan** membuka kembali akses jika masa aktif masih berlaku.
- Di **Paket langganan**, masukkan harga per bulan dan durasi uji coba, lalu tekan **Simpan paket**. Durasi uji coba berlaku untuk pendaftaran baru. Isi `0` hari untuk menonaktifkannya.

## Bantuan akses

| Kendala | Langkah yang bisa dicoba |
| --- | --- |
| Lupa kata sandi | Di halaman masuk pilih **Lupa kata sandi?**, masukkan email akun, lalu **Kirim tautan pemulihan**. Periksa folder spam. Tautan hanya berlaku sekali selama 60 menit. Pengiriman memerlukan layanan email yang sudah dikonfigurasi. |
| Kasir tidak bisa masuk | Pemilik dapat memeriksa **Akun aktif** di **Pengaturan → Kasir**, lalu memilih **Atur ulang kata sandi kasir** jika perlu. |
| Produk tidak muncul atau tidak bisa dipilih | Hapus filter pencarian. Minta pemilik memeriksa apakah produk diarsipkan, aktif, tersedia, dan stoknya cukup. |
| Hanya menu Pengaturan yang tersedia | Minta pemilik memeriksa status usaha dan masa aktif di **Pengaturan → Langganan**. Hubungi pengelola jika usaha ditangguhkan atau langganan kedaluwarsa. |
