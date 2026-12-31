@php use App\Enums\StatusLaporan; $sebelum = 'menunggu'; @endphp
<x-aplikasi :judul="'Laporan '.$l->nomor" aktif="laporan">
    <x-judul :teks="'Laporan '.$l->nomor" tinggi="lg:h-[63px]" />
    <a href="{{ route('user.laporan') }}" class="mb-[23px] inline-flex items-center gap-2 leading-[18px] font-semibold text-ocean hover:underline"><x-ikon nama="arrow-left" class="size-[18px]" />Kembali ke daftar</a>
    <div class="grid gap-6 lg:grid-cols-[420px_1fr]">
        <x-rincian-laporan :l="$l" />
        <section class="panel p-6 pt-[18px] lg:min-h-[560px]">
            <h2 class="text-lg leading-[21px] font-semibold">Tanggapan</h2>
            @foreach ($l->daftarTanggapan as $t)
                <article class="flex gap-4 border-b border-garis py-6">
                    <x-foto :user="$t->pic" />
                    <div class="min-w-0 flex-1">
                        <x-kepala-tanggapan :t="$t" :sebelum="$sebelum" />
                        <p class="mt-3 leading-[22px] break-words whitespace-pre-line">{{ $t->isi }}</p>
                        <x-lampiran :daftar="$t->lampiran" class="mt-3" />
                    </div>
                </article>
                @php $sebelum = $t->status->kunci(); @endphp
            @endforeach
            <p class="mt-7 leading-[22px] text-keterangan">
                @if ($l->daftarTanggapan->isEmpty()) Belum ada tanggapan. PIC {{ $l->aplikasi->aplikasi }} akan menanggapi di sini.
                @elseif (in_array($l->status, [StatusLaporan::Selesai, StatusLaporan::Ditolak], true)) Laporan ini sudah ditutup. Jika kendala muncul lagi, sampaikan lewat laporan baru.
                @else Anda akan melihat tanggapan berikutnya di sini. Jika ada kendala lain, sampaikan lewat laporan baru. @endif
            </p>
        </section>
    </div>
</x-aplikasi>
