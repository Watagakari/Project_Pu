@props(['id', 'judul', 'keterangan' => null, 'simpan'])
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-judul" class="m-0 ml-auto h-dvh max-h-none w-[540px] max-w-full bg-white">
    <form class="flex h-full flex-col" data-ajax method="POST" novalidate>
        @csrf
        <input type="hidden" name="_method" value="POST">
        <div class="flex-1 overflow-y-auto px-6 pt-10 pb-8 sm:px-10">
            <div class="flex items-start justify-between">
                <h2 id="{{ $id }}-judul" class="text-[26px] leading-[31px] font-bold">{{ $judul }}</h2>
                <button type="button" data-tutup aria-label="Tutup" class="grid size-8 place-items-center"><x-ikon nama="x" /></button>
            </div>
            @if ($keterangan)<p class="mt-5 text-keterangan">{{ $keterangan }}</p>@endif
            <div class="mt-[35px] space-y-[22px]">{{ $slot }}</div>
        </div>
        <div class="flex gap-3 border-t border-garis px-6 py-[26px] sm:px-10">
            <x-tombol type="submit" tinggi="h-12">{{ $simpan }}</x-tombol>
            <x-tombol jenis="garis" tinggi="h-12" data-tutup>Batal</x-tombol>
        </div>
    </form>
</dialog>
