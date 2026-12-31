@props(['daftar'])
@if ($daftar->isNotEmpty())
    <ul {{ $attributes->class('flex flex-wrap gap-2') }}>
        @foreach ($daftar as $b)
            <li class="max-w-full"><a href="{{ route('lampiran', $b) }}" target="_blank" rel="noopener" class="flex h-10 items-center gap-2 rounded-kecil border border-garis-isian bg-white px-3 text-sm font-semibold text-ocean hover:bg-latar"><x-ikon :nama="$b->gambar() ? 'image' : 'paperclip'" class="size-[18px]" /><span class="truncate">{{ $b->nama }}</span></a></li>
        @endforeach
    </ul>
@endif
