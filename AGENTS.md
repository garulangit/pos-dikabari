# DIKABARI POS

- Kerjakan di checkout saat ini. Setiap tugas cloud sudah terisolasi. Jangan membuat Git worktree kecuali diminta.
- Gunakan PHP 8.4, Laravel 13, SQLite WAL, Node.js 24, dan Tailwind 4. Baca README untuk langkah pemasangan.
- Tulis antarmuka dan pesan galat dalam Bahasa Indonesia. Simpan rupiah sebagai integer dan gunakan waktu Asia/Jakarta.
- Periksa peran di server. Batasi kueri, berkas, dan ekspor berdasarkan usaha dari sesi. Jangan mempercayai harga, ID usaha, atau nama berkas dari klien. Jaga konsistensi transaksi uang, sif, dan stok dalam satu transaksi database.
- Gunakan database sementara untuk pengujian. Jalankan `npm run build`, `php artisan test`, `vendor/bin/pint --test` dan `npm run test:browser` sebelum serah terima. Jangan menjalankan migrasi yang menghapus database kerja.
- Jaga rahasia, data demo, dan berkas runtime agar tidak masuk rilis. Jangan melakukan deployment atau mengubah DNS tanpa persetujuan pemilik.
