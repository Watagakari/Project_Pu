@props(['t', 'sebelum' => 'menunggu', 'anda' => false])
<div class="flex flex-wrap justify-between gap-2">
    <div>
        <b class="font-semibold">{{ $t->pic->nama }}{{ $anda ? ' (Anda)' : ', '.$t->pic->labelPeran() }}</b>
        <p class="mt-[3px] text-sm text-keterangan">{{ $t->created_at->translatedFormat('j M Y, H.i') }}@if ($t->diubah_pada), diubah {{ $t->diubah_pada->translatedFormat('j M Y, H.i') }}@endif</p>
    </div>
    @if ($t->status->kunci() !== $sebelum)<p class="flex items-center gap-3 self-start text-sm text-keterangan">Status menjadi <x-status :nilai="$t->status->kunci()" class="text-midnight" /></p>@endif
</div>
