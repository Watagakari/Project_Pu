<x-masuk judul="Lupa sandi">
    <h1 class="text-[40px] leading-[47px] font-bold">Lupa sandi</h1>
    @if (session('terkirim'))
        <p class="mt-3 text-base leading-6 text-keterangan" role="status">Jika {{ session('terkirim') }} terdaftar, tautan sandi baru sudah dikirim ke email tersebut. Tautan berlaku {{ config('auth.passwords.users.expire') }} menit.</p>
        <x-tombol :href="route('masuk')" tinggi="h-[50px]" class="mt-9 w-full">Kembali ke halaman masuk</x-tombol>
    @else
        <p class="mt-[11px] text-base leading-6 text-keterangan">Tulis email akun Anda. Kami akan mengirim tautan untuk membuat sandi baru.</p>
        <form method="POST" action="{{ route('password.email') }}" class="mt-8" data-periksa novalidate>
            @csrf
            <x-isian label="Email" nama="email" tipe="email" autocomplete="username" required />
            <x-tombol type="submit" tinggi="h-[50px]" class="mt-7 w-full">Kirim tautan</x-tombol>
        </form>
        <div class="mt-7 flex items-center justify-between border-t border-garis pt-[15px]"><span class="text-keterangan">Sudah ingat?</span><x-tombol jenis="garis" :href="route('masuk')" class="w-[150px]">Masuk</x-tombol></div>
    @endif
</x-masuk>
