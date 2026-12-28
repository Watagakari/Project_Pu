@php
    $puncak = max($harian);
    $hariPuncak = array_search($puncak, $harian);
    // Skala sumbu: kelipatan 4 yang masih memberi ruang di atas batang tertinggi.
    $skala = max(4, (int) ceil(($puncak + 1) / 4) * 4);
    $nama = $bulan->translatedFormat('F');
@endphp
<x-aplikasi :judul="'Laporan bulanan '.$bulan->translatedFormat('F Y')" aktif="bulanan">
    <x-judul teks="Laporan bulanan" tinggi="lg:h-[76px]"><x-pilih-waktu nama="bulan" label="Pilih bulan" :pilihan="$daftar" :terpilih="$bulan->format('Y-m')" /></x-judul>
    <dl class="panel grid grid-cols-2 gap-y-5 px-6 py-[19px] sm:grid-cols-3 lg:grid-cols-5">
        <div><dt class="h-[18px] font-medium text-keterangan">Laporan masuk</dt><dd class="mt-[9px] text-[38px] leading-[45px] font-bold">{{ $total }}</dd></div>
        @foreach ($status as $s => $n)
            <div class="border-l border-garis pl-6"><dt class="flex h-[18px] items-center"><x-status :nilai="$s" class="!text-[15px] text-keterangan" /></dt><dd class="mt-[9px] text-[38px] leading-[45px] font-bold">{{ $n }} <small class="text-[15px] font-normal text-keterangan">{{ $total ? round($n / $total * 100) : 0 }}%</small></dd></div>
        @endforeach
    </dl>
    <section class="panel mt-4 px-6 pt-[18px] pb-[26px]">
        <h2 class="text-lg leading-[21px] font-semibold">Laporan masuk per hari</h2>
        @if (! $total)
            <p class="mt-4 text-keterangan">Tidak ada laporan pada {{ $bulan->translatedFormat('F Y') }}.</p>
        @else
            <p class="mt-[5px] text-sm text-keterangan">Paling banyak pada {{ $hariPuncak }} {{ $nama }}, {{ $puncak }} laporan{{ $berjalan ? '. Data sampai '.now()->translatedFormat('j F, H.i') : '' }}</p>
            <x-grafik :skala="[$skala, $skala * .75, $skala * .5, $skala * .25, 0]" tinggi="h-[180px]" class="mt-10">
                @foreach ($harian as $h => $n)
                    <div class="relative flex h-full flex-1 items-end justify-center" title="{{ $h }} {{ $nama }}: {{ $n }} laporan">
                        <i class="w-[60%] max-w-5 rounded-t-[1px] {{ $h === $hariPuncak ? 'bg-sun' : 'bg-ocean' }}" style="height: {{ $n / $skala * 100 }}%"></i>
                        <span class="absolute top-full mt-2 text-sm text-keterangan {{ $h % 5 ? 'max-lg:hidden' : '' }}">{{ $h }}</span>
                    </div>
                @endforeach
            </x-grafik>
        @endif
    </section>
    @if ($terlama->isNotEmpty())
        <section class="panel mt-4">
            <h2 class="px-6 pt-[18px] pb-5 text-lg leading-[21px] font-semibold">Laporan terlama yang belum selesai</h2>
            <div class="overflow-x-auto border-t border-garis"><table class="tabel min-w-[960px] table-fixed" style="--baris: 58px">
                <colgroup><col class="w-[130px]"><col class="w-[350px]"><col class="w-[150px]"><col class="w-[180px]"><col class="w-[160px]"><col></colgroup>
                <thead><tr><th>Nomor</th><th>Permasalahan</th><th>Aplikasi</th><th>PIC</th><th>Status</th><th class="angka">Umur</th></tr></thead>
                <tbody>@foreach ($terlama as $k)<tr><td class="font-semibold">{{ $k->nomor }}</td><td class="py-2 break-words">{{ $k->permasalahan }}</td><td>{{ $k->aplikasi->aplikasi }}</td><td>{{ $k->aplikasi->picInternal?->nama ?? '-' }}</td><td><x-status :nilai="$k->status->kunci()" /></td><td class="angka">{{ $k->umur }} hari</td></tr>@endforeach</tbody>
            </table></div>
        </section>
    @endif
</x-aplikasi>
