@props(['l'])
@php
    $baris = [
        'Nama pelapor' => $l->nama_pelapor, 'Nama aplikasi' => $l->aplikasi->aplikasi,
        'Dilaporkan' => $l->tanggal_keluhan->translatedFormat('j M Y, H.i'),
        'PIC internal' => $l->aplikasi->picInternal?->nama ?? 'Belum ditentukan', 'PIC eksternal' => $l->aplikasi->picEksternal?->nama,
    ];
@endphp
<section class="panel self-start p-6 pt-[25px] lg:min-h-[560px]">
    <x-status :nilai="$l->status->kunci()" besar />
    <h2 class="mt-3 text-[22px] leading-[29px] font-bold break-words">{{ $l->permasalahan ?: 'Tanpa judul' }}</h2>
    <dl class="mt-5 grid grid-cols-[110px_1fr] gap-x-4 gap-y-3.5 sm:grid-cols-[126px_1fr] sm:gap-x-0">
        @foreach (array_filter($baris) as $kunci => $isi)
            <dt class="text-sm leading-[18px] text-keterangan">{{ $kunci }}</dt><dd class="font-semibold">{{ $isi }}</dd>
        @endforeach
    </dl>
    <div class="mt-6 border-t border-garis pt-[18px]">
        <h3 class="text-sm text-keterangan">Uraian</h3>
        <p class="mt-1.5 leading-[22px] break-words whitespace-pre-line">{{ $l->keluhan }}</p>
    </div>
    @if ($l->lampiran->isNotEmpty())<h3 class="mt-5 text-sm text-keterangan">Lampiran</h3><x-lampiran :daftar="$l->lampiran" class="mt-2" />@endif
</section>
