@php $akun = auth()->user(); @endphp
<x-aplikasi judul="Profil" aktif="profil">
    <x-judul teks="Profil" />
    <div class="grid gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('profil.diri') }}" enctype="multipart/form-data" class="panel flex flex-col p-6 pt-[18px] lg:min-h-[600px]" data-ajax novalidate>
            @csrf
            <input type="hidden" name="hapus_foto" value="0">
            <h2 class="text-lg leading-[21px] font-semibold">Data diri</h2>
            <div class="mt-[25px] flex flex-wrap items-center gap-6" data-foto data-isian data-inisial="{{ collect(preg_split('/\s+/', trim($akun->nama)))->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('') }}">
                <span class="relative"><x-foto :user="$akun" class="size-28 text-[43px] !font-bold" /><img alt="Foto profil baru" hidden class="absolute inset-0 size-28 rounded-full object-cover"></span>
                <div>
                    <div class="flex flex-wrap items-center gap-6">
                        <label class="inline-flex h-11 items-center gap-2 rounded-kecil border border-ocean bg-white px-[18px] font-semibold text-ocean hover:bg-latar has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-sky"><x-ikon nama="camera" />Ganti foto<input type="file" name="foto" accept="image/jpeg,image/png" class="sr-only"></label>
                        <x-tombol jenis="teks" ikon="trash-2" data-hapus-foto :hidden="! $akun->foto">Hapus foto</x-tombol>
                    </div>
                    <p class="mt-3.5 text-sm text-keterangan">JPG atau PNG, maksimal 2 MB</p><x-pesan-salah />
                </div>
            </div>
            <div class="mt-[30px] flex-1 space-y-[22px]">
                <x-isian label="Nama" nama="nama" :nilai="$akun->nama" autocomplete="name" required />
                <x-isian label="Email" nama="email_akun" :nilai="$akun->email" terkunci />
                <x-isian label="Peran" nama="peran_akun" :nilai="$akun->role === \App\Models\User::PIC && $akun->aplikasi->isNotEmpty() ? $akun->labelPeran().': '.$akun->aplikasi->pluck('aplikasi')->join(', ', ' dan ') : $akun->labelPeran()" terkunci />
            </div>
            <x-tombol type="submit" tinggi="h-12" class="mt-8 self-start">Simpan data diri</x-tombol>
        </form>
        <form method="POST" action="{{ route('profil.sandi') }}" class="panel flex flex-col p-6 pt-[18px] lg:min-h-[600px]" data-ganti-sandi data-ajax novalidate>
            @csrf
            <h2 class="text-lg leading-[21px] font-semibold">Ganti sandi</h2>
            <div class="mt-[23px] flex-1">
                <x-isian label="Sandi sekarang" nama="sandi_sekarang" tipe="password" autocomplete="current-password" />
                <x-isian class="mt-[22px]" label="Sandi baru" nama="sandi_baru" tipe="password" autocomplete="new-password" />
                <ul class="mt-[21px] space-y-2.5 text-keterangan">
                    @foreach (['panjang' => 'Minimal 8 karakter', 'huruf' => 'Ada huruf besar dan huruf kecil', 'angka' => 'Ada angka'] as $k => $t)
                        <li data-syarat="{{ $k }}" class="group flex items-center gap-2 data-terpenuhi:text-midnight"><x-ikon nama="check" class="size-[18px] opacity-25 group-data-terpenuhi:text-ocean group-data-terpenuhi:opacity-100" />{{ $t }}</li>
                    @endforeach
                </ul>
                <x-isian class="mt-[31px]" label="Ulangi sandi baru" nama="sandi_baru_confirmation" tipe="password" autocomplete="new-password" />
            </div>
            <x-tombol type="submit" tinggi="h-12" class="mt-8 self-start" disabled>Ganti sandi</x-tombol>
        </form>
    </div>
</x-aplikasi>
