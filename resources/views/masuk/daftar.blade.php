<x-masuk judul="Daftar akun" atas="lg:mt-[42px]">
    <h1 class="text-[40px] leading-[47px] font-bold">Daftar akun</h1>
    <p class="mt-[9px] text-base leading-6 text-keterangan">Akun ini dipakai untuk melaporkan kendala dan memantau tanggapannya.</p>
    <form method="POST" class="mt-[30px] space-y-[22px]" data-form-daftar novalidate>
        @csrf
        <x-isian label="Nama lengkap" nama="nama" autocomplete="name" required />
        <x-isian label="Email" nama="email" tipe="email" autocomplete="email" required />
        <x-isian label="Kata sandi" nama="password" tipe="password" autocomplete="new-password" keterangan="Minimal 8 karakter, huruf besar, huruf kecil, dan angka." required />
        <x-isian label="Ulangi kata sandi" nama="password_confirmation" tipe="password" autocomplete="new-password" required />
        <x-tombol type="submit" tinggi="h-[50px]" class="!mt-[26px] w-full">Daftar</x-tombol>
    </form>
    <div class="mt-6 flex items-center justify-between border-t border-garis pt-[15px]">
        <span class="text-keterangan">Sudah punya akun?</span><x-tombol jenis="garis" :href="route('masuk')" class="w-[150px]">Masuk</x-tombol>
    </div>
</x-masuk>
