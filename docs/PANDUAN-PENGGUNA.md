# Panduan DIKABARI POS

[Beranda proyek](../README.md) · [Katalog fitur dan tangkapan layar](FEATURES.md) · [Panduan servis](SERVIS.md)

Ikuti contoh Kedai Sore untuk mencoba satu penjualan dari awal sampai uang di laci dihitung. Jika memakai akun demo, produk dan sif sudah tersedia. Langsung ke [contoh pesanan](#contoh-pesanan).

| Saya bertugas sebagai | Mulai di sini |
| --- | --- |
| Pemilik | [Siapkan usaha](#siapkan-usaha), [periksa stok dan laporan](#stok-dan-laporan), atau [koreksi transaksi](#koreksi-transaksi) |
| Kasir | [Buka sif](#buka-sif), [terima pembayaran](#terima-pembayaran), lalu [tutup sif](#tutup-sif) |
| Petugas servis (pemilik atau kasir) | [Terima barang, ajukan biaya dan lunasi tiket](SERVIS.md) |
| Pelanggan servis | [Cek status dari nota dan tanggapi penawaran](SERVIS.md#cek-status-tanpa-akun) |
| Superadmin | [Kelola langganan](#kelola-langganan) |

Di ponsel, ketuk ikon menu di kiri atas untuk berpindah halaman. Ketik nominal dalam rupiah utuh, misalnya `50000` untuk Rp50.000. Waktu transaksi mengikuti WIB.

## Siapkan usaha

1. Pilih **Daftar usaha** atau **Coba gratis**. Isi nama usaha, nama pemilik, email, kata sandi dan konfirmasi. Gunakan minimal 10 karakter dengan huruf dan angka, maksimal 72 byte. Periksa tarif dan masa uji coba. Jika uji coba dinonaktifkan, [minta aktivasi](#kelola-langganan) sebelum melanjutkan.
2. Di **Pengaturan → Usaha**, masukkan alamat, telepon, logo, pesan di akhir struk, dan lebar kertas. Centang **Cegah stok negatif** jika penjualan harus berhenti saat stok tidak mencukupi. Pilih **Simpan pengaturan**.
3. Buka **Produk** (atau **Produk & Jasa** jika servis aktif), lalu pilih **Tambah produk atau jasa → Produk**. Untuk mengikuti contoh, buat *Es Kopi Susu* dalam kategori *Kopi*, dengan harga jual Rp18.000 dan modal Rp7.000 per gelas.
4. Pilih **+ Ukuran**. Isi tambahan harga *Reguler* Rp0 dan *Besar* Rp5.000. Pilih **+ Topping**, lalu masukkan harga *Boba* Rp3.000 dan *Jeli* Rp2.000. Hapus *Jeli* jika tidak dijual. Harga pilihan ditambahkan ke harga dasar.
5. Centang **Item aktif**, **Tersedia**, dan **Lacak stok**. Isi stok awal sesuai hitungan fisik, lalu pilih **Simpan produk**. Seluruh ukuran dan topping memakai stok serta modal produk yang sama.
6. Di **Pengaturan → Kasir**, gunakan **Tambah kasir** untuk setiap pegawai. Berikan kata sandi awal secara pribadi. Minta kasir menggantinya di **Pengaturan → Ubah kata sandi**. Setelah mengganti kata sandi, masuk kembali di perangkat lain. Jika pegawai berhenti, minta ia menutup sif terakhir. Buka namanya, hapus centang **Akun aktif**, lalu simpan. Perubahan status mencabut sesi akun tersebut.

## Kelola katalog

**Produk**, **Jasa** dan **Suku cadang** berada dalam satu katalog per usaha. Ketiganya bisa dijual langsung tanpa mengaktifkan modul Servis. Jasa tidak memakai stok. Untuk jasa dengan harga bervariasi, pemilik bisa mencentang **Izinkan kasir menyesuaikan harga jasa**. Jika pelanggan menitipkan barang untuk dikerjakan kemudian, gunakan [tiket servis](SERVIS.md).

- Masukkan SKU dan kode batang bila diperlukan. Masing-masing kode harus unik di kolomnya dalam satu usaha, termasuk item di arsip. Untuk foto item dan logo, gunakan JPG, PNG atau WebP maksimal 2 MB dan 3.000 × 3.000 piksel.
- Buka **Ubah** untuk mengganti harga atau ketersediaan. Hapus centang **Tersedia** jika item sementara tidak bisa dijual. Muat ulang halaman kasir setelah perubahan katalog, sebelum memulai pesanan.
- Pilih **Arsipkan item → Ya, arsipkan** untuk menyembunyikan item sambil mempertahankan riwayat. Untuk mengembalikannya, pilih filter **Arsip → Terapkan → Pulihkan**, lalu periksa status dan jumlah stok.

## Buka sif

Masuk dengan akun sendiri agar penjualan tercatat atas nama yang benar. Hitung uang tunai di laci. Di **Sif kasir**, masukkan **Saldo awal tunai (Rp)** lalu pilih **Buka sif**. Satu akun hanya bisa membuka satu sif pada satu waktu.

Jika layar menampilkan **Sif Anda aktif**, pilih **Ke kasir**. Kasir hanya melihat transaksi sendiri dan hanya dapat memeriksa serta menutup sifnya sendiri. Pemilik juga dapat memeriksa dan menutup sif petugas lain di usaha yang sama. Jika Servis aktif, pemilik dan kasir bisa menangani tiket serta pelanggan bersama di toko yang sama.

## Siapkan layar kasir

- Buka **Tampilan kasir** lewat ikon kotak. Pilih **Foto**, **Ringkas** atau **Daftar**. Di ponsel, **Layar penuh** juga ada di sini. Tekan bintang untuk menandai favorit. **Sering dijual** memakai transaksi selesai akun sendiri dalam 30 hari terakhir.
- Pilih ikon tema di bagian atas untuk **Terang**, **Gelap** atau **Ikuti sistem**. Pilihan berlaku di peramban itu.
- Gunakan **Pasang aplikasi** di halaman masuk atau **Pengaturan → Keamanan**. Di iPhone dan iPad gunakan Safari, lalu **Bagikan → Tambah ke Layar Utama**. Selesaikan pembayaran sebelum memasang pembaruan.
- Untuk menunggu pelanggan, ketuk **Tahan pesanan**, beri nama singkat dan pilih **Simpan pesanan**. Buka ikon riwayat **Tersimpan** untuk melanjutkan. Jika ada pesanan aktif, pesanan itu otomatis ditahan saat ditukar. Maksimal 20 pesanan dapat ditahan. Periksa perubahan harga sebelum menerima pembayaran.
- Pesanan tersimpan di perangkat dan peramban yang sama selama akun, versi sesi dan sif masih sama. Selesaikan semua pesanan sebelum menutup sif. Draf biasa kedaluwarsa setelah tujuh hari. Menghapus data situs juga menghapus pesanan lokal.
- Saat offline, tetap di halaman kasir yang sudah terbuka untuk menyusun atau menahan pesanan. Tunggu indikator **Online** untuk membayar. Jika halaman sudah tertutup, sambungkan internet untuk membukanya kembali.

## Contoh pesanan

1. Buka **Kasir** dan cari **Es Kopi Susu**. Pilih ukuran **Besar** dan topping **Boba**. Tambahkan catatan seperti *Gelas kertas*, lalu ketuk **Tambah**.
2. Di ponsel, ketuk **Pesanan** di bagian bawah. Buka **Lainnya** untuk memilih **Makan di tempat** atau **Bawa pulang** dan mengatur diskon. Periksa jumlah gelas dengan tombol **−** dan **+**.
3. Masukkan `1000` di **Diskon (Rp)** untuk seluruh pesanan. Pastikan angka pada tombol **Bayar** sesuai dengan perhitungan berikut.

| Rincian satu gelas | Nilai |
| --- | ---: |
| Es Kopi Susu | Rp18.000 |
| Ukuran Besar | +Rp5.000 |
| Topping Boba | +Rp3.000 |
| Subtotal | Rp26.000 |
| Diskon pesanan | −Rp1.000 |
| **Total tagihan** | **Rp25.000** |

**Tips kasir.** Gunakan filter kategori atau cari berdasarkan nama, SKU dan kode batang. Tekan Enter untuk memilih kode yang cocok atau satu-satunya hasil pencarian. Di keranjang, **Catatan** membuka kembali pilihan item. Untuk jasa fleksibel, pilih **Ubah harga** dan periksa harga per unit sebelum tambahan. Jika pesanan mencakup jasa atau suku cadang, layar menampilkan **Transaksi langsung** sebagai pengganti pilihan tempat makan.

## Terima pembayaran

Pemilik bisa menambahkan gambar QRIS melalui **Pengaturan → Usaha → QRIS statis**. Pindai ulang dan cocokkan nama usaha, lalu muat ulang kasir. Tanpa gambar, gunakan kode cetak usaha.

Pastikan diskon kurang dari subtotal. Ketuk **Bayar**, lalu pilih satu metode.

- **Tunai** — Jika pelanggan menyerahkan Rp50.000, ketik `50000` di **Uang diterima (Rp)**. Periksa kembalian **Rp25.000**, lalu pilih **Selesaikan pembayaran**. Serahkan kembaliannya.
- **QRIS** — Minta pelanggan memindai kode QRIS usaha. Periksa mutasi di aplikasi penyedia QRIS milik usaha. Setelah Rp25.000 benar-benar masuk, centang konfirmasi dan pilih **Selesaikan pembayaran**. DIKABARI POS mencatat konfirmasi kasir secara manual.

Setelah muncul **Pembayaran berhasil**, periksa nomor transaksi. Pilih kertas **58 mm** atau **80 mm** lalu **Cetak struk**, atau gunakan **Bagikan via WhatsApp** dengan persetujuan pelanggan. Periksa penerima sebelum mengirim. Untuk cetak ulang, buka **Transaksi**, cari berdasarkan nomor, tanggal, atau metode pembayaran, lalu pilih **Lihat struk**.

> **Koneksi terputus saat membayar?** Jangan menagih pelanggan dua kali. Sambungkan kembali internet. Pilih **Cek status pembayaran**. Jika server menyatakan transaksi belum tercatat, tombol **Coba lagi** mengirim ulang pesanan yang sama. Bila ragu, pilih **Periksa riwayat transaksi** dan cocokkan waktu, jumlah, metode, serta nomor transaksi sebelum memasukkan pesanan baru. Aplikasi tidak menyinkronkan transaksi luring.

## Tutup sif

1. Buka **Sif kasir → Periksa dan tutup sif**. Hitung semua uang tunai di laci.
2. Ketik nominal yang benar-benar ada di **Saldo akhir di laci (Rp)**. Bandingkan dengan **Saldo seharusnya**. Jika ada selisih, periksa daftar transaksi dan pengembalian, lalu hitung ulang.
3. Pilih **Tutup sif** dan konfirmasi. Sif yang sudah ditutup tidak dapat diubah. Pilih **Keluar** sebelum menyerahkan perangkat kepada kasir berikutnya.

Misalnya, saldo awal Rp100.000 dan hanya ada satu pesanan contoh. Jika dibayar tunai, saldo seharusnya **Rp125.000**. Jika uang aktual Rp124.000, aplikasi menampilkan kekurangan Rp1.000. Jika pesanan dibayar lewat QRIS, saldo tunai tetap **Rp100.000**.

Jika menerima uang muka servis tunai, hitung uang itu pada sif penerimaan. Saat pelunasan, hanya sisa tagihan yang dibayar tunai yang menambah saldo laci. Periksa bagian **Uang muka servis** dan **Pengembalian pada sif ini** jika ada selisih.

## Stok dan laporan

Pemilik dapat melihat **Ringkasan** untuk mengetahui tren omzet, produk terlaris, transaksi terbaru dan item dengan stok di batas minimum atau lebih rendah. Penjualan satu gelas pada contoh mengurangi stok Es Kopi Susu satu unit.

- Di **Stok**, pilih produk untuk melihat riwayat. Gunakan **Stok masuk** untuk jumlah tambahan dan **Sesuaikan stok** untuk jumlah akhir hasil penghitungan. Jika tersisa 8 gelas dan ada tambahan 5, masukkan `5` pada **Stok masuk**. Jika hasil penghitungan fisik ternyata 12, masukkan `12` pada **Sesuaikan stok**. Isi catatan dan pilih **Simpan perubahan**.
- Di **Laporan**, pilih **Hari ini**, **Minggu ini**, atau **Bulan ini**. Untuk periode tertentu, isi **Dari tanggal** dan **Sampai tanggal** lalu ketuk **Terapkan**. Periode mingguan dimulai hari Senin. Pilih **Unduh CSV** untuk membuka data per transaksi di aplikasi lembar kerja. Simpan berkas dengan aman karena memuat nama kasir, HPP dan laba kotor.

Pesanan contoh menambah omzet Rp25.000 dan harga pokok penjualan (HPP) Rp7.000. Laba kotor bertambah **Rp18.000**. Biaya sewa, listrik, dan gaji belum dikurangkan.

Jika uang muka servis dan pelunasan memakai metode berbeda, transaksi muncul di kedua metode dengan porsi nominal masing-masing. Gunakan **Transaksi selesai** untuk menghitung jumlah penjualan agar tidak menghitung tiket dua kali.

## Koreksi transaksi

Hanya pemilik yang dapat mencatat pembatalan atau pengembalian dana. Keduanya berlaku untuk **seluruh nilai transaksi** dan hanya dapat dilakukan sekali.

1. Pastikan sif pemilik aktif. Buka **Transaksi → Lihat struk** dan cocokkan nomor, produk, nilai, serta metode pembayaran.
2. Pilih **Batalkan atau kembalikan dana**. Pilih **Batalkan transaksi** atau **Kembalikan seluruh dana**, lalu tulis alasannya.
3. Kembalikan uang kepada pelanggan secara langsung atau melalui penyedia QRIS. Aplikasi tidak mentransfer uang. Setelah dana dikembalikan, centang konfirmasi, tekan **Catat pengembalian**, lalu konfirmasi.

Stok yang dilacak saat penjualan akan kembali. Laporan mengoreksi omzet dan HPP pada **tanggal penjualan semula**. Pengembalian tunai mengurangi saldo **sif pemilik saat uang dikembalikan**. Saldo sif lama yang sudah ditutup tetap sama. Koreksi struk servis mencakup uang muka dan pelunasan serta membatalkan tiket dan garansi. Untuk tiket yang belum lunas, ikuti [pengembalian uang muka](SERVIS.md#jika-ada-kendala).

## Kelola langganan

**Pemilik** dapat membuka **Pengaturan → Langganan** untuk melihat ID usaha, masa aktif, tarif, dan perkiraan biaya perpanjangan. Hubungi pengelola dengan menyertakan ID usaha. Memilih durasi di layar perkiraan belum mengaktifkan langganan.

**Superadmin** membuka **Kelola usaha**, mencari nama usaha atau email pemilik, lalu memilih **Kelola**. Cocokkan ID dan pembayaran yang diterima. Pilih durasi 1–12 bulan dan tekan **Aktifkan langganan** atau **Perpanjang langganan**. Durasi ditambahkan ke akhir masa aktif termasuk sisa uji coba, atau dihitung dari sekarang jika sudah kedaluwarsa. Periksa tanggal akhir serta **Riwayat aktivitas admin** sebelum mengulangi tindakan.

- **Tangguhkan usaha** menghentikan akses operasional pemilik dan kasir serta pelacakan servis pelanggan. **Cabut penangguhan** membuka kembali akses jika masa aktif masih berlaku.
- Di **Paket langganan**, masukkan harga per bulan dan durasi uji coba, lalu tekan **Simpan paket**. Durasi uji coba berlaku untuk pendaftaran baru. Isi `0` hari untuk menonaktifkannya.

## Bantuan akses

| Kendala | Langkah yang bisa dicoba |
| --- | --- |
| Masuk ditolak | Periksa alamat masuk yang sesuai untuk akun toko atau superadmin. Jika percobaan dibatasi, tunggu hingga waktu yang tertera sebelum mencoba lagi. |
| Lupa kata sandi | Di halaman masuk pilih **Lupa kata sandi?**, masukkan email akun, lalu **Kirim tautan pemulihan**. Periksa folder spam. Buka tautan sekali pakai dalam 60 menit, isi email akun dan kata sandi baru, lalu pilih **Simpan kata sandi**. Masuk kembali dengan kata sandi baru. Pengiriman memerlukan layanan email yang sudah dikonfigurasi. |
| Kasir tidak bisa masuk | Pemilik dapat memeriksa **Akun aktif** di **Pengaturan → Kasir**, lalu memilih **Atur ulang kata sandi kasir** dan mengonfirmasi dengan kata sandi pemilik jika perlu. |
| Produk tidak muncul atau tidak bisa dipilih | Hapus filter pencarian. Minta pemilik memeriksa apakah produk diarsipkan, aktif, tersedia, dan stoknya cukup. |
| Hanya menu Pengaturan yang tersedia | Minta pemilik memeriksa status usaha dan masa aktif di **Pengaturan → Langganan**. Hubungi pengelola jika usaha ditangguhkan atau langganan kedaluwarsa. |
