@props(['judul', 'isi'])
<x-kerangka :judul="$judul">
    <main class="mx-auto grid min-h-dvh max-w-[520px] content-center px-6 py-16">
        <x-logo />
        <h1 class="mt-8 text-[34px] leading-10 font-bold">{{ $judul }}</h1>
        <p class="mt-3 text-base leading-6 text-keterangan">{{ $isi }}</p>
        <div class="mt-8"><x-tombol jenis="kedua" :href="url('/')">Ke halaman awal</x-tombol></div>
    </main>
</x-kerangka>
