{{-- Keep error pages usable when the build manifest, database, or session is unavailable. --}}
@php
    $status = $exception->getStatusCode();
    [$heading, $description] = match ($status) {
        401 => ['Silakan masuk', 'Masuk dengan akun Anda untuk membuka halaman ini.'],
        402 => ['Periksa langganan', 'Minta pemilik usaha memeriksa status langganan di menu Pengaturan.'],
        403 => ['Akses terbatas', 'Akun Anda tidak memiliki akses ke halaman ini. Hubungi pemilik usaha jika Anda memerlukan akses.'],
        404 => ['Halaman tidak ditemukan', 'Periksa kembali alamatnya atau buka halaman yang Anda cari lewat menu aplikasi.'],
        405 => ['Tautan tidak dapat dibuka', 'Buka kembali halaman yang Anda tuju lewat menu aplikasi.'],
        413 => ['Berkas terlalu besar', 'Pilih gambar berukuran maksimal 2 MB, lalu unggah kembali.'],
        419 => ['Sesi sudah berakhir', 'Masuk kembali untuk melanjutkan. Jika Anda baru saja menerima pembayaran, periksa riwayat transaksi terlebih dahulu.'],
        422 => ['Periksa kembali isian Anda', 'Pastikan semua kolom wajib sudah terisi dengan benar sebelum melanjutkan.'],
        429 => ['Terlalu banyak permintaan', 'Tunggu sebentar sebelum mencoba lagi.'],
        503 => ['Layanan belum tersedia', 'Silakan kembali beberapa saat lagi. Periksa riwayat transaksi sebelum mencatat ulang pembayaran.'],
        default => $status >= 500
            ? ['Layanan sedang bermasalah', 'Coba lagi dalam beberapa menit. Jika Anda baru saja menerima pembayaran, periksa riwayat transaksi sebelum mencatatnya lagi.']
            : ['Permintaan tidak dapat diproses', 'Periksa alamat halaman dan data yang Anda masukkan, lalu coba lagi.'],
    };
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#007855">
    <title>{{ $heading }} · DIKABARI POS</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <x-theme-init minimal />
    <style>
        * { box-sizing: border-box }
        body { display: grid; place-items: center; min-height: 100vh; min-height: 100dvh; margin: 0; padding: 1rem; color: #0f172a; background: #f8fafc; font: 1rem/1.6 system-ui, sans-serif }
        main { width: min(100%, 29rem); padding: clamp(1.25rem, 6vw, 2.5rem); background: white; border-radius: 1.25rem; border: 1px solid #e2e8f0 }
        header { display: flex; align-items: center; gap: .5rem; margin-bottom: 2.25rem; letter-spacing: -.04em; font-weight: 800; color: #06362e }
        small { color: #006f52; font-weight: 700 }
        h1 { font-size: clamp(1.45rem, 5vw, 1.9rem); line-height: 1.25; margin: .35rem 0 .65rem; letter-spacing: -.03em }
        p { color: #475569; margin: 0 0 1.5rem }
        a { display: inline-block; background: #006f52; color: white; font-size: .9rem; font-weight: 700; border-radius: .75rem; padding: .75rem 1.25rem; text-decoration: none }
        a:hover { background: #07583f }
        a:focus-visible { outline: 3px solid #058461; outline-offset: 3px }
        @media screen {
            [data-theme="dark"] body { color: #f1f5f9; background: #0f172a }
            [data-theme="dark"] main { background: #1e293b; border-color: #334155 }
            [data-theme="dark"] :is(header,small) { color: #34d399 }
            [data-theme="dark"] p { color: #cbd5e1 }
        }
    </style>
</head>
<body>
    <main>
        <header><img src="/favicon.svg" width="34" height="34" alt=""> DIKABARI POS</header>
        <small>Kode {{ $status }}</small>
        <h1>{{ $heading }}</h1>
        <p>{{ $description }}</p>
        @if(in_array($status, [401, 419], true))
            <a href="/login">Masuk kembali</a>
        @elseif($status >= 500)
            <a href="/">Kembali ke beranda</a>
        @else
            <a href="/login">Buka aplikasi</a>
        @endif
    </main>
</body>
</html>
