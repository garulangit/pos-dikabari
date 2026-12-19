<x-layout title="Kasir simpel. Bisnis terkendali." public>
<div class="bg-white overflow-clip">
    <header class="relative z-10 border-b border-emerald-950/5 bg-white">
        <nav aria-label="Navigasi utama" class="mx-auto flex max-w-6xl items-center justify-between px-2 py-4 sm:px-8">
            <a href="#utama" class="flex max-[410px]:[&>span]:text-sm max-[410px]:[&_img]:size-6"><x-brand /></a>
            <div class="hidden items-center gap-9 text-sm font-semibold text-slate-600 md:flex">
                <a class="hover:text-emerald-700" href="#fitur">Fitur</a>
                <a class="hover:text-emerald-700" href="#harga">Harga</a>
                <a class="hover:text-emerald-700" href="#pertanyaan">Tanya jawab</a>
            </div>
            <div class="flex items-center gap-1 sm:gap-4">
                @auth
                    <a class="btn max-[420px]:!px-2 max-[420px]:!text-xs" href="{{ route(match(auth()->user()->role){'superadmin'=>'admin.index','owner'=>'dashboard',default=>'pos'}) }}">Buka aplikasi</a>
                @else
                    <a class="py-2 font-bold text-emerald-950 hover:text-emerald-700" href="{{ route('login') }}">Masuk</a>
                    <a class="btn hidden sm:inline-flex" href="{{ route('register') }}">Daftar usaha <x-icon name="arrow-up-right" class="size-4"/></a>
                @endauth
                <x-theme />
                <button aria-label="Menu" :aria-expanded="menu" @click="menu=!menu" class="p-1 md:hidden"><x-icon name="menu" class="size-6"/></button>
            </div>
        </nav>
        <nav x-show="menu" x-cloak @click="menu=false" class="absolute inset-x-0 top-full grid divide-y border-y bg-white px-6 font-semibold shadow-sm md:hidden">
            <a class="py-4" href="#fitur">Fitur</a><a class="py-4" href="#harga">Harga</a><a class="py-4" href="#pertanyaan">Tanya jawab</a>
        </nav>
    </header>
    <main id="utama">
        <section class="relative px-4 pt-12 text-center sm:pt-16">
            <div class="home-glow pointer-events-none absolute inset-0 bg-linear-to-b from-[#f9fffa] via-[#e9faf0] to-white"></div>
            <div class="relative mx-auto max-w-6xl">
                @include('doodles')
                <div class="mx-auto inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-white px-4 py-2 text-xs font-bold text-emerald-800">
                    <x-icon name="store" class="size-4"/> Aplikasi kasir untuk UMKM kuliner
                </div>
                <h1 class="mt-5 text-[clamp(2.3rem,7.7vw,5rem)] leading-[1.08] tracking-[-.036em] [word-spacing:.045em] font-[800] text-emerald-950">Kasir simpel.<br><span class="relative text-emerald-700">Bisnis terkendali.<svg aria-hidden="true" class="absolute -bottom-4 right-2 w-[57%]" viewBox="0 0 380 20" fill="#ffbd43"><path d="M3 14C85 -1 277 -6 373 12L376 16C265 7 99 9 4 20Q-1 19 3 14Z"/></svg></span></h1>
                <p class="mx-auto mt-8 max-w-xl text-base font-medium leading-relaxed text-slate-600 sm:text-lg">Catat pesanan, pantau stok, dan lihat laba kotor dari satu aplikasi. Cocok untuk gerai minuman, kedai kopi, dan kafe kecil.</p>
                <div class="mt-7 flex flex-wrap justify-center gap-3">
                    <a class="btn min-h-13 px-5 sm:px-7 sm:text-base" href="{{ route('register') }}">{{ $platform->trial_days ? 'Coba gratis '.$platform->trial_days.' hari' : 'Daftar usaha' }}<x-icon name="arrow-right" class="size-5"/></a>
                    <a href="#harga" class="btn-secondary min-h-13 px-5 sm:px-7 sm:text-base">Lihat harga</a>
                </div>
                <div class="mx-auto mt-11 max-w-5xl sm:mt-14" x-data="{view:'pos'}">
                    <div class="rounded-2xl border border-emerald-900/10 bg-white/70 p-1.5 shadow-[0_25px_80px_-28px_#0c68493b] md:rounded-[2rem] md:p-3">
                        <img width="1932" height="1210" x-show="view==='pos'" src="/previews/pos.webp" fetchpriority="high" alt="Kasir Kedai Sore dengan daftar produk, pesanan, dan total belanja" class="w-full rounded-xl border border-slate-200 md:rounded-[1.3rem]">
                        <img width="1932" height="1210" x-cloak x-show="view==='dashboard'" loading="lazy" src="/previews/dashboard.webp" alt="Dasbor penjualan Kedai Sore dengan omzet, produk terlaris, dan stok menipis" class="w-full rounded-xl border border-slate-200 md:rounded-[1.3rem]">
                    </div>
                    <div class="mt-6 flex justify-center gap-1.5">
                        @foreach(['pos'=>['Kasir','shopping-bag'],'dashboard'=>['Dasbor','chart-column']] as $tab=>[$name,$icon])
                            <button @click="view='{{ $tab }}'" :aria-pressed="view==='{{ $tab }}'" class="flex items-center gap-2 rounded-full px-5 py-3 font-semibold" :class="view==='{{ $tab }}'?'bg-emerald-50 text-emerald-700':'text-slate-500 hover:bg-slate-100'"><x-icon :name="$icon" class="size-4"/>{{ $name }}</button>
                        @endforeach
                    </div>
                    <p class="mt-2 text-xs text-slate-500">Tampilan aplikasi dengan data contoh.</p>
                </div>
            </div>
        </section>
        <section id="fitur" class="mx-auto max-w-6xl px-6 py-20 md:px-10 md:py-28">
            <h2 class="max-w-xl text-3xl leading-tight font-extrabold tracking-tight text-emerald-950 sm:text-4xl">Dari pesanan pertama sampai tutup kasir.</h2>
            <div class="mt-10 grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                @foreach([
                    ['coffee','Sesuai selera pelanggan','Atur ukuran, tingkat gula, es, dan topping beserta tambahan harganya.'],
                    ['qr-code','Tunai atau QRIS','Hitung kembalian otomatis. Untuk QRIS, kasir memeriksa pembayaran di aplikasi penyedia sebelum mencatatnya.'],
                    ['receipt-text','Struk cetak dan digital','Cetak struk 58 atau 80 mm, atau bagikan rincian pesanan melalui WhatsApp.'],
                    ['boxes','Stok per produk','Stok berkurang saat penjualan selesai. Lihat produk yang hampir habis dan telusuri perubahannya.'],
                    ['users','Sif dan akses kasir','Beri setiap kasir akun sendiri. Saat tutup sif, cocokkan uang laci dengan catatan penjualan.'],
                    ['chart-no-axes-combined','Laporan untuk pemilik','Lihat menu terlaris, omzet, dan laba kotor per periode. Unduh data dalam format CSV.']
                ] as [$icon,$name,$text])
                    <div><div class="mb-4 grid size-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-700"><x-icon :name="$icon" class="size-6"/></div><h3 class="text-lg font-bold">{{ $name }}</h3><p class="mt-2 max-w-sm text-[15px] leading-7 text-slate-600">{{ $text }}</p></div>
                @endforeach
            </div>
        </section>
        <section id="harga" class="mx-auto max-w-6xl px-4 sm:px-8">
            <div class="flex flex-col justify-between gap-8 rounded-3xl bg-emerald-950 px-6 py-10 text-white sm:p-14 md:flex-row md:items-center">
                <div class="max-w-md"><h2 class="text-3xl font-extrabold sm:text-4xl">Satu paket untuk usaha Anda.</h2>
                    <p class="mt-4 text-base leading-relaxed text-emerald-50">Semua fitur untuk satu gerai. @if($platform->trial_days)Coba gratis {{ $platform->trial_days }} hari. @endif Aktivasi dan perpanjangan dilakukan lewat pengelola DIKABARI.</p>
                </div>
                <div><p><b class="text-4xl font-extrabold tracking-tight">{{ rp($platform->monthly_price) }}</b> / bulan</p>
                    <a href="{{ route('register') }}" class="btn mt-5 w-full bg-lime-200 text-emerald-950 hover:bg-lime-100">Daftar usaha <x-icon name="arrow-right" class="size-4"/></a></div>
            </div>
        </section>
        <section id="pertanyaan" class="mx-auto max-w-3xl px-5 py-20 md:py-28">
            <h2 class="mb-7 text-3xl font-extrabold text-emerald-950">Pertanyaan umum</h2>
            @foreach([
                'Apakah perlu membeli perangkat kasir?' => 'Buka aplikasi di peramban ponsel, tablet, atau komputer. Jika peramban mendukungnya, pilih Tambahkan ke layar utama untuk memasang aplikasi. Printer hanya diperlukan jika Anda ingin mencetak struk.',
                'Bisakah kasir bekerja tanpa internet?' => 'Koneksi internet aktif diperlukan untuk menyimpan transaksi. Jika koneksi terputus saat membayar, periksa riwayat transaksi sebelum mencoba lagi.',
                'Apakah pembayaran QRIS terdeteksi otomatis?' => 'Kasir perlu memastikan pembayaran masuk di aplikasi penyedia QRIS lalu mengonfirmasinya di DIKABARI POS.',
                'Apa yang terjadi saat masa aktif berakhir?' => 'Penjualan dan laporan akan terkunci. Pemilik dapat masuk ke Pengaturan untuk melihat ID usaha dan menghubungi pengelola untuk perpanjangan.',
                'Siapa yang bisa melihat harga modal?' => 'Hanya pemilik usaha yang dapat melihat harga modal dan laporan laba kotor. Kasir memiliki akses ke penjualan, struk, serta sifnya sendiri.',
            ] as $q=>$a)
                <details class="group border-b"><summary class="flex list-none items-center justify-between gap-4 py-5 font-bold sm:text-base">{{ $q }}<x-icon name="plus" class="size-5 text-emerald-700 group-open:rotate-45"/></summary><p class="pb-6 pr-6 text-[15px] leading-relaxed text-slate-600">{{ $a }}</p></details>
            @endforeach
        </section>
    </main>
    <footer class="border-t"><div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-5 px-6 py-8"><x-brand /><div class="flex gap-5 text-sm text-slate-600"><a href="{{ route('privacy') }}">Kebijakan privasi</a><a href="{{ route('terms') }}">Ketentuan layanan</a></div></div></footer>
</div>
</x-layout>
