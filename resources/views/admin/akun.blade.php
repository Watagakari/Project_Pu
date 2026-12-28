@php
    use App\Models\User;
    $ditangani = fn (User $u) => $u->role === User::PIC ? $aplikasi->where(User::kolomPic($u->tipe_pic), $u->id_user) : collect();
@endphp
<x-aplikasi judul="Kelola akun" aktif="akun">
    <x-judul teks="Kelola akun"><x-tombol ikon="plus" data-buka="akun-laci" :data-url="route('admin.akun.store')">Tambah akun</x-tombol></x-judul>
    <x-saring nama="peran" cari="Cari nama atau email" :pilihan="collect(['' => 'Semua', 'user' => 'User', 'pic' => 'PIC', 'admin' => 'Admin', 'nonaktif' => 'Nonaktif'])->map(fn ($t, $k) => [$t, $jumlah[$k]])->all()" />
    <div class="overflow-x-auto border border-garis"><table class="tabel min-w-[1040px] table-fixed">
        <colgroup><col class="w-[220px]"><col class="w-[285px]"><col class="w-[125px]"><col class="w-[245px]"><col class="w-[120px]"><col></colgroup>
        <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Aplikasi yang ditangani</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr></thead>
        <tbody>@foreach ($akun as $a)
            @php
                $apl = $ditangani($a);
                $isi = ['nama' => $a->nama, 'email' => $a->email, 'peran' => $a->peran(), 'tipe_pic' => $a->tipe_pic ?? 'internal', 'id' => $a->id_user, 'aktif' => $a->aktif,
                    'aplikasi' => $apl->pluck('id_aplikasi')->values(), 'sendiri' => $a->is(auth()->user()), 'urlSandi' => route('admin.akun.sandi', $a), 'urlStatus' => route('admin.akun.status', $a)];
            @endphp
            <tr><td class="font-semibold break-words">{{ $a->nama }}</td><td class="break-words">{{ $a->email }}</td><td>{{ $a->labelPeran() }}</td><td class="py-2">{{ $apl->pluck('aplikasi')->join(', ') ?: '-' }}</td><td>{{ $a->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                <td class="text-right"><x-tombol jenis="garis" tinggi="h-10" class="w-20" data-buka="akun-laci" :data-url="route('admin.akun.update', $a)" :data-isi="json_encode($isi)" :aria-label="'Ubah '.$a->nama">Ubah</x-tombol></td></tr>
        @endforeach</tbody>
    </table></div>
    <x-halaman benda="akun" :data="$akun" />
    <x-laci id="akun-laci" judul="Tambah akun" simpan="Simpan akun">
        <p data-saat="tambah" class="-mt-[15px] !mb-[37px] text-keterangan">Khusus PIC dan Admin. User mendaftar sendiri dari halaman awal.</p>
        <div data-peran-akun class="space-y-[22px]">
            <div><p class="mb-2 text-sm leading-4 font-semibold">Peran</p><x-peran nama="peran" :pilihan="['pic' => 'PIC', 'admin' => 'Admin']" terpilih="pic" aria-label="Peran" /></div>
            <div data-hanya-pic><p class="mb-2 text-sm leading-4 font-semibold">Jenis PIC</p><x-peran nama="tipe_pic" :pilihan="['internal' => 'Internal', 'eksternal' => 'Eksternal']" terpilih="internal" aria-label="Jenis PIC" /><p class="mt-[7px] text-sm text-keterangan">Eksternal untuk developer aplikasi.</p></div>
        </div>
        <x-isian label="Nama" nama="nama" required />
        <x-isian label="Email" nama="email" tipe="email" required />
        <x-pilih-aplikasi id="akun-aplikasi" :aplikasi="$aplikasi" />
        <p data-saat="tambah" class="!mt-10 text-keterangan">Tautan untuk membuat sandi akan dikirim ke email di atas.</p>
        <div data-saat="ubah" class="!mt-[30px] flex justify-between gap-4 border-t border-garis pt-5"><div><h3 class="text-base font-semibold">Sandi</h3><p class="mt-2 max-w-[250px] leading-[22px] text-keterangan">Kirim tautan untuk membuat sandi baru ke email pemilik akun.</p></div><x-tombol jenis="garis" class="mt-3 w-[158px]" data-aksi="sandi">Atur ulang sandi</x-tombol></div>
        <div data-saat="ubah" class="!mt-7 border-t border-garis pt-5">
            <div class="flex justify-between gap-4"><div><h3 class="text-base font-semibold" data-judul-status>Nonaktifkan akun</h3><p class="mt-2 max-w-[250px] leading-[22px] text-keterangan" data-ket-status></p></div><x-tombol jenis="garis" class="mt-3 w-[158px]" data-aksi="status">Nonaktifkan</x-tombol></div>
            <div data-isian data-blok-pengganti hidden class="mt-4"><label for="pengganti" class="mb-2 block text-sm leading-4 font-semibold">PIC pengganti</label><div class="relative">
                <select id="pengganti" class="kotak-isian appearance-none"><option value="">Pilih PIC</option>@foreach ($pic as $p)<option value="{{ $p->id_user }}" data-tipe="{{ $p->tipe_pic }}">{{ $p->nama }}</option>@endforeach</select><x-ikon nama="chevron-down" class="pointer-events-none absolute top-[13px] right-3.5" /></div><x-pesan-salah /></div>
        </div>
    </x-laci>
</x-aplikasi>
