# Sistem desain DIKABARI POS

[Beranda proyek](../README.md) · [Tampilan aktual dan alur fitur](FEATURES.md) · [Pengujian](TESTING.md)

Pilih **Ikuti sistem**, **Terang** atau **Gelap** di header. Pilihan awal mengikuti perangkat. Peramban menyimpan pilihan pada origin saat ini dan menyelaraskannya antartab. Jika penyimpanan diblokir, pilihan berlaku selama halaman tetap terbuka. Pengguna perangkat bersama mewarisi pilihan terakhir di perangkat itu.

[Inisialisasi tema](../resources/views/components/theme-init.blade.php) menerapkan palet sebelum tampilan pertama. [Kontrol tema](../resources/views/components/theme.blade.php) menggunakan pilihan native, dan [skrip tema](../resources/js/theme.js) merespons perubahan perangkat dan pilihan pengguna. [Palet gelap](../resources/css/theme.css) memakai latar slate gelap, kartu slate dan warna mint untuk tombol utama. Aturan gelap hanya berlaku di layar. Struk dan nota selalu dicetak dengan latar putih.

## Sumber antarmuka

| Bagian | Implementasi dan pola penggunaan |
| --- | --- |
| Fondasi | [CSS utama](../resources/css/app.css) memuat Tailwind CSS 4 dan Plus Jakarta Sans Variable dari paket lokal. Gunakan kelas komponen yang sudah ada sebelum menambah aturan global. |
| Kerangka aplikasi | [Komponen layout](../resources/views/components/layout.blade.php) menyusun navigasi sesuai peran, status usaha dan modul. Gunakan `<x-layout title="…">` untuk halaman internal. Pemeriksaan izin tetap di server. |
| Identitas | [Merek](../resources/views/components/brand.blade.php) memakai [favicon](../public/favicon.svg). [Ikon](../resources/views/components/icon.blade.php) memanggil Lucide melalui `<x-icon name="…"/>`. Ikon disembunyikan dari pembaca layar. Beri tombol berikon teks atau `aria-label` yang menjelaskan tindakan. |
| Halaman publik | [Beranda](../resources/views/home.blade.php) punya navigasi dan pratinjau sendiri. Halaman [akun](../resources/views/auth) dan [legal](../resources/views/legal.blade.php) memakai jalur publik pada layout. [Portal servis](../resources/views/tracking/layout.blade.php) memuat CSS dan skrip tema, kartu satu kolom, identitas toko dan kontak sesuai pengaturan. |
| Pengecualian | [Halaman galat](../resources/views/errors/minimal.blade.php) memiliki gaya mandiri agar tetap terbaca saat aset, sesi atau database bermasalah. [Email pemulihan](../resources/views/auth/reset-email.blade.php) memiliki templat tersendiri. |

## Warna, teks dan komponen

Pada tema terang, teks utama memakai `slate-900` di atas latar `slate-50`. Kartu dan kolom isian berwarna putih. Empat nilai emerald berikut didefinisikan ulang dalam `@theme` di CSS utama.

| Kelas warna | Nilai | Pemakaian |
| --- | --- | --- |
| `emerald-600` | `#058461` | Garis fokus, penanda pilihan |
| `emerald-700` | `#006f52` | Tombol utama, teks dan ikon aktif |
| `emerald-800` | `#07583f` | Tombol utama saat kursor di atasnya, teks sukses |
| `emerald-950` | `#06362e` | Merek, kepala portal servis, panel pendapatan |

- **Struktur.** Gunakan `.card` untuk kelompok isi, `.label` dan `.input` untuk isian. Teks dasar `text-sm`. Kolom isian memakai `text-base` pada layar kecil, lalu `sm:text-sm`. Hubungkan label ke kolom, tampilkan satuan dan jelaskan batas berkas atau nominal.
- **Tindakan.** Gunakan `.btn` untuk tindakan utama, `.btn-secondary` untuk tindakan pendamping dan `.btn-danger` untuk tindakan berisiko seperti pengembalian dana. Tombol ini dan `.input` memiliki tinggi minimum `min-h-11` (44 piksel pada ukuran dasar 16 piksel). Pertahankan fokus keyboard yang terlihat dan bedakan kontrol nonaktif.
- **Status.** Gunakan `.badge` dengan teks. [Label tiket internal](../resources/views/repairs/badge.blade.php) memakai amber untuk menunggu, rose untuk penolakan atau penutupan tanpa perbaikan, emerald untuk siap atau selesai dan sky untuk status lainnya. [Tahap pelanggan](../resources/views/tracking/show.blade.php) memakai urutan bernomor dan `aria-current="step"` saat ada tahap aktif. Tulis status yang bermakna meskipun warna tidak terlihat.
- **Umpan balik.** [Pesan bersama](../resources/views/components/messages.blade.php) memakai `role="status"` untuk keberhasilan dan `role="alert"` untuk galat. Sertakan tindakan pemulihan yang aman. Jika hasil pembayaran belum diketahui, arahkan pengguna untuk memeriksa riwayat sebelum menerima pembayaran lagi.
- **Lokal.** Gunakan bahasa Indonesia, rupiah utuh seperti Rp25.000, tanggal DD/MM/YYYY dan waktu 24 jam WIB. Lihat [fungsi `rp()`](../app/helpers.php) dan [format kasir](../resources/js/pos.js). Untuk deret angka, gunakan `tabular-nums` dan sejajarkan nilai agar mudah dibandingkan.

## Tata letak dan interaksi

1. **Navigasi.** Mulai dari ponsel. Di bawah `lg` (64 rem), menu samping dibuka dengan tombol dan ditutup melalui tombol tutup, latar atau Escape. Di luar kasir pada `lg` ke atas, panel `w-60` tetap terlihat. Area isi dibatasi 1.440 piksel. Pertahankan `aria-current="page"` dan `aria-expanded` sesuai keadaan.
2. **Kasir.** Menu samping dibuka sesuai kebutuhan di semua ukuran. [Katalog](../resources/views/sales/pos.blade.php) dalam [tata letak terminal](../resources/css/terminal.css) menampilkan 2–6 kolom atau satu kolom pada mode Daftar. Di bawah `lg`, Pesanan dan Bayar tetap terjangkau di bawah. Di layar lebar [keranjang](../resources/views/sales/cart.blade.php) menetap di kanan. Kontrol jumlah berukuran 48 piksel. Gunakan dialog bawaan peramban untuk pilihan dan pembayaran.
3. **Tabel dan formulir.** Kelas `.table` menjaga teks satu baris. Tempatkan tabel lebar di wadah dengan gulir horizontal, seperti [riwayat transaksi](../resources/views/sales/table.blade.php). Untuk kartu sempit, uji nama panjang dan gunakan `min-w-0`, `wrap-anywhere` atau pemenggalan sesuai konteks. Tampilkan petunjuk saat data kosong dan cara mengatur ulang filter.
4. **Perilaku.** [Entrypoint JavaScript](../resources/js/app.js) menjalankan Livewire dengan Alpine, memuat logika kasir dan [penawaran servis](../resources/js/repair-quote.js). Gunakan `x-cloak` pada bagian dinamis yang semestinya tersembunyi sebelum inisialisasi. Indikator koneksi memakai status peramban dan pemeriksaan server. Pembayaran tetap memerlukan konfirmasi server.

## Cetak dan pemeriksaan visual

- Untuk [struk penjualan](../resources/views/sales/show.blade.php), periksa pilihan 58 dan 80 mm. Untuk [nota servis](../resources/views/repairs/receipt.blade.php), lebar isi saat cetak mengikuti pengaturan toko (55 atau 76 mm) dengan QR selebar 34 mm. Pakai `.no-print` untuk menyembunyikan kontrol. Uji keterbacaan di kertas fisik sebelum penggunaan toko.
- Periksa tampilan di 390 × 844, 768 × 1.024 dan 1.366 × 900 untuk alur kasir. [Tes kasir](../tests/browser.mjs) dan [tes servis](../tests/repair-browser.mjs) memeriksa lebar halaman serta emulasi cetak. Uji manual navigasi keyboard, pembaca layar, kontras, perangkat sentuh dan printer sesuai kebutuhan. Kepatuhan aksesibilitas menyeluruh dan hasil cetak fisik belum terverifikasi dalam audit dokumentasi.
- Saat tampilan berubah, jalankan aplikasi lokal dengan data sintetis dan perbarui gambar terkait dalam [katalog fitur](FEATURES.md). Hindari data pribadi, tautan rahasia dan QR yang masih bisa mengakses tiket nyata.
