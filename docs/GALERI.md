# Galeri DIKABARI POS

[Beranda proyek](../README.md) · [Panduan pengguna](PANDUAN-PENGGUNA.md) · [Panduan pengembangan](PENGEMBANGAN.md)

Tujuh belas tangkapan layar dari aplikasi yang berjalan di Chromium dengan data fiktif Kedai Sore dan Jaya Elektronik. Pilih gambar untuk melihat detail. Layar kasir desktop memperlihatkan contoh pesanan berbeda dari transaksi ponsel.

[Beranda](#beranda) · [Kasir](#kasir-desktop) · [Ponsel](#pesanan-di-ponsel) · [Struk dan sif](#struk-dan-saldo-sif) · [Pemilik](#produk-dan-persediaan) · [Laporan](#ringkasan-dan-laporan) · [Superadmin](#administrasi-platform) · [Servis](#servis-elektronik)

## Beranda

Calon pemilik usaha dapat melihat fitur, harga, dan masa uji coba sebelum memilih **Daftar usaha**.

![Beranda dengan masa uji coba 14 hari dan tautan pendaftaran](screenshots/beranda.png)

## Kasir desktop

Menu dan pesanan tampil berdampingan. Dua Americano, satu Croissant, dan satu Donat Stroberi berjumlah Rp58.000. Kasir dapat menyesuaikan jumlah, mencatat permintaan, dan memilih jenis pesanan.

![Kasir desktop dengan empat barang senilai Rp58.000](../public/previews/pos.webp)

## Pesanan di ponsel

| Pilih produk | Tambah ukuran dan topping |
| :---: | :---: |
| ![Daftar produk dan stok di ponsel](screenshots/kasir-ponsel.png) | ![Es Kopi Susu ukuran besar dengan boba dan catatan gelas kertas](screenshots/pilihan.png) |

[Panduan contoh pesanan](PANDUAN-PENGGUNA.md#contoh-pesanan) menjelaskan cara memperoleh subtotal Rp26.000 dan menerapkan diskon Rp1.000 sebelum menekan **Bayar**.

| Tunai | QRIS manual |
| :---: | :---: |
| ![Bayar Rp50.000 dan kembali Rp25.000](screenshots/tunai.png) | ![Konfirmasi QRIS belum dicentang sehingga tombol pembayaran belum aktif](screenshots/qris.png) |

Dua layar pembayaran memperlihatkan pilihan metode untuk pesanan yang sama. Contoh ini diselesaikan satu kali secara tunai. Kasir hanya boleh mencentang konfirmasi QRIS setelah memeriksa penerimaan dana di aplikasi pembayaran usaha.

## Struk dan saldo sif

**Detail transaksi** menampilkan kembalian serta pratinjau struk. Pilih lebar kertas 58 atau 80 mm, lalu cetak atau bagikan struk.

![Struk penjualan Es Kopi Susu dengan rincian harga dan kembalian](screenshots/struk.png)

Di **Detail sif**, kasir mencocokkan uang di laci dengan saldo yang dihitung aplikasi. Saldo awal Rp100.000 ditambah penjualan tunai bersih Rp25.000 menghasilkan Rp125.000. Kasir belum menutup sif pada gambar ini.

![Pemeriksaan uang tunai Rp125.000 dengan status saldo sesuai](screenshots/sif.png)

## Produk dan persediaan

**Produk** memuat harga jual, stok, dan status menu. Gunakan **Ubah** untuk memperbarui data produk atau mengarsipkannya.

![Katalog produk Kedai Sore beserta filter dan tombol ubah](screenshots/produk.png)

**Stok** mengurutkan produk dari persediaan terendah. Pilih **Kelola stok** untuk menambah persediaan atau mencatat hasil penghitungan fisik.

![Daftar persediaan dengan tiga produk pada atau di bawah ambang stok](screenshots/stok.png)

## Ringkasan dan laporan

Pemilik dapat memeriksa tren omzet dan produk terlaris di **Ringkasan**. Angka pada kedua gambar di bawah memakai periode berbeda dan diambil sebelum penjualan contoh di ponsel.

![Ringkasan penjualan harian, tren omzet dan menu terlaris](../public/previews/dashboard.webp)

**Laporan** merinci penjualan sebelum diskon, harga pokok penjualan, laba kotor dan metode pembayaran. Pilih periode lalu **Unduh CSV** untuk membuka rincian di aplikasi lembar kerja.

![Perhitungan laba kotor dan metode pembayaran bulan berjalan](screenshots/laporan.png)

## Administrasi platform

Superadmin membuka **Kelola usaha** untuk meninjau status usaha dan masa aktif. Pengaturan tarif dan uji coba berada di bagian **Paket langganan**.

![Halaman superadmin yang menampilkan satu usaha demo aktif dan pengaturan paket](screenshots/superadmin.png)

## Servis elektronik

![Ringkasan servis di Jaya Elektronik](screenshots/servis-ringkasan.png)

![Penerimaan barang dan penugasan teknisi](screenshots/servis-penerimaan.png)

| Persetujuan pelanggan | Pelacakan setelah persetujuan |
| --- | --- |
| ![Estimasi biaya yang dapat disetujui atau ditolak](screenshots/servis-penawaran.png) | ![TV sedang diperbaiki dengan sisa tagihan Rp250.000](screenshots/servis-pelacakan.png) |

[Pelajari alur tiket servis dan pembayaran](SERVIS.md)

---

Saat memperbarui galeri, gunakan hanya data demo pada instalasi lokal terpisah. Periksa gambar untuk memastikan tidak ada kata sandi, token, alamat pelanggan, atau informasi usaha nyata. Simpan tangkapan layar dokumentasi di `docs/screenshots/`. Dua pratinjau di `public/previews/` juga digunakan oleh halaman publik.
