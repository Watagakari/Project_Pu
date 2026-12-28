@props(['nama', 'pilihan', 'cari', 'lebarCari' => 'w-[250px]'])
{{-- pilihan: [nilai => [teks, jumlah]]; nilai kosong berarti semua. --}}
@php
    $teks = fn ($k) => is_string(request()->query($k)) ? request()->query($k) : '';
    $kini = array_key_exists($teks($nama), $pilihan) ? $teks($nama) : '';
    $kata = $teks('cari');
@endphp
<div class="mb-5 flex flex-wrap items-center justify-between gap-4" data-tanpa-cetak>
    <nav class="flex flex-wrap gap-x-[30px]" aria-label="Saring">
        @foreach ($pilihan as $kunci => [$label, $jumlah])
            <a href="{{ url()->current().'?'.http_build_query(array_filter([$nama => $kunci, 'cari' => $kata])) }}" @if ((string) $kunci === $kini) aria-current="true" @endif
                class="flex h-10 items-center border-b-[3px] border-transparent pt-px font-medium aria-[current]:border-sun aria-[current]:font-semibold">{{ $label }} <span class="ml-[7px] font-normal text-keterangan">{{ $jumlah }}</span></a>
        @endforeach
    </nav>
    <form method="GET" role="search" class="relative {{ $lebarCari }} max-w-full" data-form-cari>
        @if ($kini !== '')<input type="hidden" name="{{ $nama }}" value="{{ $kini }}">@endif
        <x-ikon nama="search" class="absolute top-2.5 left-3 text-keterangan" />
        <input type="search" name="cari" value="{{ $kata }}" maxlength="100" aria-label="{{ $cari }}" placeholder="{{ $cari }}" class="kotak-isian !h-10 !pr-2 !pl-[41px]">
    </form>
</div>
