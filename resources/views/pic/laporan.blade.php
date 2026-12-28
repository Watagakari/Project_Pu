@php use App\Enums\StatusLaporan; $total = $jumlah->sum(); @endphp
<x-aplikasi judul="Laporan masuk" aktif="laporan">
    <x-judul teks="Laporan masuk" :keterangan="$aplikasi->isEmpty() ? 'Belum ada aplikasi yang ditugaskan kepada Anda. Hubungi admin.' : 'Aplikasi yang Anda tangani: '.$aplikasi->join(', ', ' dan ')" :tinggi="$aplikasi->count() > 8 ? 'lg:min-h-[84px] lg:pb-5' : 'lg:h-[84px]'" />
    @if (! $total)
        <section class="panel min-h-[200px] px-6 py-[52px] sm:px-10"><h2 class="text-2xl leading-7 font-bold">Belum ada laporan</h2><p class="mt-3 max-w-[490px] text-base leading-6 text-keterangan">Laporan untuk aplikasi yang Anda tangani akan tampil di sini.</p></section>
    @else
        <x-saring nama="status" cari="Cari laporan" :pilihan="['' => ['Semua', $total], ...collect(StatusLaporan::cases())->mapWithKeys(fn ($s) => [$s->kunci() => [$s->name, $jumlah[$s->value] ?? 0]])]" />
        <div class="overflow-x-auto border border-garis">
            <table class="tabel min-w-[1040px] table-fixed" style="--baris: 68px">
                <colgroup><col class="w-[126px]"><col class="w-[324px]"><col class="w-[160px]"><col class="w-[128px]"><col class="w-[138px]"><col class="w-[120px]"><col></colgroup>
                <thead><tr><th>Nomor</th><th>Permasalahan</th><th>Pelapor</th><th>Aplikasi</th><th>Masuk</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr></thead>
                <tbody>
                    @foreach ($laporan as $l)
                        @php $baru = $l->status === StatusLaporan::Menunggu; @endphp
                        <tr>
                            <td class="font-semibold">{{ $l->nomor }}</td><td class="py-2 break-words">{{ $l->permasalahan }}</td><td>{{ $l->nama_pelapor }}</td><td>{{ $l->aplikasi->aplikasi }}</td><td>{{ $l->tanggal_keluhan->translatedFormat($l->tanggal_keluhan->isCurrentYear() ? 'j M, H.i' : 'j M Y') }}</td><td><x-status :nilai="$l->status->kunci()" /></td>
                            <td class="text-right"><x-tombol :jenis="$baru ? 'primer' : 'garis'" tinggi="h-10" class="w-[100px]" :href="route('pic.detail', $l)" :aria-label="($baru ? 'Tanggapi ' : 'Buka ').$l->nomor">{{ $baru ? 'Tanggapi' : 'Buka' }}</x-tombol></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-halaman benda="laporan" :data="$laporan" />
    @endif
</x-aplikasi>
