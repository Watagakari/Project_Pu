<x-masuk judul="Akun berhasil dibuat" atas="lg:mt-[168px]">
    <span class="grid size-14 place-items-center rounded-kecil bg-ocean text-white"><x-ikon nama="check" class="size-8" /></span>
    <h1 class="mt-[26px] text-[34px] leading-10 font-bold">Akun berhasil dibuat</h1>
    <p class="mt-3 text-base leading-6 text-keterangan">Selamat datang, {{ auth()->user()->nama }}. Anda sudah masuk dan bisa langsung membuat laporan.</p>
    <x-tombol :href="route('user.buat')" tinggi="h-[50px]" class="mt-[54px] w-full">Buat laporan pertama</x-tombol>
    <x-tombol jenis="garis" :href="route('user.laporan')" tinggi="h-[50px]" class="mt-3 w-full">Ke Laporan saya</x-tombol>
</x-masuk>
