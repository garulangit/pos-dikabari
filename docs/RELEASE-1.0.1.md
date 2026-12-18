# DIKABARI POS 1.0.1

Rilis ini sudah digabungkan ke `main` melalui PR #1 pada 18 Desember 2026 dan terpasang di staging; produksi belum dirilis. Gunakan PHP 8.6.1, Node 24 dan lockfile dari `main`. Jangan gunakan runtime PHP 8.4 atau aset dari rilis sebelumnya.

## Perubahan operasional

- Pendaftaran pemilik memakai username 4–40 karakter (huruf Latin, angka, garis bawah), WhatsApp 9–15 digit, nama, usaha dan sandi. Username disimpan dalam huruf kecil. WhatsApp belum diverifikasi otomatis. Akun lama dan superadmin tetap masuk dengan email.
- Superadmin membuka **Kelola usaha → Menunggu**, lalu memilih trial sesuai durasi platform, langganan 1–12 bulan setelah menerima pembayaran, atau penolakan. Trial nol menonaktifkan opsi trial. Masa aktif pendaftaran baru dimulai ketika disetujui. Nominal kosong menggunakan tarif saat diproses dikali jumlah bulan. Periksa nominal dan durasi sebelum menyimpan. Username yang ditolak tetap terdaftar.
- Pemilik menambahkan kasir dengan username dan konfirmasi sandi pemilik. Batas diskon awal kasir 10% juga berlaku untuk toko lama. Periksa kembali di Pengaturan usaha. Kasir tidak boleh menurunkan harga jasa fleksibel di bawah harga katalog. Pemilik dapat melihat aktivitas usaha.
- Pemilik tanpa email yang kehilangan sandi harus menjalani verifikasi identitas secara terpisah. Administrator server kemudian menjalankan `php artisan owner:reset USERNAME` di terminal interaktif. Hindari menyampaikan sandi di tiket atau log. Pemilik mengganti sandi setelah masuk. Reset mencabut sesi lama. Kasir meminta reset kepada pemilik.
- F2 memfokuskan pencarian. Keranjang disimpan dalam tab per akun, usaha, versi sesi dan sif. Saat pembayaran belum pasti, gunakan **Cek status pembayaran** dahulu. Bila perlu kirim ulang pesanan yang sama tanpa menerima uang lagi. Jangan beralih perangkat atau membuka transaksi pengganti sebelum rekonsiliasi. QRIS tetap manual dan kasir wajib memeriksa mutasi penyedia.
- Konfirmasi hitungan saat menutup sif. Laporan membedakan arus pembayaran dari omzet berdasarkan tanggal transaksi. Jumlah transaksi per metode dapat tumpang tindih bila uang muka dan pelunasan berbeda metode.
- Persetujuan penawaran mengikat item katalog dan mencadangkan stok hingga revisi, pembatalan atau pelunasan. Tinjau penawaran lama yang sudah disetujui sebelum migrasi bila stok kurang. Sesi staf toko yang sama ditolak saat memutuskan penawaran. Siapa pun yang memegang tautan di sesi anonim masih dapat memutuskan. Perlakukan tautan sebagai rahasia dan konfirmasi identitas pelanggan secara mandiri.

## Urutan staging

1. Ikuti [prosedur deployment](DEPLOYMENT.md) untuk membangun image dari `main`, dengan konfigurasi dan volume staging terpisah. Jalankan `scripts/verify-image.sh` terhadap image aktual. Tinjau `APP_URL`, `ADMIN_URL`, HTTPS, cookie serta `TRUSTED_PROXIES`. Batasi CIDR ke reverse proxy yang digunakan.
2. Hentikan penulisan dan verifikasi cadangan database serta unggahan. Simpan APP_KEY dan image sebelumnya. Migrasi `2026_12_18_000001_registration` membangun ulang tabel pengguna SQLite untuk mengizinkan email kosong, mempertahankan role dan indeks, serta menambahkan username, persetujuan dan batas diskon. Jalankan `php artisan migrate --force` dengan konfigurasi target sebelum membuka trafik. Jangan jalankan seeder atau migrate:fresh di staging.
3. Periksa status migrasi, `PRAGMA foreign_key_check` (nol baris), jumlah akun, stok, omzet dan riwayat, lalu cek respons /up melalui origin dan domain. Bila gagal, hentikan penulisan. Pulihkan cadangan ke volume baru dan gunakan image lama dengan APP_KEY yang sama. Tidak ada rollback otomatis yang dapat membuat email untuk akun baru.
4. Ulangi [serah terima staging](STAGING-HANDOFF.md) dengan akun uji terpisah. Rekam waktu, versi, status HTTP dan hasil aktual. Jangan mencatat sandi, token atau URL privat. Bandingkan upstream dan tunnel saat terjadi 502/1033.

## Pemetaan verifikasi audit 18 Desember

| Laporan | Cakupan kode dan uji ulang |
|---|---|
| K-01, T-05 | Tunai pas dan kembali, QRIS manual, pemulihan respons hilang, satu struk dan satu pengurangan stok. Ulangi pula dengan sesi habis, perubahan katalog dan dua tab. |
| T-01, T-02, T-09 | Redirect per peran, perlindungan klik berulang, pesan simpan dan konfirmasi sif. Cek domain publik, admin dan aplikasi melalui proxy. |
| T-04, T-07 | Pending tidak dapat masuk, trial nol, aktivasi berbayar, penolakan, persetujuan berulang, pemulihan akun. |
| T-06, T-08 | Stok servis, batas harga dan diskon kasir, isolasi usaha, pembatasan permintaan dan log. Perlu verifikasi identitas pelanggan independen, batas penyimpanan serta pengujian proxy aktual. |
| T-03 | Stabilitas tunnel dan origin memerlukan log dan pengamatan di infrastruktur staging. |
| U-01 sampai U-03 laporan browser | Mode kasir ringkas, tampilan seluler, konfirmasi QRIS manual, keranjang setelah refresh. Tes fisik printer, pemasangan PWA dan WhatsApp tetap diperlukan. |

## Batas rilis

Hasil lokal tidak menutup 74 kasus staging. Jalankan ulang termasuk 4 gagal, 20 parsial dan 16 terhalang. Penyebab historis pembayaran dan redirect belum dipastikan dari log origin. Pastikan audit Composer berhasil di CI. Periksa juga kebijakan privasi, ketentuan, retensi data servis, pengamanan terminal bersama, performa katalog besar, kuota unggahan, PIN, hitung kas tanpa melihat saldo, dan kebutuhan durasi langganan khusus sebelum rilis publik. Integrasi gateway QRIS serta fitur F-01 sampai F-05 belum termasuk.
