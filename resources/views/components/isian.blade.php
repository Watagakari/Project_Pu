@props(['label', 'nama', 'tipe' => 'text', 'nilai' => null, 'terkunci' => false, 'opsional' => false, 'keterangan' => null])
{{-- Pesan salah otomatis tampil dari validasi Laravel ($errors), atau diisi oleh app.js. --}}
@php $salah = $errors->first($nama); @endphp
<div {{ $attributes->only('class') }} data-isian>
    <label for="{{ $nama }}" class="mb-2 block text-sm leading-4 font-semibold">{{ $label }}@if ($opsional) <span class="font-normal text-keterangan">(opsional)</span>@endif</label>
    <div class="relative">
        <input id="{{ $nama }}" name="{{ $nama }}" type="{{ $tipe }}" value="{{ $tipe === 'password' ? '' : old($nama, $nilai) }}"
            @readonly($terkunci) @if ($salah) aria-invalid="true" @endif
            {{ $attributes->except('class')->class(['kotak-isian', 'pr-12' => $terkunci || $tipe === 'password']) }}>
        @if ($terkunci)
            <x-ikon nama="lock" class="absolute top-[13px] right-3.5" />
        @elseif ($tipe === 'password')
            <button type="button" data-lihat-sandi aria-label="Tampilkan kata sandi" class="absolute top-0 right-0 grid h-[46px] w-12 place-items-center">
                <x-ikon nama="eye" /><x-ikon nama="eye-off" hidden />
            </button>
        @endif
    </div>
    <x-pesan-salah :isi="$salah" />
    @if ($keterangan)<p class="mt-[7px] text-sm text-keterangan">{{ $keterangan }}</p>@endif
</div>
