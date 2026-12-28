@props(['benda', 'data'])
{{-- data: hasil paginate() --}}
@php $akhir = $data->lastPage(); $kini = $data->currentPage(); @endphp
<div class="mt-4 flex min-h-10 flex-wrap items-center justify-between gap-4" data-tanpa-cetak>
    <p class="text-sm text-keterangan">
        @if (! $data->total()) Tidak ada {{ $benda }} yang cocok
        @elseif ($akhir === 1) Menampilkan {{ $data->count() }} dari {{ $data->total() }} {{ $benda }}
        @else Menampilkan {{ $data->firstItem() ?? 0 }} sampai {{ $data->lastItem() ?? 0 }} dari {{ $data->total() }} {{ $benda }} @endif
    </p>
    @if ($akhir > 1)
        <nav class="flex gap-1" aria-label="Halaman">
            @foreach (range(1, $akhir) as $h)
                @if ($h === 1 || $h === $akhir || abs($h - $kini) <= 1)
                    <a href="{{ $data->url($h) }}" @if ($h === $kini) aria-current="page" @endif class="grid h-10 min-w-10 place-items-center rounded-kecil border border-garis bg-white px-2 font-semibold text-ocean aria-[current]:border-ocean aria-[current]:bg-ocean aria-[current]:text-white">{{ $h }}</a>
                @elseif (abs($h - $kini) === 2)
                    <span class="grid h-10 w-6 place-items-center">…</span>
                @endif
            @endforeach
        </nav>
    @endif
</div>
