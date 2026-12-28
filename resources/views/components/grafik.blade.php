@props(['skala', 'tinggi'])
<div {{ $attributes->class('relative ml-9 pb-6') }}>
    <div class="absolute inset-x-0 top-0 {{ $tinggi }} flex flex-col justify-between" aria-hidden="true">
        @foreach ($skala as $s)<div class="relative h-px bg-garis"><span class="absolute right-full -translate-y-1/2 pr-2.5 text-sm text-keterangan">{{ $s }}</span></div>@endforeach
    </div>
    <div class="relative flex {{ $tinggi }} px-1.5">{{ $slot }}</div>
</div>
