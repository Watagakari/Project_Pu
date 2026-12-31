<?php

namespace App\Http\Controllers\Pic;

use App\Enums\StatusLaporan;
use App\Http\Controllers\Controller;
use App\Models\Keluhan;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** PIC internal dan eksternal memakai halaman yang sama, masing-masing dibatasi aplikasinya. */
class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        $pic = $request->user();
        $milik = Keluhan::untukPic($pic);

        return view('pic.laporan', [
            'aplikasi' => $pic->aplikasi()->orderBy('aplikasi')->pluck('aplikasi'),
            'jumlah' => $milik->clone()->toBase()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'laporan' => $milik->clone()->with('aplikasi')
                ->when(StatusLaporan::dariKunci($this->teks($request, 'status')), fn ($q, $s) => $q->where('status', $s))
                ->cari($this->teks($request, 'cari'))
                ->orderByDesc('tanggal_keluhan')->orderByDesc('id_keluhan')
                ->paginate(10)->withQueryString(),
        ]);
    }

    public function show(Keluhan $keluhan): View
    {
        $this->authorize('view', $keluhan);

        return view('pic.detail', ['l' => $keluhan->load(['aplikasi.picInternal', 'aplikasi.picEksternal', 'daftarTanggapan.pic', 'daftarTanggapan.lampiran', 'lampiran'])]);
    }
}
