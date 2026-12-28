@props(['judul', 'atas' => 'lg:mt-[82px]'])
<x-kerangka :judul="$judul">
    <div class="flex min-h-dvh">
        <main class="w-full shrink-0 px-6 py-10 lg:w-[600px] lg:px-24 lg:py-[84px]">
            <div class="mx-auto max-w-[408px]">
                <a href="{{ route('beranda') }}" class="flex items-center gap-3.5">
                    <x-logo />
                    <span><b class="block text-[19px] leading-[25px]">Helpdesk</b><span class="text-keterangan">Kementerian Pekerjaan Umum</span></span>
                </a>
                <div class="mt-12 {{ $atas }}">{{ $slot }}</div>
            </div>
        </main>
        <div class="hidden flex-1 bg-midnight bg-cover bg-center lg:block" style="background-image: url('{{ asset('images/jembatan-masuk.svg') }}')"></div>
    </div>
</x-kerangka>
