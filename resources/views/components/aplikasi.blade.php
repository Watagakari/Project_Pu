@props(['judul', 'aktif'])
@php
    $akun = auth()->user();
    $peran = $akun->peran();
    $menu = [
        'user' => [['laporan', 'Laporan saya', 'list', 'user.laporan'], ['buat', 'Buat laporan', 'message-square-text', 'user.buat']],
        'pic' => [['laporan', 'Laporan masuk', 'inbox', 'pic.laporan']],
        'admin' => [['akun', 'Kelola akun', 'users', 'admin.akun'], ['aplikasi', 'Kelola aplikasi', 'app-window', 'admin.aplikasi']],
    ][$peran];
    $menu[] = ['profil', 'Profil', 'user', "{$peran}.profil"];
    $jenisLaporan = ['bulanan' => 'Bulanan', 'per-aplikasi' => 'Per aplikasi', 'tahunan' => 'Tahunan'];
    $kelasMenu = fn ($nyala) => 'flex h-11 items-center gap-3 rounded-[1px] px-3.5 '.($nyala ? 'bg-ocean font-semibold [&>svg:first-child]:text-sun' : 'font-medium hover:bg-white/10');
@endphp
<x-kerangka :judul="$judul" class="!bg-latar">
    <button type="button" data-buka-menu aria-label="Buka menu" aria-expanded="false" class="fixed top-3 right-3 z-20 grid size-11 place-items-center rounded-kecil bg-midnight text-white lg:hidden"><x-ikon nama="menu" /></button>
    <aside id="menu" class="fixed inset-y-0 left-0 z-30 flex w-60 -translate-x-full flex-col bg-midnight text-white transition-transform data-buka:translate-x-0 lg:translate-x-0">
        <a href="{{ route('beranda') }}" class="flex items-center gap-3 px-6 pt-[26px]">
            <x-logo :ukuran="38" :bingkai="3" />
            <span><b class="block text-lg leading-[21px]">Helpdesk</b><span class="text-sm">Kementerian PU</span></span>
        </a>
        <nav class="mt-[42px] flex-1 space-y-1 overflow-y-auto px-3" aria-label="Menu utama">
            @if ($peran === 'admin')
                <details open class="group">
                    <summary class="{{ $kelasMenu(isset($jenisLaporan[$aktif])) }} list-none">
                        <x-ikon nama="chart-column" />Laporan
                        <x-ikon nama="list-filter" class="ml-auto size-[18px]" /><x-ikon nama="chevron-down" class="size-[18px] group-open:rotate-180" />
                    </summary>
                    <div class="mt-2 mb-2 ml-[23px] border-l border-white/20">
                        @foreach ($jenisLaporan as $kunci => $teks)
                            <a href="{{ route("admin.$kunci") }}" @if ($aktif === $kunci) aria-current="page" @endif
                                class="relative flex h-11 items-center pl-[23px] first:-mt-1 last:-mb-1 {{ $aktif === $kunci ? 'font-semibold before:absolute before:-left-0.5 before:h-[22px] before:w-[3px] before:bg-sun' : 'font-medium hover:underline' }}">{{ $teks }}</a>
                        @endforeach
                    </div>
                </details>
            @endif
            @foreach ($menu as [$kunci, $teks, $ikon, $rute])
                <a href="{{ route($rute) }}" class="{{ $kelasMenu($aktif === $kunci) }}" @if ($aktif === $kunci) aria-current="page" @endif><x-ikon :nama="$ikon" />{{ $teks }}</a>
            @endforeach
        </nav>
        <div class="flex h-[100px] items-center gap-3 border-t border-white/20 pr-4 pl-[22px]">
            <x-foto :user="$akun" />
            <span class="min-w-0 flex-1 text-sm leading-5"><b class="block truncate font-semibold">{{ $akun->nama }}</b>{{ $akun->labelPeran() }}</span>
            <form method="POST" action="{{ route('keluar') }}">@csrf<button type="submit" aria-label="Keluar" class="grid size-8 place-items-center"><x-ikon nama="log-out" /></button></form>
        </div>
    </aside>
    <main class="px-4 pt-5 pb-8 sm:px-10 lg:ml-60 lg:pt-9"><div class="mx-auto max-w-[1120px]">{{ $slot }}</div></main>
</x-kerangka>
