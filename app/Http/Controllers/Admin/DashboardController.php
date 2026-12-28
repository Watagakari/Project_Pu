<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\StatistikLaporan;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private StatistikLaporan $statistik) {}

    public function bulanan(Request $request): View
    {
        $bulan = $this->bulan($request);

        return view('admin.bulanan', [...$this->pilihan($bulan), ...$this->statistik->bulanan($bulan)]);
    }

    public function perAplikasi(Request $request): View
    {
        $bulan = $this->bulan($request);
        $semua = $this->statistik->perAplikasi($bulan);
        $ringkas = $semua->count() > 6
            ? $semua->take(5)->push($this->statistik->gabung($semua->slice(5)))
            : $semua;

        return view('admin.per-aplikasi', [
            ...$this->pilihan($bulan),
            'grafik' => $ringkas,
            'baris' => $request->boolean('semua') ? $semua : $ringkas,
            'jumlahAplikasi' => $semua->count(),
        ]);
    }

    public function tahunan(Request $request): View
    {
        $daftar = array_values(array_unique(array_map(fn ($b) => (int) substr($b, 0, 4), $this->statistik->daftarBulan())));
        $tahun = in_array((int) $this->teks($request, 'tahun'), $daftar, true) ? (int) $this->teks($request, 'tahun') : $daftar[0];

        return view('admin.tahunan', ['tahun' => $tahun, 'daftar' => $daftar, ...$this->statistik->tahunan($tahun)]);
    }

    private function bulan(Request $request): CarbonImmutable
    {
        $nilai = $this->teks($request, 'bulan');

        return CarbonImmutable::createFromFormat('!Y-m', preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $nilai) ? $nilai : now()->format('Y-m'));
    }

    private function pilihan(CarbonImmutable $bulan): array
    {
        return [
            'bulan' => $bulan,
            'daftar' => collect($this->statistik->daftarBulan())->push($bulan->format('Y-m'))->unique()->sortDesc()
                ->mapWithKeys(fn ($b) => [$b => CarbonImmutable::createFromFormat('!Y-m', $b)->translatedFormat('F Y')])->all(),
        ];
    }
}
