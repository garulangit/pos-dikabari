<x-layout :title="$privacy?'Kebijakan privasi':'Ketentuan layanan'" public>
<main class="mx-auto max-w-3xl p-5 sm:p-10">
    <h1 class="mb-5 text-3xl font-extrabold">{{ $privacy?'Kebijakan privasi':'Ketentuan layanan' }}</h1>
    <p class="rounded-xl bg-amber-50 p-4 font-medium text-amber-900">Draf untuk ditinjau pemilik layanan sebelum diterbitkan. Identitas pengelola, kontak, masa penyimpanan, dan tanggal berlaku perlu dilengkapi.</p>
    <div class="mt-7 space-y-5 text-base leading-7 text-slate-700">
        @if($privacy)
            <h2 class="font-bold">Data yang digunakan</h2>
            <p>DIKABARI POS menyimpan nama, email, kata sandi yang telah diacak dengan fungsi hash, profil usaha, gambar, produk, stok, transaksi, dan riwayat aktivitas. Data ini digunakan untuk menjalankan kasir, membuat laporan, mengelola langganan, serta menjaga keamanan akun.</p>
            <p>Cookie sesi diperlukan untuk masuk. Peramban dapat menyimpan berkas tampilan aplikasi. Pembayaran QRIS dicatat secara manual. Jangan memasukkan data kartu atau kredensial perbankan dalam catatan.</p>
            <h2 class="font-bold">Akses dan permintaan data</h2>
            <p>Pemilik mengelola akses kasir. Jika pengguna membagikan struk melalui WhatsApp, informasi struk diteruskan ke pihak ketiga tersebut. Layanan email memproses permintaan pemulihan akun.</p>
            <p>Untuk meminta salinan, koreksi, atau penghapusan data, hubungi pengelola dengan ID usaha. Pengelola perlu memeriksa identitas, memperhitungkan kewajiban penyimpanan yang berlaku, dan menjelaskan penanganan data cadangan.</p>
        @else
            <h2 class="font-bold">Penggunaan akun</h2>
            <p>Gunakan layanan untuk kegiatan usaha yang sah. Pemilik bertanggung jawab atas akses pegawai, keamanan perangkat, dan kebenaran informasi produk dan transaksi. Dilarang mengakses data usaha lain atau mengganggu layanan.</p>
            <h2 class="font-bold">Pembayaran dan langganan</h2>
            <p>Tarif dan masa uji coba ditampilkan saat pendaftaran. Aktivasi dan perpanjangan dilakukan melalui pengelola. Setelah masa aktif berakhir atau saat akses ditangguhkan, penjualan dan laporan tidak tersedia. Hubungi pengelola untuk penyelesaian atau pengaktifan kembali.</p>
            <h2 class="font-bold">Catatan transaksi</h2>
            <p>Periksa penerimaan uang dan mutasi QRIS secara langsung sebelum mengonfirmasi. Pembatalan di aplikasi hanya memperbarui catatan. Pemilik bertanggung jawab mengembalikan dana kepada pelanggan. Laporan laba kotor belum mencakup seluruh pengeluaran usaha atau pajak.</p>
        @endif
        @if(config('app.support_email'))<p>Kontak pengelola • {{ config('app.support_email') }}</p>@endif
        <a class="btn-secondary" href="{{ route('home') }}">Kembali ke beranda</a>
    </div>
</main>
</x-layout>
