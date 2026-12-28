@props(['aplikasi', 'id'])
{{-- Isian banyak pilihan untuk "Aplikasi yang ditangani". --}}
<div data-isian data-pilih-aplikasi data-aplikasi="{{ $aplikasi->map(fn ($a) => ['id' => $a->id_aplikasi, 'nama' => $a->aplikasi, 'internal' => $a->picInternal?->only(['id_user', 'nama']), 'eksternal' => $a->picEksternal?->only(['id_user', 'nama'])])->toJson() }}">
    <label for="{{ $id }}" class="mb-2 block text-sm leading-4 font-semibold">Aplikasi yang ditangani</label>
    <div class="relative rounded-kecil border border-garis-isian bg-white p-[9px] focus-within:border-sky focus-within:ring-1 focus-within:ring-sky">
        <div class="flex flex-wrap gap-2" data-terpilih></div>
        <div class="relative">
            <x-ikon nama="search" class="absolute top-2.5 left-1 text-keterangan" />
            <input id="{{ $id }}" data-untuk-isian="aplikasi" type="text" autocomplete="off" placeholder="Cari dari {{ $aplikasi->count() }} aplikasi" class="h-10 w-full pl-[34px] outline-none placeholder:text-keterangan">
        </div>
        <div data-hasil hidden class="absolute inset-x-0 top-full z-10 mt-1 max-h-56 overflow-y-auto rounded-kecil border border-garis-isian bg-white"></div>
    </div>
    <x-pesan-salah />
    <p data-pengganti hidden class="mt-4 leading-[22px] text-keterangan"></p>
    <template><span class="inline-flex h-8 items-center gap-1.5 rounded-kecil bg-latar pr-1.5 pl-3 font-semibold"><span></span><button type="button" class="grid size-6 place-items-center"><x-ikon nama="x" class="size-4" /></button><input type="hidden" name="aplikasi[]"></span></template>
</div>
