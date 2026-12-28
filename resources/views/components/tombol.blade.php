@props(['jenis' => 'primer', 'href' => null, 'ikon' => null, 'tinggi' => 'h-11'])
@php
    $kelas = [
        'inline-flex shrink-0 items-center justify-center gap-2 rounded-kecil px-[18px] font-semibold whitespace-nowrap transition-colors',
        'disabled:cursor-not-allowed disabled:border-transparent disabled:bg-garis disabled:text-keterangan',
        $tinggi,
        [
            'primer' => 'bg-sun text-midnight hover:bg-[#d99800]',
            'kedua' => 'bg-ocean text-white hover:bg-midnight',
            'garis' => 'border border-ocean bg-white text-ocean hover:bg-latar',
            'teks' => '!px-0 text-ocean hover:underline',
        ][$jenis],
    ];
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($kelas) }}>@if ($ikon)<x-ikon :nama="$ikon" />@endif{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'button'])->class($kelas) }}>@if ($ikon)<x-ikon :nama="$ikon" />@endif{{ $slot }}</button>
@endif
