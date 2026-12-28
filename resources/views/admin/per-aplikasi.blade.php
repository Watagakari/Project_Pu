@php
    $terbanyak = max(1, $grafik->max('total'));
    $total = $grafik->sum('total');
    $urutan = ['selesai' => 'bg-ocean text-white', 'diproses' => 'bg-sky text-midnight', 'menunggu' => 'bg-sun text-midnight', 'ditolak' => 'bg-black text-white'];
    $jam = fn ($j) => $j === null ? '-' : ($j < 1 ? max(1, round($j * 60)).' menit' : round($j).' jam');
    $semua = request()->boolean('semua');
@endphp
<x-aplikasi :judul="'Laporan per aplikasi '.$bulan->translatedFormat('F Y')" aktif="per-aplikasi">
    <x-judul teks="Laporan per aplikasi" tinggi="lg:h-[76px]"><x-pilih-waktu nama="bulan" label="Pilih bulan" :pilihan="$daftar" :terpilih="$bulan->format('Y-m')" /></x-judul>
    <section class="panel px-6 pt-[18px] pb-9">
        @if (! $total)
            <h2 class="text-lg leading-[21px] font-semibold">Belum ada laporan</h2><p class="mt-4 text-keterangan">Tidak ada laporan pada {{ $bulan->translatedFormat('F Y') }}.</p>
        @else
            <div class="flex flex-wrap justify-between gap-3">
                <div><h2 class="text-lg leading-[21px] font-semibold">{{ $grafik->first()['nama'] }} menerima laporan terbanyak</h2><p class="mt-[5px] text-sm text-keterangan">Jumlah laporan per aplikasi menurut status, total {{ $total }}</p></div>
                <div class="flex flex-wrap gap-5 self-start pt-1 text-keterangan">@foreach (array_keys($urutan) as $s)<x-status :nilai="$s" />@endforeach</div>
            </div>
            <div class="mt-7 space-y-5">
                @foreach ($grafik as $b)
                    <div class="flex items-center">
                        <span class="w-[110px] shrink-0 text-base font-medium sm:w-[136px]">{{ $b['nama'] }}</span>
                        <div class="flex min-w-0 flex-1 items-center">
                            <div class="flex h-[38px] gap-0.5" style="width: {{ $b['total'] / $terbanyak * 84 }}%">
                                @foreach ($urutan as $s => $warna)
                                    @php $n = $b['status'][$s]; @endphp
                                    @if ($n)<span class="grid min-w-0 place-items-center overflow-hidden font-semibold {{ $warna }}" style="flex: {{ $n }} 1 0" title="{{ $b['nama'] }}, {{ ucfirst($s) }}: {{ $n }}">{{ $n / $terbanyak > .035 ? $n : '' }}</span>@endif
                                @endforeach
                            </div>
                            <b class="ml-3 text-lg font-semibold first:ml-0">{{ $b['total'] }}</b>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
    <section class="panel mt-4" id="rincian">
        <div class="flex items-center justify-between px-6 pt-[18px] pb-[18px]"><h2 class="text-lg leading-[21px] font-semibold">Rincian</h2>
            @if ($jumlahAplikasi > $grafik->count() || $semua)<a href="{{ route('admin.per-aplikasi', ['bulan' => $bulan->format('Y-m'), 'semua' => $semua ? null : 1]) }}#rincian" class="font-semibold text-ocean hover:underline" data-tanpa-cetak>{{ $semua ? 'Tampilkan ringkas' : "Lihat semua {$jumlahAplikasi} aplikasi" }}</a>@endif
        </div>
        <div class="overflow-x-auto border-t border-garis"><table class="tabel min-w-[960px] table-fixed" style="--baris: 52px">
            <colgroup><col class="w-[180px]"><col class="w-[137px]"><col span="4" class="w-[140px]"><col></colgroup>
            <thead><tr><th>Aplikasi</th>@foreach (['Laporan', 'Menunggu', 'Diproses', 'Selesai', 'Ditolak', 'Rata-rata ditanggapi'] as $k)<th class="angka">{{ $k }}</th>@endforeach</tr></thead>
            <tbody>@foreach ($baris as $b)<tr><td class="font-medium">{{ $b['nama'] }}</td>@foreach ([$b['total'], $b['status']['menunggu'], $b['status']['diproses'], $b['status']['selesai'], $b['status']['ditolak'], $jam($b['jam'])] as $n)<td class="angka">{{ $n }}</td>@endforeach</tr>@endforeach</tbody>
        </table></div>
    </section>
</x-aplikasi>
