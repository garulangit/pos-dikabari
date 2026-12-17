# Pengujian DIKABARI POS

## Menjalankan dari checkout bersih

Ikuti petunjuk lokal di README sampai build aset. Pengujian tidak memerlukan data demo di database kerja. Gunakan konfigurasi lokal dan jangan memakai konfigurasi produksi yang tersimpan di cache.

```sh
composer validate --strict
php artisan config:clear
php artisan test
vendor/bin/pint --test
npm run build
npx playwright install --with-deps chromium
npm run test:browser
npm run test:repairs
composer audit --locked
npm audit --audit-level=high
```

Jika tersedia Chromium sistem, jalankan `export CHROMIUM_PATH=/usr/bin/chromium` sebelum kedua uji peramban dan lewati pemasangan Chromium. GitHub Actions memakai Chrome atau Chromium yang sudah terpasang di mesin pengujian dan mencatat versinya. Jika keduanya tidak tersedia, Playwright memasang Chromium Headless Shell.

Pengujian browser membuat penyimpanan sementara, membuka port loopback yang kosong, lalu menghentikan server. Pengujian paralel memerlukan PHP CLI yang dapat menjalankan dua proses anak.

Untuk setiap ukuran layar, kasir mencatat penjualan dan pemilik membuka kembali struk yang sama dalam sesi peramban terpisah. Skrip memeriksa cache PWA di akhir setiap sesi. Pemisahan ini mencegah respons gambar yang terlambat mengirim kuki sesi sebelumnya saat tes berikutnya sudah dimulai.

Jika tes gagal dengan HTTP 404 saat memuat foto, periksa apakah proses Artisan dan server PHP memakai `LARAVEL_STORAGE_PATH` yang sama. Skrip tes mengatur `variables_order=EGPCS` khusus untuk kedua proses agar Laravel menemukan direktori sementara lewat `$_ENV`. Pengaturan ini tidak mengubah `php.ini` sistem. Foto demo tetap privat dan tidak memerlukan `storage:link`.

| Pengujian | Hal yang dibuktikan |
| --- | --- |
| ServiceCatalogTest dan RepairSettingsTest | Jenis item, perubahan harga jasa dan penyesuaian modul per toko. |
| RepairIntakeTest dan TrackingTest | Penerimaan berulang, foto privat, batas akses, pelacakan, keputusan dan kedaluwarsa tautan. |
| RepairWorkflowTest dan RepairPaymentsTest | Revisi, transisi, garansi, uang muka lintas sif, metode pembayaran gabungan, stok dan koreksi. |
| tests/repair-browser.mjs | Pendaftaran toko, persiapan katalog, tiket dengan foto, nota QR, cek status lewat ponsel, persetujuan biaya, pelunasan dan serah terima dalam dua sesi Chromium. |
| AccountTest | Pendaftaran, pembatasan login, pemisahan host, sesi, pemulihan, pengaturan, logo privat, akun kasir, penangguhan dan langganan. |
| CatalogTest | Produk, validasi opsi, keunikan per usaha, arsip, pemeriksaan gambar, stok dan konflik perubahan. |
| SalesTest | Nilai penjualan, diskon, kembalian, QRIS manual, harga historis, pengulangan, pembatalan, dana kembali, pergerakan stok, sif, struk dan batas peran. |
| ConcurrencyTest | Dua proses PHP dengan dua koneksi yang menunggu kunci penulisan di database WAL yang sama. Uji permintaan identik dan perebutan satu stok terakhir. |
| ReportTest | Omzet, laba kotor, pembulatan, rentang hari, pengembalian lintas periode, isolasi CSV dan pencegahan formula. |
| IntegrityTest dan PublicTest | Kunci asing lintas usaha, pembatasan seeder, header privasi, harga publik, domain dan pemeriksaan kesehatan database. |
| tests/browser.mjs | Chromium pada lebar 390, 768 dan 1.366 piksel. Pemuatan foto produk privat, penjualan dengan varian, topping, catatan dan diskon, konfirmasi pembayaran, simulasi kehilangan koneksi, tampilan cetak, koreksi, pembuatan produk, Livewire dan batas cache PWA. |

## Kontainer

```sh
docker build -t dikabari:uji .
scripts/verify-image.sh dikabari:uji
```

Skrip menjalankan kontainer sementara tanpa menerbitkan port, memeriksa hak akses, migrasi, WAL, respons aplikasi, penolakan cadangan ketika aktif, dan pemulihan ke kontainer kosong. Pesan penolakan saat aplikasi aktif dan saat volume sudah terisi diharapkan. Periksa kode keluar skrip.

## Verifikasi modul servis

Pada branch ini, 71 tes PHP lulus dengan 1.227 asersi. Uji Chromium membaca kembali QR dari piksel nota dan membandingkan hasilnya dengan URL pelacakan. Pada skenario TV, uang muka Rp100.000 dan pelunasan Rp250.000 menghasilkan satu transaksi Rp350.000. Uji penyerahan memeriksa akhir garansi, stok suku cadang dan saldo sif.

Pengujian migrasi memakai salinan database lokal yang berisi 180 penjualan. Setelah migrasi, rollback dan migrasi ulang, jumlah penjualan dan total Rp4.032.000 tetap sama. Pemeriksaan integritas dan kunci asing SQLite lulus. Sebelum memakai data nyata, uji cetak dan pemindaian pada perangkat fisik. Uji tautan HTTPS dengan data fiktif di staging, termasuk penggantian penawaran saat tautan lama masih terbuka.

## Bukti pengembangan 1.0.0

- PHP 8.4.27 dan Laravel 13.47.0. Sebanyak 38 tes otomatis lulus dengan 614 asersi. Tidak ada tes gagal atau dilewati. Build Vite dan Pint lulus.
- Uji Chromium lulus pada tiga lebar di atas. Pemeriksaan tambahan mencakup pendaftaran usaha, pengelolaan kasir, perubahan langganan, pengaturan superadmin serta penutupan sif. Uji cetak memakai emulasi CSS.
- Build Docker memakai sertifikat CA cloud melalui secret BuildKit sementara untuk mengakses registri. Verifikasi TLS tetap aktif. Skrip pengujian image, validasi Caddy dan Compose, proksi lokal, cadangan dan pemulihan lulus.
- Audit npm tidak menemukan kerentanan yang dilaporkan. API `composer audit --locked` mengembalikan HTTP 403 di lingkungan cloud. Setelah pembaruan enam komponen Symfony ke 8.2.2, pemeriksaan tambahan atas metadata P2 Packagist mencocokkan 108 paket terkunci terhadap 213 rentang advisori tanpa kecocokan. GitHub Actions menjalankan audit Composer penuh pada setiap push dan pull request.
- Periksa hasil tiap revisi di [GitHub Actions](https://github.com/garulangit/pos-dikabari/actions). Pengiriman SMTP, pengiriman WhatsApp, printer fisik, instalasi PWA pada perangkat nyata, ACME publik, pemulihan dari penyimpanan eksternal, dan beban VPS belum diverifikasi. Ikuti [daftar uji Muse](STAGING-HANDOFF.md).
