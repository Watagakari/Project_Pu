<x-masuk judul="Buat sandi baru">
    <h1 class="text-[40px] leading-[47px] font-bold">Buat sandi baru</h1>
    <p class="mt-[11px] text-base leading-6 text-keterangan">Untuk akun {{ $email }}.</p>
    <form method="POST" action="{{ route('password.update') }}" class="mt-8 space-y-[22px]" data-form-daftar novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}"><input type="hidden" name="email" value="{{ $email }}">
        <x-isian label="Sandi baru" nama="password" tipe="password" autocomplete="new-password" keterangan="Minimal 8 karakter, huruf besar, huruf kecil, dan angka." required />
        <x-isian label="Ulangi sandi baru" nama="password_confirmation" tipe="password" autocomplete="new-password" required />
        <x-tombol type="submit" tinggi="h-[50px]" class="!mt-[26px] w-full">Simpan sandi</x-tombol>
    </form>
    <p class="mt-6 border-t border-garis pt-[15px]"><a href="{{ route('password.request') }}" class="font-semibold text-ocean hover:underline">Minta tautan baru</a></p>
</x-masuk>
