@php
    $peran = old('peran', request('peran'));
    $peran = in_array($peran, ['user', 'pic', 'admin'], true) ? $peran : 'user';
@endphp
<x-masuk judul="Masuk">
    <h1 class="text-[40px] leading-[47px] font-bold">Masuk</h1>
    <p class="mt-[11px] text-base leading-[19px] text-keterangan">Laporkan kendala aplikasi dan pantau tanggapannya.</p>
    <form method="POST" class="mt-[37px]" action="{{ route('masuk') }}" data-form-masuk novalidate>
        @csrf
        <p class="mb-2 text-sm leading-4 font-semibold">Masuk sebagai</p>
        <x-peran nama="peran" :pilihan="['user' => 'User', 'pic' => 'PIC', 'admin' => 'Admin']" :terpilih="$peran" aria-label="Masuk sebagai" />
        <x-isian class="mt-6" label="Email" nama="email" tipe="email" autocomplete="username" required />
        <x-isian class="mt-[22px]" label="Kata sandi" nama="password" tipe="password" autocomplete="current-password" required />
        <div class="mt-[21px] flex items-center justify-between">
            <label class="flex items-center gap-2.5 font-medium"><input type="checkbox" name="remember" checked class="size-[18px] accent-ocean">Tetap masuk</label>
            <a href="{{ route('password.request') }}" class="font-semibold text-ocean hover:underline">Lupa sandi</a>
        </div>
        <x-tombol type="submit" tinggi="h-[50px]" class="mt-[27px] w-full">Masuk sebagai&nbsp;<span data-nama-peran class="-ml-2">User</span></x-tombol>
    </form>
    <div data-untuk="user" class="mt-7 flex items-center justify-between border-t border-garis pt-[15px]">
        <span class="text-keterangan">Belum punya akun?</span><x-tombol jenis="garis" :href="route('daftar')" class="w-[150px]">Daftar akun</x-tombol>
    </div>
    <p data-untuk="pic" hidden class="mt-[22px] leading-[22px] text-keterangan">Akun PIC dibuatkan oleh admin. Jika belum punya akun, hubungi admin Helpdesk.</p>
    <p data-untuk="admin" hidden class="mt-[22px] leading-[22px] text-keterangan">Akun Admin dibuatkan oleh admin. Jika belum punya akun, hubungi admin lain.</p>
</x-masuk>
