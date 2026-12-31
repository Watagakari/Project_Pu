<?php

namespace App\Http\Controllers\Pic;

use App\Enums\StatusLaporan;
use App\Http\Controllers\Controller;
use App\Models\Keluhan;
use App\Models\Lampiran;
use App\Models\Tanggapan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TanggapanController extends Controller
{
    public function store(Request $request, Keluhan $keluhan): JsonResponse|RedirectResponse
    {
        $this->authorize('tanggapi', $keluhan);
        $data = $this->periksa($request);

        DB::transaction(function () use ($request, $keluhan, $data) {
            $terkunci = Keluhan::lockForUpdate()->findOrFail($keluhan->id_keluhan);
            $tanggapan = $terkunci->daftarTanggapan()->create(['id_user' => $request->user()->id_user, ...$data]);
            foreach ($request->file('lampiran', []) as $berkas) {
                Lampiran::simpan($berkas, $request->user(), ['id_keluhan' => $keluhan->id_keluhan, 'id_tanggapan' => $tanggapan->id_tanggapan]);
            }
            $terkunci->selaraskan();
        });

        return $this->selesai($request, 'Tanggapan terkirim.', route('pic.detail', $keluhan));
    }

    public function update(Request $request, Tanggapan $tanggapan): JsonResponse|RedirectResponse
    {
        $this->authorize('ubah', $tanggapan);
        $data = $this->periksa($request);

        DB::transaction(function () use ($tanggapan, $data) {
            $tanggapan->fill($data);
            if ($tanggapan->isDirty()) {
                $tanggapan->fill(['diubah_pada' => now()])->save();
                Keluhan::lockForUpdate()->findOrFail($tanggapan->id_keluhan)->selaraskan();
            }
        });

        return $this->selesai($request, 'Perubahan disimpan.', route('pic.detail', $tanggapan->keluhan));
    }

    public function destroy(Request $request, Tanggapan $tanggapan): JsonResponse|RedirectResponse
    {
        $this->authorize('ubah', $tanggapan);
        $keluhan = $tanggapan->keluhan;

        DB::transaction(function () use ($tanggapan, $keluhan) {
            $tanggapan->lampiran->each->buang();
            $tanggapan->delete();
            $keluhan->selaraskan();
        });

        return $this->selesai($request, 'Tanggapan dihapus.', route('pic.detail', $keluhan));
    }

    private function periksa(Request $request): array
    {
        $data = $request->validate([
            'isi' => ['required', 'string', 'max:1000'],
            'status' => ['required', Rule::in(StatusLaporan::semuaKunci())],
            'lampiran' => ['array', 'max:5'],
            'lampiran.*' => Lampiran::ATURAN,
        ], [
            'isi.required' => $request->input('status') === 'ditolak' ? 'Alasan wajib diisi jika laporan ditolak.' : 'Tanggapan wajib diisi.',
            'lampiran.*.max' => 'Berkas lebih dari 5 MB.',
            'lampiran.*.mimes' => 'Berkas harus JPG, PNG, atau PDF.',
        ]);

        return ['isi' => $data['isi'], 'status' => StatusLaporan::dariKunci($data['status'])];
    }
}
