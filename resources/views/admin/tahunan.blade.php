@php
    $namaBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $jumlah = array_sum($baru);
    $jumlahLama = $lama ? array_sum($lama) : 0;
    $tahunLalu = $tahun - 1;
    $rapi = fn ($n) => number_format($n, 0, ',', '.');
    $persen = fn ($a, $b) => $a ? sprintf('%+d%%', round(($b - $a) / $a * 100)) : '-';
    $puncak = max($baru);
    $langkah = collect([1, 2, 5, 10, 20, 25, 40, 50, 100, 200, 250, 500, 1000, 2000, 5000])->first(fn ($l) => $l * 4 >= max(1, $puncak, ...($lama ?? [0])), 10000);
    $skala = $langkah * 4;
    $sampai = $berjalan ? 'sampai '.now()->translatedFormat('j M') : 'laporan';
    $angka = [
        ["Laporan masuk {$tahun}", $rapi($jumlah), $sampai],
        ["Dibanding {$tahunLalu}", $lama ? $persen($jumlahLama, $jumlah) : '-', $lama ? 'dari '.$rapi($jumlahLama) : 'belum ada data'],
        ['Rata-rata per bulan', $rapi(round($jumlah / $bulanTerhitung)), 'laporan'],
        ['Bulan tersibuk', $puncak ? $namaBulan[array_search($puncak, $baru) - 1] : '-', $rapi($puncak).' laporan'],
    ];
    $triwulan = ['Januari sampai Maret', 'April sampai Juni', 'Juli sampai September', 'Oktober sampai Desember'];
@endphp
<x-aplikasi :judul="'Laporan tahunan '.$tahun" aktif="tahunan">
    <x-judul teks="Laporan tahunan" tinggi="lg:h-[76px]"><x-pilih-waktu nama="tahun" label="Pilih tahun" :pilihan="array_combine($daftar, $daftar)" :terpilih="$tahun" /></x-judul>
    <dl class="panel grid gap-y-5 p-5 px-6 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($angka as [$k, $v, $ket])
            <div class="lg:not-first:border-l lg:not-first:border-garis lg:not-first:pl-6"><dt class="font-medium text-keterangan">{{ $k }}</dt><dd class="mt-[9px] text-[38px] leading-[45px] font-bold">{{ $v }} <small class="text-[15px] font-normal text-keterangan">{{ $ket }}</small></dd></div>
        @endforeach
    </dl>
    <section class="panel mt-4 px-6 pt-[18px] pb-[30px]">
        <div class="flex justify-between">
            <div><h2 class="text-lg leading-[21px] font-semibold">Laporan masuk per bulan</h2>@if ($berjalan)<p class="mt-[5px] text-sm text-keterangan">{{ $lama ? 'Kedua tahun dihitung' : 'Dihitung' }} sampai tanggal {{ now()->translatedFormat('j F') }}</p>@endif</div>
            <div class="flex gap-5 text-sm font-medium text-keterangan">@if ($lama)<span class="flex items-center gap-2 self-start"><i class="size-3 bg-sand"></i>{{ $tahunLalu }}</span>@endif<span class="flex items-center gap-2 self-start"><i class="size-3 bg-ocean"></i>{{ $tahun }}</span></div>
        </div>
        <x-grafik :skala="[$langkah * 4, $langkah * 3, $langkah * 2, $langkah, 0]" tinggi="h-[244px]" class="mt-[50px]">
            @foreach ($namaBulan as $i => $b)
                @php $n = $baru[$i + 1]; $l = $lama[$i + 1] ?? 0; @endphp
                <div class="relative flex h-full flex-1 items-end justify-center gap-0.5" title="{{ $b }}: {{ $lama ? "{$l} laporan ({$tahunLalu}), " : '' }}{{ $n }} laporan ({{ $tahun }})">
                    @if ($lama)<i class="w-[34%] max-w-7 bg-sand" style="height: {{ $l / $skala * 100 }}%"></i>@endif
                    <i class="relative w-[34%] max-w-7 bg-ocean not-italic" style="height: {{ $n / $skala * 100 }}%">@if ($n)<b class="absolute inset-x-[-6px] bottom-full mb-1 text-center text-sm font-semibold max-sm:hidden">{{ $n }}</b>@endif</i>
                    <span class="absolute top-full mt-2.5 text-sm text-keterangan">{{ $b }}</span>
                </div>
            @endforeach
        </x-grafik>
    </section>
    <section class="panel mt-4">
        <h2 class="px-6 pt-[18px] pb-[18px] text-lg leading-[21px] font-semibold">Per triwulan</h2>
        <div class="overflow-x-auto border-t border-garis"><table class="tabel min-w-[760px] table-fixed" style="--baris: 56px">
            <colgroup><col class="w-[358px]"><col span="3" class="w-[180px]"><col></colgroup>
            <thead><tr><th>Triwulan</th>@if ($lama)<th class="angka">{{ $tahunLalu }}</th>@endif<th class="angka">{{ $tahun }}</th>@if ($lama)<th class="angka">Selisih</th><th class="angka">Perubahan</th>@endif</tr></thead>
            <tbody>
                @foreach ($triwulan as $i => $t)
                    @php $a = $lama ? array_sum(array_slice($lama, $i * 3, 3)) : 0; $b = array_sum(array_slice($baru, $i * 3, 3)); @endphp
                    <tr><td class="font-medium">{{ $t }}</td>@if ($lama)<td class="angka">{{ $rapi($a) }}</td>@endif<td class="angka">{{ $rapi($b) }}</td>@if ($lama)<td class="angka">{{ sprintf('%+d', $b - $a) }}</td><td class="angka">{{ $persen($a, $b) }}</td>@endif</tr>
                @endforeach
            </tbody>
        </table></div>
    </section>
</x-aplikasi>
