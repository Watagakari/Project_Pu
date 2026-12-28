@props(['nama', 'pilihan', 'terpilih', 'label'])
{{-- pilihan: [nilai => teks] --}}
<form method="GET" class="relative">
    <select name="{{ $nama }}" aria-label="{{ $label }}" data-kirim-otomatis class="kotak-isian !h-11 appearance-none !pr-11 !pl-[15px] font-semibold">
        @foreach ($pilihan as $nilai => $teks)<option value="{{ $nilai }}" @selected((string) $nilai === (string) $terpilih)>{{ $teks }}</option>@endforeach
    </select>
    <x-ikon nama="chevron-down" class="pointer-events-none absolute top-3 right-3" />
</form>
<x-tombol jenis="kedua" ikon="download" data-cetak>Unduh PDF</x-tombol>
