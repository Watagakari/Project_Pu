@props(['teks', 'keterangan' => null, 'tinggi' => 'lg:h-[84px]'])
<header class="mb-6 flex flex-wrap items-start justify-between gap-3 lg:mb-0 {{ $tinggi }}">
    <div>
        <h1 class="text-[30px] leading-[35px] font-bold">{{ $teks }}</h1>
        @if ($keterangan)<p class="mt-2 text-keterangan">{{ $keterangan }}</p>@endif
    </div>
    <div class="flex flex-wrap gap-3" data-tanpa-cetak>{{ $slot }}</div>
</header>
