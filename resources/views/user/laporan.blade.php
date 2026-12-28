@php use App\Enums\StatusLaporan; $total = $jumlah->sum(); @endphp
<x-aplikasi judul="Laporan saya" aktif="laporan">
    @if (! $total)
        <x-judul teks="Laporan saya" />
        <section class="panel min-h-[300px] px-6 py-[52px] sm:px-10">
            <h2 class="text-2xl leading-7 font-bold">Belum ada laporan</h2>
            <p class="mt-3 max-w-[490px] text-base leading-6 text-keterangan">Laporan yang Anda kirim akan tercatat di sini, lengkap dengan status dan tanggapan dari PIC aplikasi.</p>
            <x-tombol ikon="plus" :href="route('user.buat')" class="mt-11">Buat laporan</x-tombol>
        </section>
    @else
        <x-judul teks="Laporan saya"><x-tombol ikon="plus" :href="route('user.buat')" class="!px-[22px]">Buat laporan</x-tombol></x-judul>
        <x-saring nama="status" cari="Cari nomor atau permasalahan" lebar-cari="w-[281px]" :pilihan="['' => ['Semua', $total], ...collect(StatusLaporan::cases())->mapWithKeys(fn ($s) => [$s->kunci() => [$s->name, $jumlah[$s->value] ?? 0]])]" />
        <div class="overflow-x-auto border border-garis">
            <table class="tabel min-w-[960px] table-fixed" style="--baris: 68px">
                <colgroup><col class="w-[130px]"><col class="w-[380px]"><col class="w-[140px]"><col class="w-[140px]"><col class="w-[140px]"><col></colgroup>
                <thead><tr><th>Nomor</th><th>Permasalahan</th><th>Aplikasi</th><th>Tanggal</th><th>Status</th><th>Ditanggapi oleh</th></tr></thead>
                <tbody>
                    @foreach ($laporan as $l)
                        <tr class="relative hover:bg-latar">
                            <td class="font-semibold"><a href="{{ route('user.detail', $l) }}" class="after:absolute after:inset-0">{{ $l->nomor }}</a></td>
                            <td class="py-2 break-words">{{ $l->permasalahan }}</td><td>{{ $l->aplikasi->aplikasi }}</td><td>{{ $l->tanggal_keluhan->translatedFormat('j M Y') }}</td><td><x-status :nilai="$l->status->kunci()" /></td><td>{{ $l->daftarTanggapan->last()?->pic->nama ?? 'Belum ada' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-halaman benda="laporan" :data="$laporan" />
    @endif
</x-aplikasi>
