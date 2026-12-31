@php $sebelum = 'menunggu'; @endphp
<x-aplikasi :judul="'Laporan '.$l->nomor" aktif="laporan">
    <x-judul :teks="'Laporan '.$l->nomor" tinggi="lg:h-[63px]" />
    <a href="{{ route('pic.laporan') }}" class="mb-[23px] inline-flex items-center gap-2 leading-[18px] font-semibold text-ocean hover:underline"><x-ikon nama="arrow-left" class="size-[18px]" />Kembali ke daftar</a>
    <div class="grid gap-6 lg:grid-cols-[420px_1fr]">
        <x-rincian-laporan :l="$l" />
        <div class="space-y-6">
            <section id="diskusi-pic" class="panel p-6 pt-[18px]">
                <h2 class="text-lg leading-[21px] font-semibold">Diskusi internal PIC</h2>
                <p class="mt-1 text-sm text-keterangan">Pesan ini hanya terlihat oleh PIC internal dan eksternal yang menangani aplikasi ini.</p>
                <div class="mt-4 space-y-4" role="log" aria-live="polite">
                    @forelse ($l->diskusiPic as $pesan)
                        <article class="rounded-kecil bg-latar px-4 py-3">
                            <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                                <h3 class="font-semibold">{{ $pesan->pengirim->nama }}</h3>
                                <time class="text-xs text-keterangan" datetime="{{ $pesan->created_at->toISOString() }}">{{ $pesan->created_at->translatedFormat('j M Y, H.i') }}</time>
                            </div>
                            <p class="mt-2 leading-[22px] break-words whitespace-pre-line">{{ $pesan->isi }}</p>
                        </article>
                    @empty
                        <p class="text-sm text-keterangan">Belum ada pesan. Gunakan diskusi ini untuk berkoordinasi tentang tiket.</p>
                    @endforelse
                </div>
                <form method="POST" action="{{ route('pic.diskusi.store', $l) }}" class="mt-5 border-t border-garis pt-5" data-ajax novalidate>
                    @csrf
                    <div data-isian>
                        <label for="pesan-diskusi" class="mb-2 block text-sm font-semibold">Tulis pesan</label>
                        <textarea id="pesan-diskusi" name="isi" rows="3" maxlength="2000" required class="kotak-isian" placeholder="Pesan untuk PIC lain"></textarea>
                        <x-pesan-salah />
                    </div>
                    <x-tombol type="submit" tinggi="h-[46px]" class="mt-4">Kirim pesan</x-tombol>
                </form>
            </section>
            @if ($l->daftarTanggapan->isNotEmpty())
                <section class="panel p-6 pt-[18px]">
                    <h2 class="text-lg leading-[21px] font-semibold">Tanggapan</h2>
                    @foreach ($l->daftarTanggapan as $t)
                        @php $milik = $t->id_user === auth()->id(); $waktu = $t->created_at->translatedFormat('j M Y, H.i'); @endphp
                        <article class="border-b border-garis py-6 last:border-0 last:pb-1" @if ($milik) data-tanggapan @endif>
                            <div class="flex gap-4" data-baca>
                                <x-foto :user="$t->pic" />
                                <div class="min-w-0 flex-1">
                                    <x-kepala-tanggapan :t="$t" :sebelum="$sebelum" :anda="$milik" />
                                    <p class="mt-3 leading-[22px] break-words whitespace-pre-line">{{ $t->isi }}</p>
                                    @if ($milik)<button type="button" data-ubah-tanggapan class="mt-2.5 flex items-center gap-1.5 font-semibold text-ocean hover:underline"><x-ikon nama="pencil" class="size-[17px]" />Ubah tanggapan</button>@endif
                                </div>
                            </div>
                            @if ($milik)
                                <form method="POST" action="{{ route('pic.tanggapan.update', $t) }}" data-edit data-ajax hidden class="rounded-kecil border border-garis-isian p-5" novalidate>
                                    @csrf @method('PUT')
                                    <h3 class="text-base leading-[19px] font-semibold">Ubah tanggapan {{ $waktu }}</h3>
                                    <div data-isian class="mt-[19px]"><label for="isi-{{ $t->id_tanggapan }}" class="mb-2 block text-sm leading-4 font-semibold">Tanggapan</label><textarea id="isi-{{ $t->id_tanggapan }}" name="isi" rows="5" maxlength="1000" class="kotak-isian">{{ $t->isi }}</textarea><x-pesan-salah /></div>
                                    <x-pilih-status class="mt-5" kolom="" :terpilih="$t->status->kunci()" />
                                    <div class="mt-[42px] flex flex-wrap items-center gap-3">
                                        <x-tombol type="submit" tinggi="h-[46px]">Simpan perubahan</x-tombol><x-tombol jenis="garis" tinggi="h-[46px]" data-batal>Batal</x-tombol>
                                        <x-tombol jenis="teks" ikon="trash-2" class="ml-auto" :data-hapus="$waktu" :data-url="route('pic.tanggapan.destroy', $t)">Hapus</x-tombol>
                                    </div>
                                </form>
                            @endif
                        </article>
                        @php $sebelum = $t->status->kunci(); @endphp
                    @endforeach
                </section>
            @endif
            <form method="POST" action="{{ route('pic.tanggapan.store', $l) }}" class="panel flex flex-col lg:min-h-[560px]" data-tulis-tanggapan data-ajax novalidate>
                @csrf
                <div class="flex flex-1 flex-col px-6 pt-[18px] pb-6">
                    <h2 class="text-lg leading-[21px] font-semibold">Tulis tanggapan</h2>
                    <p class="mt-[5px] text-sm text-keterangan">Pelapor langsung melihat tanggapan ini.</p>
                    <div data-isian class="mt-[18px]" data-blok-isi>
                        <label for="isi" class="mb-2 block text-sm leading-4 font-semibold" data-label>Tanggapan</label>
                        <textarea id="isi" name="isi" rows="7" maxlength="1000" class="kotak-isian min-h-[170px]"></textarea>
                        <x-pesan-salah />
                    </div>
                    <x-pilih-status class="mt-7" :terpilih="$l->status->kunci() === 'menunggu' ? 'diproses' : $l->status->kunci()" />
                </div>
                <div class="border-t border-garis px-6 py-[21px]"><x-tombol type="submit" tinggi="h-[46px]">Kirim tanggapan</x-tombol></div>
            </form>
        </div>
    </div>
    <dialog id="hapus" aria-labelledby="hapus-judul" class="m-auto w-[480px] max-w-[calc(100%-32px)] rounded-kecil bg-white p-8">
        <form method="POST" data-ajax>
            @csrf @method('DELETE')
            <h2 id="hapus-judul" class="text-[22px] leading-[26px] font-bold">Hapus tanggapan ini?</h2>
            <p class="mt-3 text-base leading-6 text-keterangan">Tanggapan <span data-waktu></span> akan hilang dari halaman pelapor dan tidak dapat dikembalikan.</p>
            <div class="mt-9 flex flex-wrap gap-3"><x-tombol type="submit" jenis="kedua">Hapus tanggapan</x-tombol><x-tombol jenis="garis" data-tutup>Batal</x-tombol></div>
        </form>
    </dialog>
</x-aplikasi>
