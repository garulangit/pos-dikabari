# Katalog fitur DIKABARI POS

[README](../README.md) · [Langkah harian](PANDUAN-PENGGUNA.md) · [Panduan servis](SERVIS.md) · [Peran dan privasi](SECURITY.md) · [Status rilis](ROADMAP.md)

**160 tangkapan layar dari aplikasi lokal.** Pilih modul, buka bagian rincian, lalu klik gambar untuk membaca pada ukuran asli. Contoh menggunakan toko fiktif dan beberapa sesi terpisah. Angka antarcontoh tidak harus sama. Pembatasan peran dijalankan oleh server.

| Tujuan | Akses dan status | Langsung ke |
| --- | --- | --- |
| Mendaftar atau mengatur ulang sandi | Publik, tersedia. Halaman hukum masih draf | [Beranda dan akun](#akses-publik-dan-akun) · [Pemulihan](#pemulihan-akun) |
| Menjalankan toko | Pemilik, tersedia | [Dasbor](#dasbor) · [Katalog](#produk-dan-jasa) · [Stok](#stok) · [Laporan](#laporan) |
| Menerima pesanan | Kasir dan pemilik, tersedia | [Sif dan POS](#kasir-dan-penjualan) · [Pembayaran](#pembayaran-dan-gangguan-koneksi) · [Struk](#riwayat-dan-struk) |
| Mengoreksi atau menutup hari | Koreksi khusus pemilik. Kasir menutup sif sendiri | [Koreksi](#pembatalan-dan-pengembalian-dana) · [Tutup sif](#rekonsiliasi-dan-penutupan-sif) |
| Menangani barang titipan | Per toko, aktifkan terlebih dahulu | [Servis](#servis) · [Penerimaan](#pengaturan-servis-dan-penerimaan-barang) · [Penawaran](#penawaran-dan-pekerjaan-teknisi) · [Pelunasan](#pelunasan-dan-garansi) |
| Memantau perbaikan | Pelanggan tanpa login pada toko yang mengaktifkan servis | [Pelacakan dan QR](#pelacakan-pelanggan) |
| Mengelola akses dan masa aktif | Tiap peran memiliki pengaturan sendiri | [Pengaturan](#pengaturan) · [Superadmin](#administrasi-platform) |
| Menangani kegagalan | Pesan umum dan batas pengujian | [Bantuan](#pesan-kesalahan) · [Verifikasi](#cakupan-verifikasi) |

## Akses publik dan akun

Di `/` pengunjung melihat pratinjau kasir, fitur, harga dari pengaturan platform, masa uji dan tanya jawab. **Daftar usaha** atau **Coba gratis** membuka `/register` untuk membuat usaha dan akun pemilik. Usaha yang aktif masuk ke ringkasan. Akun yang sudah terdaftar menggunakan `/login`.

![Beranda dan pratinjau kasir](screenshots/publik/beranda.webp)

<details>
<summary>Beranda lengkap, menu ponsel dan dokumen hukum</summary>

| Halaman lengkap | Beranda ponsel | Navigasi terbuka |
| --- | --- | --- |
| ![Fitur, harga dan tanya jawab](screenshots/publik/fitur.webp) | ![Bagian awal beranda ponsel](screenshots/publik/ponsel.webp) | ![Menu beranda di ponsel](screenshots/publik/menu.webp) |

Halaman `/privasi` dan `/ketentuan` tersedia dari halaman publik dan pendaftaran. Keduanya memuat pemberitahuan draf dan masih memerlukan tinjauan pemilik.

| Kebijakan privasi | Ketentuan layanan |
| --- | --- |
| ![Draf kebijakan privasi](screenshots/publik/privasi.webp) | ![Draf ketentuan layanan](screenshots/publik/ketentuan.webp) |

</details>

| Masuk | Daftarkan usaha |
| --- | --- |
| ![Formulir masuk untuk pengguna toko](screenshots/publik/masuk.webp) | ![Identitas usaha, pemilik dan akun](screenshots/publik/daftar.webp) |

<details>
<summary>Pendaftaran pertama dan akses dari ponsel</summary>

| Daftar | Tampilan awal | Masuk | Akses gagal |
| --- | --- | --- | --- |
| ![Pendaftaran pemilik](screenshots/publik/daftar-ponsel.webp) | ![Ringkasan usaha baru tanpa transaksi](screenshots/publik/sambutan.webp) | ![Masuk di ponsel](screenshots/publik/masuk-ponsel.webp) | ![Peringatan saat verifikasi akun gagal](screenshots/publik/galat.webp) |

Pendaftaran memerlukan nama usaha, nama pemilik, email unik dan konfirmasi sandi. Pemilik menambahkan akun kasir melalui [Pengaturan](#pengaturan). Gunakan menu keluar untuk mengakhiri sesi.

</details>

### Pemulihan akun

Pilih **Lupa kata sandi?** di halaman masuk. Isi email pada `/forgot-password`. Respons permintaan tetap umum demi privasi. Untuk akun aktif yang sesuai dengan host, aplikasi mencoba mengirim tautan sekali pakai. Isikan email dan kata sandi baru pada `/reset-password/{token}`, lalu masuk kembali.

<details>
<summary>Formulir, contoh email, pemulihan berhasil dan tautan yang telah dipakai</summary>

| Permintaan | Konfirmasi |
| --- | --- |
| ![Formulir lupa kata sandi](screenshots/publik/lupa.webp) | ![Konfirmasi generik tanpa mengungkap keberadaan akun](screenshots/publik/permintaan.webp) |

![Email pemulihan yang dirender dari templat lokal dengan masa berlaku 60 menit](screenshots/publik/email.webp)

| Atur ulang | Berhasil | Tautan digunakan ulang |
| --- | --- | --- |
| ![Masukkan email dan konfirmasi sandi baru](screenshots/publik/atur-ulang.webp) | ![Masuk kembali setelah penggantian sandi](screenshots/publik/berhasil.webp) | ![Penolakan tautan yang sudah dipakai](screenshots/publik/kedaluwarsa.webp) |

</details>

## Ringkasan dan katalog

**Status** · Tersedia bagi pemilik selama masa uji coba atau langganan aktif. Setiap toko memiliki katalog, persediaan, dan laporan sendiri. Rute ada di [catalog.php](../routes/catalog.php) dan [reports.php](../routes/reports.php).

### Dasbor

Di **Ringkasan** (`/dashboard`), pilih **Hari ini**, **Minggu ini**, atau **Bulan ini**. Grafik menampilkan omzet per jam untuk hari ini dan per hari untuk dua periode lainnya. Pilih transaksi untuk membuka struk atau item yang menipis untuk memeriksa persediaannya. Peringatan stok selalu memakai saldo saat ini.

![Ringkasan bulanan dengan grafik omzet, lima produk terlaris, transaksi terakhir, dan peringatan stok](screenshots/pemilik/ringkasan.webp)

<details>
<summary>Bandingkan dasbor mingguan di tablet dan harian di ponsel</summary>

| Tablet | Ponsel |
| --- | --- |
| ![Grafik mingguan mulai Senin dan pintasan laporan](screenshots/pemilik/ringkasan-tablet.webp) | ![Ringkasan hari ini dengan tren per jam](screenshots/pemilik/ringkasan-ponsel.webp) |

</details>

### Produk dan jasa

Di **Produk** (`/products`), cari nama, SKU, atau kode batang. Saring berdasarkan jenis, kategori, dan status. Saat modul Servis aktif, label menu menjadi **Produk & Jasa**. Ketiga jenis item tetap bisa dibuat dan dijual langsung tanpa membuka tiket.

![Tabel katalog toko dengan produk, jasa, suku cadang, harga, stok, dan status](screenshots/pemilik/katalog.webp)

<details>
<summary>Pencarian dan filter katalog pada tablet dan ponsel</summary>

| Produk tersedia kategori Kopi | Kategori Servis | Item tidak tersedia |
| --- | --- | --- |
| ![Filter jenis, kategori, dan status di tablet](screenshots/pemilik/katalog-filter.webp) | ![Kartu jasa dan suku cadang di ponsel](screenshots/pemilik/katalog-ponsel.webp) | ![Kopi Tubruk setelah opsi Tersedia dimatikan](screenshots/pemilik/katalog-tidak-tersedia.webp) |

</details>

<details>
<summary>Tambah produk, jasa, atau suku cadang</summary>

Pilih **Tambah produk atau jasa** (`/products/create`). Isi nama, kategori, harga jual, dan modal per unit. Pilih foto jika perlu. Atur status penjualan sebelum menyimpan. Foto pada katalog dan mesin kasir dimuat dari `/products/{id}/image` dengan sesi pengguna toko.

**Produk** dapat memakai varian, grup pilihan, dan pelacakan stok. Contoh berikut memakai dua ukuran dan stok awal 40 unit.

| Desktop | Ponsel |
| --- | --- |
| ![Produk Kopi Tubruk dengan foto, varian ukuran, dan ambang stok](screenshots/pemilik/katalog-produk.webp) | ![Form produk satu kolom di ponsel](screenshots/pemilik/katalog-produk-ponsel.webp) |

**Jasa** tidak memakai stok. Pemilik dapat mengizinkan kasir menyesuaikan harga dasar. Tambahan harga pilihan tetap dihitung terpisah.

![Form jasa perawatan mesin kopi dengan harga yang dapat disesuaikan](screenshots/pemilik/katalog-jasa.webp)

**Suku cadang** mengaktifkan pelacakan stok saat dipilih di form. Periksa stok awal dan batas peringatan sebelum menyimpan.

![Form suku cadang filter mesin kopi dengan stok awal 8 dan batas 3](screenshots/pemilik/katalog-suku-cadang.webp)

</details>

<details>
<summary>Ubah item, periksa duplikasi, arsipkan, dan pulihkan</summary>

Pilih **Ubah** (`/products/{id}/edit`) untuk mengganti foto, status, varian, atau grup pilihan. Perubahan jumlah barang yang sudah tercatat dilakukan lewat **Kelola stok**.

![Form perubahan item dengan varian, pilihan gula dan es, serta topping](screenshots/pemilik/katalog-ubah.webp)

SKU dan kode batang masing-masing harus unik di toko, termasuk pada item yang sudah diarsipkan.

![Validasi saat SKU jasa sudah digunakan produk lain](screenshots/pemilik/katalog-validasi.webp)

Buka **Arsipkan item** lalu konfirmasi. Item hilang dari kasir dan riwayat transaksi tetap tersimpan. Untuk mengembalikan item, pilih filter **Arsip** lalu **Pulihkan**.

| Konfirmasi arsip | Pemulihan |
| --- | --- |
| ![Konfirmasi arsip pada form perubahan item](screenshots/pemilik/katalog-arsipkan.webp) | ![Daftar item arsip dan tombol Pulihkan](screenshots/pemilik/katalog-arsip.webp) |

</details>

### Stok

Buka **Stok** (`/inventory`) untuk melihat item yang dilacak dari saldo terendah dan riwayat mutasi seluruh toko. Filter **Stok menipis** menampilkan item dengan saldo sama dengan atau di bawah batasnya. Pilih satu item untuk membuka **Kelola stok** (`/inventory/{id}`).

| Persediaan toko | Filter di ponsel |
| --- | --- |
| ![Daftar stok, batas tiap item, dan riwayat semua produk](screenshots/pemilik/persediaan.webp) | ![Tiga item dengan stok menipis atau habis](screenshots/pemilik/persediaan-menipis.webp) |

<details>
<summary>Stok masuk, penyesuaian, riwayat, dan penolakan saldo lama</summary>

1. **Stok masuk** meminta jumlah yang ditambahkan. Dalam contoh, 8 filter ditambah 5 menjadi 13.
2. **Sesuaikan stok** meminta jumlah fisik akhir. Satu filter rusak, sehingga pemilik memasukkan 12. Isi catatan untuk setiap perubahan dan periksa pratinjau saldo sebelum menyimpan.

| Kiriman pemasok | Hitung ulang |
| --- | --- |
| ![Penambahan lima filter beserta catatan pemasok](screenshots/pemilik/persediaan-masuk.webp) | ![Penyesuaian saldo fisik menjadi dua belas filter](screenshots/pemilik/persediaan-koreksi.webp) |

Riwayat mencatat selisih dan saldo setelah setiap mutasi. Jika tab lain sudah mengubah stok, sistem menolak penyimpanan dari halaman lama. Periksa saldo terbaru sebelum mengisi ulang.

| Riwayat item | Konflik dua tab |
| --- | --- |
| ![Mutasi stok awal, kiriman, dan penyesuaian satu unit](screenshots/pemilik/persediaan-riwayat.webp) | ![Peringatan bahwa stok berubah sejak form dibuka](screenshots/pemilik/persediaan-selisih.webp) |

</details>

### Laporan

Di **Laporan** (`/reports`), pilih periode atau isi dua tanggal dan tekan **Terapkan**. Bandingkan omzet, laba kotor, rata-rata transaksi, penjualan per kasir, metode pembayaran, dan produk terlaris. Gunakan **Unduh CSV** (`/reports/export`) untuk meninjau transaksi pada periode yang sama.

![Laporan bulanan dengan perhitungan laba kotor, omzet per kasir, metode pembayaran, dan produk terlaris](screenshots/pemilik/laporan.webp)

<details>
<summary>Rentang tanggal dan cara membaca angka laporan</summary>

- Laba kotor adalah omzet dikurangi HPP transaksi selesai. Gaji, sewa, dan beban operasional lain belum diperhitungkan.
- Pembatalan dan pengembalian dana mengoreksi periode penjualan awal. Lihat sif untuk arus kas pada hari pengembalian.
- Bila uang muka servis dan pelunasan memakai metode berbeda, transaksi muncul di kedua metode sesuai porsinya. Penjualan dihitung sekali dalam total transaksi selesai.
- Unduhan CSV diuji di sesi lokal. File berisi satu baris per penjualan, termasuk status dan waktu koreksi bila ada.

| Rentang khusus | Ponsel |
| --- | --- |
| ![Laporan setelah menerapkan rentang tanggal khusus](screenshots/pemilik/laporan-rentang.webp) | ![Susunan laporan satu kolom di ponsel](screenshots/pemilik/laporan-ponsel.webp) |

</details>

## Kasir dan penjualan

**Tersedia untuk pemilik dan kasir.** Buka sif, pilih item, terima pembayaran, lalu cetak struk. Kasir melihat transaksi dan sifnya sendiri. Pemilik juga bisa meninjau transaksi dan menutup sif anggota tim di usaha yang sama.

### Membuka sif dan memilih item

Masukkan jumlah uang di laci di **Sif kasir** (`/shifts`) atau langsung di **Kasir** (`/pos`). Setiap orang memakai sifnya sendiri. Setelah sif aktif, pilih kategori atau cari nama, jenis, SKU maupun barcode. Tekan Enter untuk memilih kode yang cocok atau satu-satunya hasil.

![Katalog, jumlah tiap item, diskon dan total pesanan di layar lebar](screenshots/kasir/desktop.webp)

<details>
<summary>Formulir saldo awal, navigasi, tablet dan pencarian di ponsel</summary>

![Buka sif baru di atas tabel riwayat sif](screenshots/kasir/buka-sif.webp)

| Saldo awal dari kasir | Menu kasir di ponsel | Katalog ponsel |
| --- | --- | --- |
| ![Saldo sebelum berjualan](screenshots/kasir/buka-kasir.webp) | ![Navigasi samping terbuka](screenshots/kasir/navigasi.webp) | ![Katalog dua kolom](screenshots/kasir/ponsel.webp) |

![Katalog empat kolom di tablet](screenshots/kasir/tablet.webp)

| Pilih kategori | Cari SKU | Hapus filter |
| --- | --- | --- |
| ![Kategori Kopi](screenshots/kasir/kategori.webp) | ![Satu kecocokan SKU](screenshots/kasir/cari-sku.webp) | ![Pencarian kosong dan tombol Tampilkan semua](screenshots/kasir/pencarian-kosong.webp) |

</details>

### Menyusun pesanan

Pilih varian dan tambahan jika tersedia. Ubah jumlah atau catatan, pilih **Makan di tempat** atau **Bawa pulang**, lalu masukkan diskon dalam rupiah. Contoh di bawah menunjukkan es kopi besar dengan tambahan boba seharga Rp26.000. Diskon Rp1.000 membuat tagihan menjadi Rp25.000.

| Varian dan tambahan | Ubah item | Keranjang |
| --- | --- | --- |
| ![Pilih ukuran besar dan boba](screenshots/kasir/pilihan.webp) | ![Ubah pilihan gula sebelum menyimpan](screenshots/kasir/ubah.webp) | ![Pesanan bawa pulang setelah diskon](screenshots/kasir/keranjang.webp) |

<details>
<summary>Validasi diskon, harga jasa dan transaksi langsung</summary>

Pada [versi 1.0.2](RELEASE-1.0.2.md), diskon dan jenis pesanan tersedia di **Lainnya**. Gambar di bagian ini menunjukkan versi sebelumnya. Diskon harus lebih kecil dari subtotal. Keranjang yang berisi jasa atau suku cadang memakai label **Transaksi langsung**. Kasir dapat mengubah harga per unit untuk jasa yang ditandai fleksibel dalam katalog. Penjualan langsung ini tidak membuka tiket servis.

| Diskon sebesar subtotal | Harga jasa per unit | Keranjang dengan jasa |
| --- | --- | --- |
| ![Tombol bayar dinonaktifkan karena total nol](screenshots/kasir/diskon.webp) | ![Harga acuan dan harga jasa giling kopi yang disepakati](screenshots/kasir/harga-jasa.webp) | ![Transaksi langsung untuk jasa giling kopi](screenshots/kasir/langsung.webp) |

</details>

### Pembayaran dan gangguan koneksi

Untuk tunai, masukkan nominal yang diterima dan lihat kembalian. Untuk QRIS, periksa mutasi di aplikasi pembayaran usaha lalu centang konfirmasi penerimaan. Aplikasi mencatat QRIS secara manual. Contoh desktop memperlihatkan transaksi lain senilai Rp58.000.

| Tunai | QRIS sebelum konfirmasi |
| --- | --- |
| ![Rp50.000 diterima untuk tagihan Rp25.000](screenshots/kasir/tunai.webp) | ![Konfirmasi QRIS masih kosong](screenshots/kasir/konfirmasi-qris.webp) |

![Kasir telah mengonfirmasi penerimaan QRIS untuk empat item](screenshots/kasir/qris.webp)

<details>
<summary>Ketika koneksi terputus sebelum atau sesudah pembayaran dikirim</summary>

**Jangan terima pembayaran kedua.** Saat luring, penyelesaian diblokir. Jika status belum diketahui, pilih **Cek status pembayaran** dan periksa riwayat. Bila transaksi belum tercatat, pilih **Coba lagi** dari dialog yang sama. Dalam pengujian lokal, respons sengaja diputus setelah server mencatat penjualan. Pengulangan dengan kunci yang sama membuka struk semula dan jumlah transaksi tetap satu.

| Sebelum dikirim | Respons hilang setelah disimpan |
| --- | --- |
| ![Pembayaran diblokir saat luring](screenshots/kasir/luring.webp) | ![Pilihan Coba lagi dan Periksa riwayat transaksi](screenshots/kasir/ulangi.webp) |

</details>

### Riwayat dan struk

Cari nomor transaksi, tanggal atau metode pembayaran di **Transaksi** (`/sales`). Filter metode juga memeriksa metode uang muka. Pilih nomor atau **Lihat struk** untuk membuka `/sales/{id}`. Dari sana, pilih lebar kertas dan cetak atau buka tautan berbagi WhatsApp.

![Riwayat penjualan dengan status lunas, dibatalkan dan dana dikembalikan](screenshots/kasir/riwayat.webp)

<details>
<summary>Filter transaksi, struk tunai, struk QRIS dan tampilan cetak</summary>

| Filter nomor dan QRIS | Hasil di ponsel |
| --- | --- |
| ![Pencarian pada tabel transaksi](screenshots/kasir/filter.webp) | ![Hasil filter pada layar kecil](screenshots/kasir/riwayat-ponsel.webp) |

| Tunai 58 mm di ponsel | Tunai 80 mm di desktop | QRIS di desktop |
| --- | --- | --- |
| ![Struk tunai pada ponsel](screenshots/kasir/struk-58.webp) | ![Struk tunai beserta kembalian](screenshots/kasir/struk-80.webp) | ![Struk transaksi QRIS](screenshots/kasir/struk-qris.webp) |

Dua gambar berikut merekam bagian struk ketika Chromium menggunakan gaya cetak. Pencetakan pada printer fisik dan pengiriman melalui WhatsApp belum diverifikasi.

| Kertas 58 mm | Kertas 80 mm |
| --- | --- |
| ![Tata letak cetak sempit](screenshots/kasir/cetak-58.webp) | ![Tata letak cetak lebar](screenshots/kasir/cetak-80.webp) |

</details>

### Pembatalan dan pengembalian dana

**Khusus pemilik dengan sif aktif.** Buka transaksi lunas dan pilih **Batalkan atau kembalikan dana**. Pilih tindakan, masukkan alasan, kembalikan seluruh dana secara manual lalu konfirmasikan pencatatan. Kedua tindakan memulihkan stok yang dilacak saat penjualan. Bagian tunai mengurangi kas sif pengembalian. Untuk penjualan dari tiket servis, tindakan ini juga membatalkan tiket dan garansinya.

| Tindakan | Hasil pada detail transaksi |
| --- | --- |
| ![Formulir pengembalian dana tunai](screenshots/kasir/form-pengembalian.webp) | ![Status dana dikembalikan beserta alasan](screenshots/kasir/pengembalian.webp) |
| ![Pembatalan transaksi QRIS dengan alasan pencatatan ganda](screenshots/kasir/form-pembatalan.webp) | ![Status dibatalkan beserta alasan](screenshots/kasir/pembatalan.webp) |

### Rekonsiliasi dan penutupan sif

Di **Sif kasir**, buka **Periksa dan tutup sif** atau pilih **Lihat sif** (`/shifts/{id}`). Cocokkan saldo awal, penerimaan dan pengembalian tunai dengan isi laci. QRIS tidak menambah uang tunai. Contoh ini menunjukkan saldo awal Rp100.000 ditambah penjualan tunai Rp25.000. Masukkan hasil hitung fisik, tinjau selisih lalu konfirmasikan penutupan. Saldo sif tertutup tidak dapat diedit.

![Saldo akhir Rp125.000 sesuai dengan perhitungan kas](screenshots/kasir/rekonsiliasi.webp)

<details>
<summary>Riwayat, selisih, sif tertutup dan pengembalian pada sif pemilik</summary>

![Sif aktif dan daftar sif sebelumnya](screenshots/kasir/sif-aktif.webp)

| Selisih saat menghitung | Setelah penutupan |
| --- | --- |
| ![Peringatan kas kurang Rp5.000](screenshots/kasir/selisih.webp) | ![Sif selesai beserta saldo akhir](screenshots/kasir/selesai.webp) |

![Rincian transaksi dan pengembalian dana di sif pemilik](screenshots/kasir/sif-pemilik.webp)

![Pemilik meninjau sif kasir di ponsel](screenshots/kasir/sif-ponsel.webp)

</details>

## Servis

**Tersedia per toko, diaktifkan pemilik.** Gunakan tiket untuk barang titipan. Jasa yang langsung selesai bisa dijual lewat kasir. Contoh berikut mengikuti TV LED yang masuk ke Jaya Elektronik sampai diserahkan kembali. Lihat juga [panduan servis](SERVIS.md).

Di `/servis`, pemilik melihat pekerjaan per kelompok, pendapatan jasa dan suku cadang dari tiket lunas bulan ini, uang muka aktif serta sisa tagihan yang sudah disetujui. Kasir dapat mengurus tiket toko tanpa melihat ringkasan keuangan pemilik.

![Ringkasan servis pemilik dengan pekerjaan prioritas, target dan pendapatan](screenshots/servis/ringkasan.webp)

<details>
<summary>Bandingkan peran di ponsel dan telusuri antrean</summary>

| Pemilik | Kasir |
| --- | --- |
| ![Kartu dan ringkasan pendapatan](screenshots/servis/ringkasan-ponsel.webp) | ![Kartu dan pencarian tiket terbuka](screenshots/servis/kasir.webp) |

Pilih **Tiket terbuka** untuk melihat pekerjaan yang belum ditutup. Kartu **Terlambat** menampilkan pekerjaan yang melewati target dan belum siap diambil. Filter status dan teknisi berlaku di dalam kelompok terpilih. Kembali ke **Semua tiket** untuk pencarian lintas kelompok.

| Tiket terbuka | Terlambat |
| --- | --- |
| ![Pekerjaan yang masih berjalan](screenshots/servis/terbuka.webp) | ![Target terlewat ditandai merah](screenshots/servis/terlambat.webp) |

| Filter gabungan | Pencarian tanpa hasil |
| --- | --- |
| ![Filter teknisi Putri dan status sedang diperbaiki](screenshots/servis/filter.webp) | ![Tidak ada kecocokan di kelompok Selesai](screenshots/servis/kosong.webp) |

</details>

### Pengaturan servis dan penerimaan barang

Pemilik membuka **Pengaturan → Servis** di `/settings/repairs`. Atur alamat pelacakan, empat nama tahap, pesan WhatsApp, nota, garansi, jenis barang dan kolom tambahan. Setelah tiket pertama, alamat terkunci agar QR lama tetap berlaku. Teknisi di sini adalah nama untuk penugasan. Mereka tidak memperoleh akun dari daftar ini.

<details>
<summary>Lihat contoh bidang elektronik, daftar teknisi dan riwayat pelanggan</summary>

![Pengaturan servis dengan contoh elektronik](screenshots/servis/pengaturan.webp)

![Tambah, ubah atau nonaktifkan teknisi](screenshots/servis/teknisi.webp)

Di `/servis/pelanggan`, cari nama atau nomor telepon, buka riwayat di `/servis/pelanggan/{id}`, lalu pilih **Terima servis**. Formulir penerimaan juga bisa mencatat pelanggan baru. Bila nomor sudah terdaftar di toko yang sama, pilih data lama setelah memeriksa identitasnya.

| Pencarian pelanggan | Riwayat per pelanggan |
| --- | --- |
| ![Daftar pelanggan dan jumlah tiket](screenshots/servis/pelanggan.webp) | ![Daftar barang yang pernah dititipkan](screenshots/servis/riwayat-pelanggan.webp) |

| Pelanggan baru | Nomor terdaftar |
| --- | --- |
| ![Formulir pelanggan baru](screenshots/servis/pelanggan-baru.webp) | ![Pilihan menggunakan kembali nomor yang terdaftar](screenshots/servis/nomor-terdaftar.webp) |

</details>

Di `/servis/baru`, catat keluhan, kondisi, kelengkapan dan rencana pengerjaan. Pisahkan catatan internal dari pesan untuk pelanggan. Setelah disimpan, petugas dapat mencetak nota atau menyiapkan pesan.

![Formulir penerimaan TV LED dengan kolom ukuran dan daya](screenshots/servis/penerimaan.webp)

<details>
<summary>Bandingkan lampiran privat dengan logo toko untuk publik</summary>

Pada tiket tablet, petugas mengunggah tangkapan halaman awal DIKABARI POS sebagai contoh berkas **Foto kondisi awal**. Pratinjau pada tiket membuka JPEG privat di `/servis/{id}/foto`. Saat diuji tanpa sesi petugas, permintaan diarahkan ke halaman masuk.

| Memilih berkas | Pratinjau internal |
| --- | --- |
| ![Formulir penerimaan tablet dengan lampiran PNG](screenshots/servis/lampiran.webp) | ![Gambar kondisi awal di samping keluhan](screenshots/servis/foto.webp) |

Pemilik juga dapat mengunggah logo melalui profil usaha dan memilih **Tampilkan logo usaha di halaman publik**. Contoh ini memakai ikon aplikasi sebagai logo uji. Pelanggan bisa melihat logo dari `/cek/{slug}/logo` tanpa login ketika diizinkan.

![Logo yang diunggah muncul di kepala halaman](screenshots/servis/logo.webp)

</details>

<details>
<summary>Lihat detail tiket, nota, WhatsApp dan uang muka</summary>

Di `/servis/{id}`, periksa nomor tiket dan penerima pesan sebelum membagikan tautan. **Bagikan via WhatsApp** menyiapkan pesan untuk dikirim manual. QR pada nota di `/servis/{id}/nota` dan tautan pribadi disamarkan di gambar.

| Detail tiket | Persiapan pesan |
| --- | --- |
| ![Data barang dan kontrol pekerjaan](screenshots/servis/detail.webp) | ![Pemeriksaan penerima sebelum membuka WhatsApp](screenshots/servis/bagikan.webp) |

Petugas dapat menerima barang sebelum membuka sif. Pembayaran memerlukan sif aktif. Hanya satu uang muka dapat aktif pada satu waktu. Contoh formulir memperlihatkan opsi QRIS, sedangkan tiket TV ini memakai uang muka tunai Rp100.000.

| Nota penerimaan | Tanpa sif aktif | Opsi uang muka QRIS |
| --- | --- | --- |
| ![Rincian TV, kelengkapan dan area QR privat](screenshots/servis/nota.webp) | ![Petunjuk membuka sif kasir](screenshots/servis/tanpa-sif.webp) | ![Verifikasi dana QRIS sebelum mencatat uang muka](screenshots/servis/uang-muka.webp) |

</details>

### Pelacakan pelanggan

Tanpa login, pelanggan membuka `/cek/{slug}`, lalu memasukkan nomor tiket dan empat digit terakhir nomor WhatsApp. Hasilnya terbatas. QR atau tautan privat `/cek/{slug}/t/{token}` juga menampilkan pesan toko, rincian biaya dan garansi jika tersedia.

| Formulir pencarian | Hasil pencarian manual | Pelacakan privat saat perbaikan |
| --- | --- | --- |
| ![Nomor tiket dan empat digit terakhir](screenshots/servis/pencarian.webp) | ![Tampilan terbatas setelah barang diterima](screenshots/servis/hasil.webp) | ![Pesan dari toko dan sisa tagihan](screenshots/servis/pelacakan.webp) |

<details>
<summary>Lihat pencarian gagal, antrean dan kondisi yang perlu perhatian</summary>

| Data tidak cocok | Masuk antrean |
| --- | --- |
| ![Kesalahan tanpa petunjuk bagian mana yang salah](screenshots/servis/salah.webp) | ![Tahap kedua setelah penerimaan](screenshots/servis/antrean.webp) |

| Menunggu keputusan | Menunggu komponen |
| --- | --- |
| ![Pemberitahuan untuk membuka tautan persetujuan terpisah](screenshots/servis/menunggu.webp) | ![Pesan saat menunggu suku cadang](screenshots/servis/suku-cadang.webp) |

</details>

### Penawaran dan pekerjaan teknisi

Petugas menyusun diagnosis dan biaya dari katalog toko. Pilih item aktif dan tersedia tanpa varian atau tambahan. Penawaran belum mencadangkan stok. Pelanggan memberi keputusan melalui tautan terpisah di `/cek/{slug}/penawaran/{token}`. Tautan berlaku tiga hari, gugur setelah dijawab atau diganti. Setiap revisi memerlukan persetujuan baru.

| Susun biaya dari katalog | Kirim tautan kepada pelanggan |
| --- | --- |
| ![Jasa perbaikan TV dan modul daya](screenshots/servis/susun-penawaran.webp) | ![Versi pertama menunggu keputusan](screenshots/servis/kirim-penawaran.webp) |

<details>
<summary>Ikuti penolakan pertama, revisi, persetujuan dan pembaruan progres</summary>

| Penawaran ditolak | Tautan lama tidak berlaku |
| --- | --- |
| ![Keputusan penolakan](screenshots/servis/ditolak.webp) | ![Tautan yang sudah dipakai mengembalikan HTTP 410](screenshots/servis/kedaluwarsa.webp) |

| Revisi biaya | Pekerjaan disetujui |
| --- | --- |
| ![Revisi dengan rincian garansi dan total Rp350.000](screenshots/servis/penawaran.webp) | ![Konfirmasi pelanggan menyetujui perbaikan](screenshots/servis/disetujui.webp) |

Muat ulang tiket untuk melihat keputusan. Setelah persetujuan, petugas bisa mencatat penantian komponen, perbaikan, pengujian dan kesiapan pengambilan. Pelanggan mengikuti empat tahap utama.

| Riwayat versi | Progres petugas |
| --- | --- |
| ![Perbandingan versi pertama dan kedua](screenshots/servis/revisi.webp) | ![Status, teknisi, target, kabar publik dan catatan internal](screenshots/servis/progres.webp) |

</details>

### Pelunasan dan garansi

Pada tiket **Siap diambil** yang disetujui, buka **Pembayaran**. Dari total Rp350.000 dan uang muka Rp100.000 tersisa Rp250.000. Selesaikan pembayaran di tiket agar penjualan dan pengurangan stok terlacak tercatat sekali. Setelah menyerahkan barang, pilih **Selesai** untuk mencatat waktu penyerahan dan awal garansi.

| Siap diambil | Pelunasan tunai | Struk servis |
| --- | --- | --- |
| ![Pelanggan diminta membawa nota](screenshots/servis/siap.webp) | ![Tunai Rp300.000 dengan kembalian Rp50.000](screenshots/servis/pelunasan.webp) | ![Struk memisahkan uang muka dan pelunasan](screenshots/servis/struk.webp) |

<details>
<summary>Lihat opsi QRIS, serah terima, riwayat dan garansi</summary>

| Konfirmasi manual QRIS | Langkah setelah lunas |
| --- | --- |
| ![Opsi pelunasan QRIS](screenshots/servis/pelunasan-qris.webp) | ![Petunjuk untuk menandai selesai sesudah menyerahkan TV](screenshots/servis/penyerahan.webp) |

![Tiket ditutup dengan status lunas](screenshots/servis/selesai.webp)

| Riwayat internal | Tampilan pelanggan di ponsel |
| --- | --- |
| ![Urutan perubahan tiket dan pesan](screenshots/servis/riwayat-tiket.webp) | ![Status selesai, tanggal garansi dan biaya lunas](screenshots/servis/garansi-ponsel.webp) |

![Tampilan desktop setelah barang diserahkan](screenshots/servis/garansi.webp)

</details>

<details>
<summary>Jika pelanggan membatalkan servis atau barang tidak dapat diperbaiki</summary>

Sebelum pelunasan, pemilik harus mengembalikan uang muka aktif dan mencatat alasannya sebelum menutup pekerjaan tanpa penjualan. Contoh pembatalan kulkas menggunakan uang muka Rp50.000. Bila penjualan sudah tercatat, ikuti prosedur [koreksi melalui struk](SERVIS.md).

| Formulir pengembalian | Riwayat sesudah pengembalian |
| --- | --- |
| ![Konfirmasi uang muka sudah dikembalikan](screenshots/servis/pengembalian.webp) | ![Saldo uang muka kembali nol pada tiket kulkas](screenshots/servis/dikembalikan.webp) |

| Servis dibatalkan | Barang tidak dapat diperbaiki |
| --- | --- |
| ![Pelanggan menerima status dibatalkan](screenshots/servis/dibatalkan.webp) | ![Pemberitahuan mesin cuci tidak dapat diperbaiki](screenshots/servis/gagal.webp) |

</details>

**Batas verifikasi servis.** Simulasi lokal mencakup penolakan, persetujuan ulang, pelunasan tunai, pengembalian uang muka dan penutupan tiket. Gambar menunjukkan pratinjau cetak dan pilihan QRIS. Pencetakan fisik, pengiriman WhatsApp dan perpindahan dana nyata tidak diuji.

## Pengaturan

**Tersedia sesuai peran di `/settings`.** Pemilik usaha aktif dapat memilih **Usaha**, **Kasir**, [**Servis**](#pengaturan-servis-dan-penerimaan-barang), **Langganan** atau **Keamanan**. Kasir dan superadmin mengelola sandi masing-masing.

| Identitas usaha dan struk | Akun kasir |
| --- | --- |
| ![Pengaturan alamat, kontak, logo, kertas dan stok](screenshots/pengaturan/usaha.webp) | ![Tabel akun dan formulir tambah kasir](screenshots/pengaturan/kasir.webp) |

<details>
<summary>Logo, batas stok, pengelolaan kasir dan navigasi ponsel</summary>

Pada `?tab=business` isi identitas usaha, pilih lebar kertas dan catatan kaki struk. Atur larangan stok negatif untuk item yang dilacak. Logo tersimpan privat melalui `/settings/logo`. Pemilik bisa memilih menampilkan logo di portal servis.

Pada `?tab=cashiers` buat akun per petugas. Buka nama kasir untuk menyunting nama, status aktif atau mengatur ulang sandi dengan konfirmasi sandi pemilik.

| Logo uji setelah disimpan | Sunting kasir dan atur ulang sandi |
| --- | --- |
| ![Pratinjau logo dengan opsi hapus](screenshots/pengaturan/logo.webp) | ![Rincian kasir dan konfirmasi pemilik](screenshots/pengaturan/edit.webp) |

| Menu pemilik | Pengaturan di ponsel | Akun kasir |
| --- | --- | --- |
| ![Navigasi samping saat layar sempit](screenshots/pengaturan/menu.webp) | ![Formulir pengaturan usaha satu kolom](screenshots/pengaturan/ponsel.webp) | ![Formulir sandi kasir](screenshots/pengaturan/akun-kasir.webp) |

</details>

### Langganan dan keamanan

Pada `?tab=plan`, pilih 1–12 bulan untuk menghitung perkiraan biaya dengan Livewire. Masa aktif baru berubah setelah pengelola memperpanjang langganan. Sebutkan ID usaha saat menghubungi pengelola. Pada `?tab=security`, masukkan sandi saat ini dan konfirmasi penggantinya.

| Simulasi biaya tiga bulan | Keamanan akun |
| --- | --- |
| ![Estimasi perpanjangan Rp105.000](screenshots/pengaturan/langganan.webp) | ![Formulir ubah sandi pemilik](screenshots/pengaturan/keamanan.webp) |

<details>
<summary>Akses ketika langganan berakhir atau toko ditangguhkan</summary>

Pemilik masih dapat membuka langganan dan keamanan. Kasir hanya dapat membuka pengaturan keamanan. Operasi toko dan pelacakan publik dibatasi hingga status kembali aktif atau dalam masa uji.

| Masa aktif berakhir | Ditangguhkan |
| --- | --- |
| ![Peringatan kedaluwarsa di pengaturan](screenshots/pengaturan/kedaluwarsa.webp) | ![Peringatan penangguhan dan kontak bantuan](screenshots/pengaturan/ditangguhkan.webp) |

</details>

## Administrasi platform

**Khusus superadmin, tersedia di `/admin`.** Periksa jumlah usaha per status, cari nama usaha atau email pemilik, lalu buka **Kelola**. Harga bulanan pada panel paket digunakan juga untuk estimasi perpanjangan. Perubahan masa uji coba berlaku untuk pendaftaran baru. Riwayat di bagian bawah memuat aktivitas platform.

![Daftar usaha dengan empat status, formulir paket dan riwayat tindakan](screenshots/admin/usaha.webp)

<details>
<summary>Login admin, filter, aktivasi, perpanjangan dan pencabutan penangguhan</summary>

Ketika `ADMIN_URL` dikonfigurasi, gunakan halaman masuk pada host tersebut. Tanpa host terpisah, ketiga peran dapat memakai halaman masuk yang sama.

| Masuk pada host admin | Filter status dan nama usaha |
| --- | --- |
| ![Masuk khusus pengelola](screenshots/admin/masuk.webp) | ![Pencarian satu usaha dalam masa uji](screenshots/admin/filter.webp) |

Konfirmasikan pembayaran sebelum memilih durasi. Masa tambahan dihitung dari akhir masa aktif yang masih berlaku atau dari waktu aktivasi bila sudah kedaluwarsa. Penangguhan menghentikan akses dan membatalkan sesi lama. Cabut penangguhan sebelum memperpanjang toko yang ditangguhkan.

| Aktivasi | Perpanjangan atau penangguhan |
| --- | --- |
| ![Aktivasi langganan saat masa uji](screenshots/admin/aktivasi.webp) | ![Kelola usaha aktif dan pilih tiga bulan](screenshots/admin/kelola.webp) |

![Pencabutan penangguhan tanpa tambahan masa langganan](screenshots/admin/pulihkan.webp)

| Panel ponsel | Keamanan superadmin |
| --- | --- |
| ![Tampilan daftar usaha dan log di ponsel](screenshots/admin/ponsel.webp) | ![Perubahan sandi admin](screenshots/admin/akun.webp) |

</details>

## Pesan kesalahan

Jika pembayaran baru saja dilakukan, periksa riwayat sebelum mengulangi transaksi. Untuk masalah izin, pastikan peran, status akun dan masa aktif usaha. Halaman galat minimal dapat dirender tanpa aset hasil build.

<details>
<summary>Respons HTTP yang diamati pada aplikasi lokal</summary>

| Akses kasir ke laporan | Alamat tidak ditemukan | Metode permintaan salah |
| --- | --- | --- |
| ![403 akses terbatas](screenshots/bantuan/403.webp) | ![404 halaman tidak ditemukan](screenshots/bantuan/404.webp) | ![405 metode tidak diizinkan](screenshots/bantuan/405.webp) |

| Permintaan tanpa verifikasi sesi | Batas permintaan pemulihan |
| --- | --- |
| ![419 masuk kembali](screenshots/bantuan/419.webp) | ![429 tunggu sebelum mengulang](screenshots/bantuan/429.webp) |

</details>

<details>
<summary>Templat galat tambahan yang dirender terpisah</summary>

Enam contoh berikut berasal dari [templat Blade asli](../resources/views/errors/minimal.blade.php) yang dirender dengan kode HTTP terkait di lingkungan lokal. Pemicu operasional setiap kode belum diverifikasi. Beberapa alur menghasilkan pengalihan, pesan pada formulir atau JSON sesuai jenis permintaan.

| Autentikasi | Langganan | Unggahan |
| --- | --- | --- |
| ![401 perlu masuk](screenshots/bantuan/401.webp) | ![402 periksa masa aktif](screenshots/bantuan/402.webp) | ![413 ukuran berkas](screenshots/bantuan/413.webp) |

| Validasi | Gangguan server | Layanan belum tersedia |
| --- | --- | --- |
| ![422 periksa isian](screenshots/bantuan/422.webp) | ![500 gangguan layanan](screenshots/bantuan/500.webp) | ![503 coba kembali](screenshots/bantuan/503.webp) |

</details>

## Cakupan verifikasi

- **Sumber visual.** Chromium menjalankan aplikasi pada alamat lokal dengan SQLite sementara dan aset Vite. Gambar WebP mencakup halaman utuh, panel, dialog, bagian formulir dan emulasi cetak. Tampilan responsif meliputi ponsel 390 piksel, tablet dan desktop. [Tema terang](DESIGN_SYSTEM.md) adalah satu-satunya tema aplikasi saat audit. Kode QR dan tautan privat pada contoh servis disamarkan.
- **Rute.** Pada [revisi yang diperiksa](PROJECT_CONTEXT.md#ruang-lingkup-dan-versi), `php artisan route:list --except-vendor` mencatat 36 GET/HEAD, 24 POST dan 8 PUT. Dari 36 rute baca, 30 menyajikan halaman, `/settings/repairs` mengarah ke tab Servis, `/reports/export` mengunduh CSV dan empat rute menyajikan berkas gambar. Foto produk, logo privat, logo portal serta foto penerimaan ditunjukkan dalam konteks pemakaian. Aksi tulis diperlihatkan melalui formulir dan hasilnya.
- **Fungsi tanpa halaman mandiri.** [Pemeriksaan kesehatan dan antarmuka HTTP](ARCHITECTURE.md#antarmuka-http), cache aset PWA, perintah admin, cadangan dan pemulihan memiliki [prosedur pengujian](TESTING.md) tersendiri. Tidak ada halaman bisnis yang diketahui gagal diakses pada lingkungan demo dengan peran yang sesuai.
- **Belum terverifikasi di lapangan.** Email menggunakan templat lokal. Pengiriman SMTP atau WhatsApp, penerimaan dana QRIS nyata, cetak dan pemindaian pada perangkat fisik, instalasi PWA di perangkat pelanggan, DNS, TLS dan konfigurasi server tujuan memerlukan [pengujian staging](STAGING-HANDOFF.md).
