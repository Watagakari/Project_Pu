@php
    $langkah = [
        ['Masuk, lalu jelaskan kendala lewat chat', 'Asisten AI menanyakan nama aplikasi dan permasalahannya. Anda cukup menjawab, tanpa mengisi formulir.'],
        ['Periksa, lalu kirim', 'Asisten merangkum jawaban Anda menjadi laporan. Laporan baru terkirim setelah Anda menyetujuinya.'],
        ['Pantau tanggapan PIC', 'Status berubah dari Menunggu, Diproses, sampai Selesai. Semua tanggapan tersimpan di riwayat laporan.'],
    ];
    $tanya = [
        ['Siapa yang bisa melapor?', 'Siapa saja yang sudah mendaftar akun. Pendaftaran dilakukan sendiri di halaman ini.'],
        ['Apakah laporan bisa diubah?', 'Bisa sebelum dikirim. Setelah itu, sampaikan perubahan lewat laporan baru.'],
        ['Bagaimana jika laporan ditolak?', 'PIC wajib menuliskan alasannya, dan Anda dapat membacanya di detail laporan.'],
        ['Bagaimana jika lupa sandi?', 'Tekan Lupa sandi di halaman login. Tautan sandi baru dikirim ke email Anda.'],
    ];
    $lebar = 'mx-auto w-full max-w-[1360px] px-5 sm:px-10';
@endphp
<x-kerangka judul="Selamat datang">
    <header class="{{ $lebar }} flex min-h-[88px] flex-wrap items-center justify-between gap-x-9 gap-y-3 py-3">
        <a href="{{ route('beranda') }}" class="flex items-center gap-3.5"><x-logo /><span><b class="block text-lg leading-6">Helpdesk</b><span class="text-sm text-keterangan">Kementerian Pekerjaan Umum</span></span></a>
        <nav class="flex flex-wrap items-center gap-x-9 gap-y-3 font-medium" aria-label="Navigasi">
            <a href="#cara-melapor" class="hidden hover:underline md:block">Cara melapor</a><a href="#aplikasi" class="hidden hover:underline md:block">Aplikasi</a><a href="#pertanyaan" class="hidden hover:underline md:block">Pertanyaan umum</a>
            <span class="flex gap-2">@auth<x-tombol jenis="kedua" :href="auth()->user()->rutePertama()">Buka Helpdesk</x-tombol>@else<x-tombol jenis="garis" :href="route('daftar')" class="w-26">Daftar</x-tombol><x-tombol jenis="kedua" :href="route('masuk')" class="w-26">Masuk</x-tombol>@endauth</span>
        </nav>
    </header>
    <main>
        <section class="bg-midnight bg-[length:900px_auto] bg-bottom bg-no-repeat text-white sm:bg-cover" style="background-image: url('{{ asset('images/jembatan-beranda.svg') }}')">
            <div class="{{ $lebar }} flex min-h-[940px] flex-wrap content-start items-start justify-between gap-8 pt-14 lg:min-h-[824px]">
                <div>
                    <x-logo :ukuran="82" :bingkai="7" />
                    <h1 class="mt-4 max-w-[760px] text-4xl font-semibold sm:text-[52px] sm:leading-[62px]">Selamat datang di Helpdesk Kementerian Pekerjaan Umum</h1>
                    <p class="mt-[19px] max-w-[570px] text-lg leading-7">Sampaikan kendala aplikasi kementerian di sini. PIC aplikasi akan menanggapi, dan Anda dapat memantau statusnya sampai selesai.</p>
                </div>
                <div class="grid w-full gap-3 sm:w-[350px] lg:mt-[126px]">
                    @auth
                        <x-tombol :href="auth()->user()->rutePertama()" tinggi="h-[52px]">Buka Helpdesk</x-tombol>
                    @else
                        <x-tombol :href="route('masuk')" tinggi="h-[52px]">Masuk dan buat laporan</x-tombol>
                        <a href="{{ route('daftar') }}" class="grid h-[52px] place-items-center rounded-kecil border border-white bg-midnight font-semibold hover:bg-ocean">Daftar akun baru</a>
                    @endauth
                </div>
            </div>
        </section>

        <section id="cara-melapor" class="{{ $lebar }} grid gap-10 pt-[50px] lg:grid-cols-[540px_640px] lg:justify-between">
            <div>
                <h2 class="text-[34px] leading-10 font-semibold">Cara melapor</h2>
                <ol class="mt-[38px]">
                    @foreach ($langkah as [$judul, $isi])
                        <li class="flex min-h-[140px] gap-4 border-t border-garis pt-[22px] pb-6"><b class="w-7 text-xl leading-6 font-semibold text-ocean">{{ $loop->iteration }}</b><div><h3 class="text-xl leading-6 font-semibold">{{ $judul }}</h3><p class="mt-[7px] max-w-[456px] text-base leading-[25px] text-keterangan">{{ $isi }}</p></div></li>
                    @endforeach
                </ol>
            </div>
            <div class="panel p-5 sm:py-10 sm:pr-[33px] sm:pl-14" aria-label="Contoh percakapan">
                <div class="flex gap-3.5">
                    <span class="grid size-9 shrink-0 place-items-center rounded-kecil bg-midnight font-semibold text-white">AI</span>
                    <div class="min-w-0 flex-1">
                        <p class="inline-block bg-latar px-[18px] py-3.5 text-base leading-5">Laporan sudah lengkap. Silakan periksa.</p>
                        <div class="mt-3 rounded-kecil border border-garis-isian px-5 pt-[15px] pb-13">
                            <h3 class="border-b border-garis pb-4 text-[17px] leading-5 font-semibold">Periksa laporan Anda</h3>
                            <dl class="mt-[17px] grid gap-x-4 gap-y-1 sm:grid-cols-[114px_1fr] sm:gap-y-4">
                                @foreach (['Nama pelapor' => 'Rina Wulandari', 'Nama aplikasi' => 'E-Monitoring', 'Permasalahan' => 'Tidak bisa mengunggah dokumen RAB'] as $k => $v)
                                    <dt class="text-sm leading-[18px] text-keterangan">{{ $k }}</dt><dd class="font-semibold">{{ $v }}</dd>
                                @endforeach
                                <dt class="text-sm leading-[22px] text-keterangan">Uraian</dt><dd class="leading-[22px] font-medium">Unggah PDF 8 MB berhenti di 90% lalu muncul pesan gagal. Sama di dua komputer.</dd>
                            </dl>
                            <div class="mt-12 flex flex-wrap gap-3" aria-hidden="true">
                                <span class="inline-flex h-11 items-center rounded-kecil bg-sun px-[18px] font-semibold">Kirim laporan</span>
                                <span class="inline-flex h-11 items-center gap-2 rounded-kecil border border-ocean px-[18px] font-semibold text-ocean"><x-ikon nama="pencil" />Ubah isi</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="aplikasi" class="{{ $lebar }} pt-[62px]">
            <div class="flex flex-wrap items-end justify-between gap-2"><h2 class="text-[34px] leading-10 font-semibold">Aplikasi yang dilayani</h2><p class="text-base text-keterangan">{{ count($aplikasi) }} aplikasi Direktorat Jenderal Bina Marga</p></div>
            <ul class="mt-6 grid gap-x-8 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($aplikasi as $a)
                    <li class="min-h-28 border-t border-garis-isian pt-[15px] pb-4"><h3 class="text-[17px] leading-5 font-semibold">{{ $a->aplikasi }}</h3><p class="mt-[5px] leading-[21px] text-keterangan">{{ $a->kepanjangan }}</p></li>
                @endforeach
            </ul>
        </section>

        <section id="pertanyaan" class="{{ $lebar }} pt-16 pb-[52px]">
            <h2 class="text-[34px] leading-10 font-semibold">Pertanyaan umum</h2>
            <dl class="mt-6 grid gap-x-10 md:grid-cols-2">
                @foreach ($tanya as [$t, $j])
                    <div class="min-h-[116px] border-t border-garis pt-[18px] pb-4"><dt class="text-[17px] leading-5 font-semibold">{{ $t }}</dt><dd class="mt-[7px] max-w-[600px] text-base leading-6 text-keterangan">{{ $j }}</dd></div>
                @endforeach
            </dl>
        </section>
    </main>
    <footer class="bg-midnight text-white">
        <div class="{{ $lebar }} flex min-h-[110px] flex-wrap items-center justify-between gap-4 py-5">
            <div class="flex items-center gap-3.5"><x-logo :ukuran="40" :bingkai="4" /><span><b class="block text-base leading-6 font-semibold">Helpdesk</b><span class="text-sm">Kementerian Pekerjaan Umum</span></span></div>
            <a href="mailto:helpdesk@contoh.go.id" class="hover:underline">helpdesk@contoh.go.id</a>
        </div>
    </footer>
</x-kerangka>
