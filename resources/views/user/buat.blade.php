<x-aplikasi judul="Buat laporan" aktif="buat">
    <x-judul teks="Buat laporan" tinggi="lg:h-[76px]" />
    <div class="grid items-start gap-6 lg:grid-cols-[1fr_344px]" data-chat data-aplikasi='@json($aplikasi)' data-mulai="{{ route('user.chat.mulai') }}" data-pesan-url="{{ route('user.chat.pesan') }}" data-kirim-url="{{ route('user.chat.kirim') }}">
        <section class="panel flex h-[calc(100dvh-144px)] min-h-[560px] flex-col">
            <header class="flex min-h-[74px] shrink-0 items-center gap-3.5 border-b border-garis px-6 py-3">
                <span class="grid size-9 place-items-center rounded-kecil bg-midnight font-semibold text-white">AI</span>
                <div class="flex-1"><h2 class="text-base leading-[19px] font-semibold">Asisten Helpdesk</h2><p class="mt-[3px] text-sm leading-4 text-keterangan">{{ $pakaiAi ? 'Dijawab otomatis oleh AI' : 'Dijawab otomatis' }}</p></div>
                <button type="button" data-ulang class="flex items-center gap-2 pr-1.5 font-semibold text-ocean hover:underline"><x-ikon nama="rotate-ccw" class="size-[18px]" />Mulai ulang</button>
            </header>
            <div data-pesan class="flex-1 space-y-5 overflow-y-auto px-6 py-7" role="log" aria-live="polite"></div>
            <form data-tulis class="shrink-0 border-t border-garis px-6 pt-[19px] pb-[21px]">
                <p data-lampiran hidden class="mb-3 flex items-center gap-2 text-sm font-semibold"><x-ikon nama="image" /><span></span><button type="button" aria-label="Hapus lampiran"><x-ikon nama="x" class="size-4" /></button></p>
                <div class="flex items-center gap-3">
                    <label class="grid size-7 place-items-center has-focus-visible:outline-2 has-focus-visible:outline-sky" title="JPG, PNG, atau PDF, maksimal 5 MB"><span class="sr-only">Lampirkan berkas</span><x-ikon nama="paperclip" class="size-[22px]" /><input type="file" accept=".jpg,.jpeg,.png,.pdf" class="sr-only"></label>
                    <input type="text" name="pesan" maxlength="2000" autocomplete="off" aria-label="Tulis pesan" placeholder="Tulis pesan" class="kotak-isian !h-12 min-w-0 flex-1 !px-4 !text-base">
                    <x-tombol type="submit" tinggi="h-12" class="w-12 !px-0" aria-label="Kirim pesan" disabled><x-ikon nama="send-horizontal" class="size-[22px]" /></x-tombol>
                </div>
                <x-pesan-salah />
            </form>
        </section>
        <aside class="panel px-6 pt-5 pb-7 lg:min-h-[400px]" aria-label="Isi laporan">
            <h2 class="text-lg leading-[21px] font-semibold">Isi laporan</h2>
            <p class="mt-[7px] text-sm text-keterangan">Terisi selama percakapan.</p>
            <ul class="mt-[29px] border-b border-garis">
                @foreach (['pelapor' => 'Nama pelapor', 'aplikasi' => 'Nama aplikasi', 'permasalahan' => 'Nama permasalahan'] as $k => $t)
                    <li data-isi="{{ $k }}" class="group flex min-h-[78px] gap-3">
                        <span class="mt-[5px] grid size-5 shrink-0 place-items-center rounded-full border-[1.6px] border-midnight text-white group-data-terisi:border-ocean group-data-terisi:bg-ocean"><x-ikon nama="check" class="hidden size-3.5 stroke-3 group-data-terisi:block" /></span>
                        <div><p class="text-sm leading-4 text-keterangan">{{ $t }}</p><p class="mt-1 pb-3 text-base leading-[22px] group-data-terisi:font-semibold" data-nilai>Belum ada</p></div>
                    </li>
                @endforeach
            </ul>
            <p data-hitungan class="mt-[17px] font-semibold">0 dari 3 sudah terisi</p>
        </aside>

        <template data-t="menunggu"><div class="flex gap-3.5" data-mengetik><span class="grid size-9 shrink-0 place-items-center rounded-kecil bg-midnight font-semibold text-white">AI</span><p class="flex h-12 items-center gap-1.5 rounded-[1px] bg-latar px-[18px]"><span class="sr-only">Asisten sedang menulis</span><i class="size-1.5 animate-pulse rounded-full bg-keterangan"></i><i class="size-1.5 animate-pulse rounded-full bg-keterangan [animation-delay:.2s]"></i><i class="size-1.5 animate-pulse rounded-full bg-keterangan [animation-delay:.4s]"></i></p></div></template>
        <template data-t="ai"><div class="flex gap-3.5"><span class="grid size-9 shrink-0 place-items-center rounded-kecil bg-midnight font-semibold text-white">AI</span><div class="min-w-0 flex-1" data-badan><p data-teks class="w-fit max-w-[526px] rounded-[1px] bg-latar px-[18px] py-[11px] text-base leading-[25px]"></p></div></div></template>
        <template data-t="user"><div class="ml-auto w-fit max-w-[472px] rounded-[1px] bg-ocean p-3 text-white"><p data-berkas hidden class="flex h-11 items-center gap-2.5 rounded-kecil bg-white px-3 font-semibold text-midnight"><x-ikon nama="image" /><span class="truncate"></span></p><p data-teks class="px-1.5 text-base leading-6 break-words"></p></div></template>
        <template data-t="pilihan"><div data-sekali class="mt-3 flex max-w-[500px] flex-wrap gap-2"></div></template>
        <template data-t="tombol"><button type="button" class="h-11 rounded-kecil border border-ocean bg-white px-4 font-semibold text-ocean hover:bg-latar"></button></template>
        <template data-t="daftar"><div data-sekali class="mt-3 max-w-[561px] rounded-kecil border border-garis-isian">
            <label class="relative block border-b border-garis"><span class="sr-only">Cari aplikasi</span><x-ikon nama="search" class="absolute top-[15px] left-4 text-keterangan" /><input type="search" placeholder="Cari dari {{ count($aplikasi) }} aplikasi" class="h-[50px] w-full pl-[46px] outline-none placeholder:text-keterangan"></label>
            <ul class="max-h-[510px] overflow-y-auto"></ul></div></template>
        <template data-t="butir"><li class="px-4 hover:bg-latar"><button type="button" class="block h-14 w-full border-b border-garis text-left"><b class="block font-semibold"></b><span class="mt-0.5 block truncate text-sm text-keterangan"></span></button></li></template>
        <template data-t="periksa"><div data-sekali class="mt-3 max-w-[501px] rounded-kecil border border-garis-isian px-5 pt-4 pb-7">
            <h3 class="border-b border-garis pb-4 text-[17px] leading-5 font-semibold">Periksa laporan Anda</h3>
            <dl class="mt-[17px] grid gap-x-4 gap-y-1 sm:grid-cols-[114px_1fr] sm:gap-y-3">
                @foreach (['pelapor' => 'Nama pelapor', 'aplikasi' => 'Nama aplikasi', 'permasalahan' => 'Permasalahan', 'uraian' => 'Uraian'] as $k => $t)<dt class="text-sm leading-[22px] text-keterangan">{{ $t }}</dt><dd data-k="{{ $k }}" class="leading-[22px] break-words {{ $k === 'uraian' ? 'font-medium' : 'font-semibold' }}"></dd>@endforeach
            </dl>
            <div class="mt-9 flex flex-wrap gap-3"><x-tombol data-kirim>Kirim laporan</x-tombol><x-tombol jenis="garis" ikon="pencil" data-ubah>Ubah isi</x-tombol></div></div></template>
        <template data-t="terkirim"><div class="mt-3 max-w-[501px] rounded-kecil border border-garis-isian px-5 pt-4 pb-5">
            <h3 class="border-b border-garis pb-4 text-[17px] leading-5 font-semibold">Laporan <span data-k="nomor"></span></h3>
            <dl class="mt-[17px] grid gap-x-4 gap-y-1 sm:grid-cols-[114px_1fr] sm:gap-y-3">
                @foreach (['pelapor' => 'Nama pelapor', 'aplikasi' => 'Nama aplikasi', 'permasalahan' => 'Permasalahan'] as $k => $t)<dt class="text-sm leading-[22px] text-keterangan">{{ $t }}</dt><dd data-k="{{ $k }}" class="leading-[22px] font-semibold break-words"></dd>@endforeach
                <dt class="text-sm leading-[22px] text-keterangan">Status</dt><dd class="leading-[22px]"><x-status nilai="menunggu" besar /></dd>
                <dt class="text-sm leading-[22px] text-keterangan">PIC</dt><dd data-k="pic" class="leading-[22px] font-semibold"></dd>
            </dl>
            <div class="mt-9 flex flex-wrap gap-3"><x-tombol jenis="kedua" :href="route('user.laporan')" data-lihat>Lihat laporan</x-tombol><x-tombol jenis="garis" data-ulang>Buat laporan lain</x-tombol></div></div></template>
    </div>
</x-aplikasi>
