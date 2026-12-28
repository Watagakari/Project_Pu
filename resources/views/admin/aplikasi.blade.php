<x-aplikasi judul="Kelola aplikasi" aktif="aplikasi">
    <x-judul teks="Kelola aplikasi" keterangan="Aplikasi aktif muncul di chat laporan dan halaman awal." tinggi="lg:h-[88px]"><x-tombol ikon="plus" data-buka="aplikasi-laci" :data-url="route('admin.aplikasi.store')">Tambah aplikasi</x-tombol></x-judul>
    <div class="overflow-x-auto border border-garis"><table class="tabel min-w-[1040px] table-fixed">
        <colgroup><col class="w-[180px]"><col class="w-[405px]"><col class="w-[160px]"><col class="w-[160px]"><col class="w-[100px]"><col></colgroup>
        <thead><tr><th>Nama aplikasi</th><th>Kepanjangan</th><th>PIC internal</th><th>PIC eksternal</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr></thead>
        <tbody>@foreach ($aplikasi as $a)
            @php $isi = [...$a->only(['aplikasi', 'kepanjangan', 'nama_lain', 'id_pic_internal', 'id_pic_eksternal']), 'aktif' => $a->aktif ? '1' : '0']; @endphp
            <tr><td class="font-semibold break-words">{{ $a->aplikasi }}</td><td class="py-2 break-words">{{ $a->kepanjangan }}</td><td>{{ $a->picInternal?->nama ?? '-' }}</td><td>{{ $a->picEksternal?->nama ?? '-' }}</td><td>{{ $a->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                <td class="text-right"><x-tombol jenis="garis" tinggi="h-10" class="w-20" data-buka="aplikasi-laci" :data-url="route('admin.aplikasi.update', $a)" :data-isi="json_encode($isi)" :aria-label="'Ubah '.$a->aplikasi">Ubah</x-tombol></td></tr>
        @endforeach</tbody>
    </table></div>
    <x-halaman benda="aplikasi" :data="$aplikasi" />
    <x-laci id="aplikasi-laci" judul="Tambah aplikasi" simpan="Simpan aplikasi">
        <x-isian label="Nama aplikasi" nama="aplikasi" required />
        <x-isian label="Kepanjangan" nama="kepanjangan" required />
        <x-isian label="Nama lain yang dikenali AI" nama="nama_lain" opsional keterangan="Pisahkan dengan koma." />
        @foreach (['id_pic_internal' => ['PIC internal', $internal, 'Pilih PIC internal'], 'id_pic_eksternal' => ['PIC eksternal (developer)', $eksternal, 'Tidak ada']] as $n => [$teks, $daftar, $kosong])
            <div data-isian><label for="{{ $n }}" class="mb-2 block text-sm leading-4 font-semibold">{{ $teks }}</label><div class="relative">
                <select id="{{ $n }}" name="{{ $n }}" class="kotak-isian appearance-none"><option value="">{{ $kosong }}</option>@foreach ($daftar as $p)<option value="{{ $p->id_user }}">{{ $p->nama }}</option>@endforeach</select><x-ikon nama="chevron-down" class="pointer-events-none absolute top-[13px] right-3.5" /></div><x-pesan-salah /></div>
        @endforeach
        <fieldset><legend class="mb-2.5 text-sm leading-4 font-semibold">Status</legend><div class="flex gap-[53px]">
            @foreach (['1' => 'Aktif', '0' => 'Nonaktif'] as $v => $s)<label class="flex items-center gap-2.5"><input type="radio" name="aktif" value="{{ $v }}" @checked($loop->first) class="size-[18px] accent-ocean">{{ $s }}</label>@endforeach
        </div></fieldset>
    </x-laci>
</x-aplikasi>
