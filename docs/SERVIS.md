# Servis barang dan pelacakan pelanggan

[Beranda proyek](../README.md) · [Penggunaan kasir](PANDUAN-PENGGUNA.md) · [Keamanan](SECURITY.md)

Gunakan **Kasir** untuk menjual jasa yang langsung selesai, misalnya pemasangan pelindung layar. Gunakan **Servis** jika pelanggan menitipkan barang, perlu menyetujui biaya atau ingin memantau pekerjaan. Penjualan langsung tetap tersedia saat modul servis dimatikan.

[Contoh tampilan](#contoh-tampilan) · [Penerimaan](#terima-barang) · [Pelacakan](#cek-status-tanpa-akun) · [Penawaran](#kelola-pekerjaan-dan-biaya) · [Pembayaran](#pelunasan-dan-serah-terima)

## Siapkan toko

1. Masuk sebagai pemilik usaha aktif. Buka **Pengaturan → Servis**, centang **Aktifkan servis** dan tentukan alamat unik, misalnya `jaya-elektronik`. Pelanggan membuka `/cek/jaya-elektronik` di alamat aplikasi. **Alamat terkunci setelah tiket pertama** agar QR pada nota lama tetap berlaku.
2. Tentukan empat nama tahap, awalan tiket, ketentuan dan garansi awal dalam hari. Isi `0` untuk tanpa garansi. Nama toko tampil di halaman pelacakan. Pilih apakah logo dan nomor WhatsApp toko boleh ditampilkan.
3. Pilih contoh bidang usaha, misalnya **Elektronik**, lalu tekan **Isi contoh**. Tombol ini mengganti daftar jenis barang dan kolom tambahan di formulir pengaturan. Sesuaikan satu nama per baris, maksimal 30 jenis barang dan 10 kolom tambahan.
4. Tekan **Simpan pengaturan servis**. Tambahkan nama teknisi di bagian **Teknisi**. Teknisi aktif bisa ditugaskan ke tiket. Daftar ini hanya mencatat penugasan. Pemilik dan kasir tetap memakai akun masing-masing untuk memperbarui tiket.
5. Di **Produk & Jasa**, buat item yang akan dipakai pada penawaran. Pakai **Jasa** untuk biaya pemeriksaan atau perbaikan dan **Suku cadang** untuk komponen fisik. Aktifkan pelacakan stok komponen jika jumlahnya perlu berkurang saat pelunasan. Jasa selalu tanpa stok. Hanya jasa dengan opsi **Izinkan kasir menyesuaikan harga jasa** yang boleh diberi harga khusus.

## Terima barang

1. Pemilik atau kasir membuka **Servis → Terima servis**. Gunakan **Cari pelanggan lama** untuk pelanggan yang sudah pernah datang. Nomor WhatsApp Indonesia yang sama hanya boleh terdaftar sekali per toko. Periksa empat digit terakhir bersama pelanggan.
2. Catat jenis barang, keluhan, merek, model, nomor seri, kondisi awal dan kelengkapan. Contohnya, pelanggan menyerahkan TV dengan remote dan kabel daya. Bila perlu, lampirkan satu foto JPG, PNG, atau WebP hingga 2 MB dan 3.000 × 3.000 piksel.
3. Tentukan teknisi, prioritas, estimasi selesai dan garansi. Isi **Pesan untuk pelanggan** dengan informasi yang boleh dibagikan. Simpan rincian kerja di **Catatan internal**. Hindari mencatat PIN perangkat, kata sandi atau data pribadi yang tidak diperlukan.
4. Pilih **Simpan dan cetak nota**, lalu **Cetak nota**. Serahkan nota hanya kepada pemilik barang karena memuat identitas pelanggan, rincian barang dan QR pribadi. **Simpan tiket** membuka rincian pekerjaan. Jika pelanggan membayar uang muka, [buka sif](PANDUAN-PENGGUNA.md#buka-sif) dan catat penerimaannya di **Pembayaran** pada tiket.

## Cek status tanpa akun

| Akses pelanggan | Informasi dan tindakan |
| --- | --- |
| Halaman toko + nomor tiket + empat digit terakhir WhatsApp | Melihat jenis barang, status, tahapan dan waktu yang tersedia. |
| QR pada nota atau tautan pelacakan pribadi | Melihat juga merek, model, pesan toko, ringkasan biaya dan masa garansi bila ada. |
| Tautan persetujuan terpisah | Meninjau diagnosis dan rincian biaya, lalu menyetujui atau menolak satu penawaran. |

Bagikan alamat halaman toko secara umum. **Kirim QR dan tautan pribadi hanya kepada pelanggan yang bersangkutan.** Siapa pun yang memperoleh tautan persetujuan yang masih berlaku bisa memberi jawaban. Saat memakai WhatsApp, periksa nomor dan isi pesan sebelum menekan kirim. Aplikasi menyiapkan pesan untuk dikirim manual. Templat dapat memakai `{nama}`, `{nomor}` dan `{tautan}`. Jika ada penawaran aktif, pesan juga menyertakan tautan persetujuan.

## Kelola pekerjaan dan biaya

Pilih tiket, tentukan status, lalu tekan **Simpan progres**. Empat tahap bawaan berikut bisa diberi nama berbeda per toko. Langkah internal dan syarat pembayaran tetap sama.

| Tahap pelanggan | Tindakan petugas |
| --- | --- |
| Diterima | Periksa kecocokan barang dan nota. |
| Dalam Antrean | Tugaskan teknisi. Bila langsung diperiksa, petugas bisa melewati antrean. |
| Sedang Dikerjakan | Pilih **Sedang diperiksa**, buat penawaran, lalu tunggu keputusan. Setelah disetujui, pilih **Sedang diperbaiki** atau **Menunggu suku cadang**. Setelah perbaikan, lanjutkan ke **Pengujian** bila perlu. |
| Siap Diambil | Beri tahu pelanggan. Jika pengujian ulang diperlukan sebelum pelunasan, kembalikan ke **Sedang diperbaiki**. |

1. Pilih **Buat penawaran**, isi hasil pemeriksaan yang boleh dibaca pelanggan, lalu pilih item katalog dan jumlahnya. Tambahkan biaya pemeriksaan sebagai item jasa bila dikenakan. Gunakan item aktif dan tersedia tanpa varian atau tambahan. Gabungkan item yang sama dalam satu baris.
2. Periksa total, tekan **Kirim penawaran**, lalu bagikan tautan persetujuan. Tautan berlaku **3 hari**. Pelanggan memeriksa rincian, mencentang konfirmasi, lalu memilih **Setujui perbaikan** atau **Tolak penawaran**.
3. Muat ulang tiket untuk melihat keputusan. Persetujuan mengembalikan tiket ke **Sedang diperiksa** dan membuka langkah perbaikan. Jika pelanggan menolak, diskusikan pilihan lain atau batalkan tiket. Jika biaya berubah atau tautan kedaluwarsa, buat penawaran baru. Tautan lama langsung gugur dan pelanggan perlu menjawab ulang.
4. Periksa ketersediaan suku cadang sebelum mulai bekerja. Penawaran belum mencadangkan stok. Bila data katalog berubah dan pelunasan ditolak, periksa harga serta ketersediaan, lalu buat revisi untuk disetujui kembali jika perlu.

## Pelunasan dan serah terima

Tiket yang disetujui dan **Siap diambil** dapat dilunasi di bagian **Pembayaran** dengan sif aktif. Gunakan **Selesaikan pembayaran** pada tiket, termasuk jika uang muka sudah menutup seluruh biaya. Hindari memasukkan ulang item ke keranjang kasir. Periksa penerimaan QRIS di aplikasi penyedia sebelum mengonfirmasi setiap pembayaran.

Contoh perbaikan TV dengan satu modul daya dan satu jasa perbaikan.

| Peristiwa | Hasil |
| --- | --- |
| Uang muka tunai Rp100.000 pada sif pagi | Uang di laci bertambah Rp100.000. Omzet belum berubah. |
| Pelanggan menyetujui jasa Rp100.000 dan suku cadang Rp250.000 | Total Rp350.000. Sisa tagihan Rp250.000. |
| Pelunasan QRIS Rp250.000 pada sif sore | Omzet bertambah Rp350.000 satu kali. Stok modul yang dilacak berkurang satu. Laci sore tidak berubah. |
| Barang diserahkan | Dari struk pilih **Kembali ke tiket**. Setelah menyerahkan barang, ubah status menjadi **Selesai** agar tanggal serah terima dan akhir garansi tercatat. |

Bila komponen bermodal Rp150.000 dan modal jasa Rp0, laba kotor contoh ini Rp200.000 sebelum biaya operasional lain. Buka riwayat pelanggan untuk menemukan kembali pekerjaan sebelumnya. Pelanggan bisa memeriksa batas garansi lewat QR.

## Pantau antrean dan pendapatan

Di **Servis**, pilih kartu **Terlambat** untuk mencari pekerjaan yang melewati estimasi dan belum siap diambil. Saring menurut teknisi atau status untuk membagi pekerjaan. Untuk mencari nomor seri atau nama pelanggan di seluruh riwayat, pilih **Semua tiket**, lalu masukkan kata kunci.

Pemilik melihat pendapatan jasa dan suku cadang dari tiket yang lunas bulan ini. Uang muka aktif dan sisa tagihan yang disetujui mencakup tiket terbuka dari semua bulan. Lihat **Laporan** untuk penjualan toko secara keseluruhan, termasuk jasa yang dijual langsung tanpa tiket.

## Jika ada kendala

- **Progres berubah di perangkat lain.** Muat ulang dan periksa riwayat sebelum mengulangi tindakan. Jika koneksi putus saat membayar, periksa tiket, struk dan mutasi pembayaran terlebih dahulu.
- **Uang muka keliru atau pekerjaan batal.** Hanya satu uang muka aktif per tiket. Total penawaran tidak boleh kurang dari uang muka. Sebelum pelunasan, pemilik membuka sif, mengembalikan uang melalui metode asal, lalu mencatat alasan di **Kembalikan uang muka**. Setelah itu tiket dapat dibatalkan atau ditandai **Tidak dapat diperbaiki**.
- **Sudah ada struk.** Pemilik melakukan [koreksi penuh](PANDUAN-PENGGUNA.md#koreksi-transaksi) melalui struk. Koreksi mencakup uang muka dan pelunasan, mengembalikan stok yang dilacak, membatalkan tiket dan menghapus masa garansi. Jangan mengembalikan uang muka dua kali.
- **Pelacakan tidak tersedia.** Periksa alamat dan masa aktif toko. Setelah beberapa percobaan gagal, pencarian dapat dibatasi sementara. Coba QR asli. Menonaktifkan modul memerlukan semua tiket ditutup dan menghentikan pelacakan, termasuk untuk pelanggan yang masih ingin memeriksa garansi.

## Contoh tampilan

Data contoh berasal dari toko fiktif Jaya Elektronik. Klik gambar untuk melihat detail.

![Dasbor internal dengan antrean, penawaran dan target selesai](screenshots/servis-ringkasan.png)

![Formulir penerimaan TV](screenshots/servis-penerimaan.png)

| Tautan persetujuan biaya | Pelacakan dari QR nota |
| --- | --- |
| ![Persetujuan Rp350.000](screenshots/servis-penawaran.png) | ![Tahap pengerjaan dan sisa tagihan Rp250.000](screenshots/servis-pelacakan.png) |
