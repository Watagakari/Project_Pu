<?php

namespace App\Services;

use App\Enums\StatusLaporan;
use App\Models\Aplikasi;
use App\Models\Keluhan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Angka untuk ketiga halaman laporan Admin, dihitung dari tanggal laporan masuk. */
class StatistikLaporan
{
    public function bulanan(CarbonImmutable $bulan): array
    {
        [$awal, $akhir] = [$bulan->startOfMonth(), $bulan->endOfMonth()];
        $rentang = fn () => Keluhan::whereBetween('tanggal_keluhan', [$awal, $akhir]);

        $status = $this->hitungStatus($rentang()->toBase()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'));
        $perHari = $rentang()->toBase()->selectRaw('substr(tanggal_keluhan, 1, 10) as hari, count(*) as n')->groupBy('hari')->pluck('n', 'hari');
        $sampai = $akhir->min(now());

        return [
            'total' => array_sum($status),
            'status' => $status,
            'harian' => collect(range(1, $awal->daysInMonth))->mapWithKeys(fn ($h) => [$h => (int) ($perHari[$awal->setDay($h)->toDateString()] ?? 0)])->all(),
            'terlama' => $rentang()->with(['aplikasi.picInternal'])
                ->whereIn('status', [StatusLaporan::Menunggu, StatusLaporan::Diproses])
                ->orderBy('tanggal_keluhan')->limit(5)->get()
                ->each(fn ($k) => $k->umur = (int) $k->tanggal_keluhan->startOfDay()->diffInDays($sampai->startOfDay())),
            'berjalan' => $bulan->isSameMonth(now()),
        ];
    }

    /** @return Collection<int, array> Semua aplikasi, terbanyak lebih dulu. Yang nonaktif tampil hanya jika ada laporannya. */
    public function perAplikasi(CarbonImmutable $bulan): Collection
    {
        $laporan = Keluhan::whereBetween('tanggal_keluhan', [$bulan->startOfMonth(), $bulan->endOfMonth()])
            ->get(['id_keluhan', 'id_aplikasi', 'status', 'tanggal_keluhan', 'ditanggapi_pada'])->groupBy('id_aplikasi');

        return Aplikasi::orderBy('id_aplikasi')->get()
            ->map(fn (Aplikasi $a) => ['nama' => $a->aplikasi, 'aktif' => $a->aktif, ...$this->ringkas($laporan[$a->id_aplikasi] ?? collect())])
            ->filter(fn ($b) => $b['aktif'] || $b['total'])
            ->sortByDesc('total')->values();
    }

    /** Menggabungkan beberapa baris perAplikasi() menjadi satu. */
    public function gabung(Collection $baris): array
    {
        $jumlahJam = $baris->sum('n_jam');

        return [
            'nama' => $baris->count().' aplikasi lain',
            'total' => $baris->sum('total'),
            'status' => collect(StatusLaporan::semuaKunci())->mapWithKeys(fn ($s) => [$s => $baris->sum("status.$s")])->all(),
            'n_jam' => $jumlahJam,
            'jam' => $jumlahJam ? $baris->sum(fn ($b) => $b['jam'] * $b['n_jam']) / $jumlahJam : null,
        ];
    }

    public function tahunan(int $tahun): array
    {
        $kini = CarbonImmutable::now();
        $berjalan = $tahun === $kini->year;
        // Pembanding memakai rentang tanggal yang sama dengan tahun berjalan.
        $batas = $berjalan ? $kini : $kini->setDate($tahun, 12, 31)->endOfDay();
        $baru = $this->perBulan($batas);
        $lama = $this->perBulan($batas->subYearNoOverflow());

        return [
            'baru' => $baru,
            'lama' => array_sum($lama) ? $lama : null,
            'berjalan' => $berjalan,
            'bulanTerhitung' => $berjalan ? $kini->month : 12,
        ];
    }

    /** @return list<string> Bulan yang bisa dipilih, terbaru dulu (format Y-m). */
    public function daftarBulan(): array
    {
        $awal = CarbonImmutable::parse(Keluhan::min('tanggal_keluhan') ?? now())->startOfMonth();
        $hasil = [];
        for ($b = CarbonImmutable::now()->startOfMonth(); $b >= $awal && count($hasil) < 60; $b = $b->subMonth()) {
            $hasil[] = $b->format('Y-m');
        }

        return $hasil;
    }

    /** @return array<int, int> bulan 1-12 => jumlah */
    private function perBulan(CarbonImmutable $sampai): array
    {
        $n = Keluhan::whereBetween('tanggal_keluhan', [$sampai->startOfYear(), $sampai])->toBase()
            ->selectRaw('substr(tanggal_keluhan, 1, 7) as bulan, count(*) as n')->groupBy('bulan')->pluck('n', 'bulan');

        return collect(range(1, 12))->mapWithKeys(fn ($b) => [$b => (int) ($n[sprintf('%d-%02d', $sampai->year, $b)] ?? 0)])->all();
    }

    private function ringkas(Collection $laporan): array
    {
        $jam = $laporan->whereNotNull('ditanggapi_pada')->map(fn ($k) => $k->tanggal_keluhan->diffInMinutes($k->ditanggapi_pada) / 60);

        return [
            'total' => $laporan->count(),
            'status' => $this->hitungStatus($laporan->countBy(fn ($k) => $k->status->value)),
            'n_jam' => $jam->count(),
            'jam' => $jam->avg(),
        ];
    }

    /** @return array<string, int> */
    private function hitungStatus(Collection $n): array
    {
        return collect(StatusLaporan::cases())->mapWithKeys(fn ($s) => [$s->kunci() => (int) ($n[$s->value] ?? 0)])->all();
    }
}
