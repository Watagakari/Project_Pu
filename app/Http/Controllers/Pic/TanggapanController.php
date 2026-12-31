<?php

namespace App\Http\Controllers\Pic;

use App\Enums\StatusLaporan;
use App\Http\Controllers\Controller;
use App\Jobs\KirimInfoStatusTiket;
use App\Models\Keluhan;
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

        $tanggapan = DB::transaction(function () use ($request, $keluhan, $data): Tanggapan {
            $terkunci = Keluhan::lockForUpdate()->findOrFail($keluhan->id_keluhan);
            $tanggapan = $terkunci->daftarTanggapan()->create(['id_user' => $request->user()->id_user, ...$data]);
            $terkunci->selaraskan();

            return $tanggapan;
        });
        KirimInfoStatusTiket::dispatch($tanggapan->id_tanggapan)->afterCommit();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Tanggapan terkirim.', 'response' => [
                'id' => $tanggapan->id_tanggapan,
                'status' => $tanggapan->status->kunci(),
                'body' => $tanggapan->isi,
            ]], 201);
        }

        return $this->selesai($request, 'Tanggapan terkirim.', route('pic.detail', $keluhan));
    }

    public function update(Request $request, Tanggapan $tanggapan): JsonResponse|RedirectResponse
    {
        $this->authorize('ubah', $tanggapan);
        $data = $this->periksa($request);

        $statusBerubah = false;
        DB::transaction(function () use ($tanggapan, $data, &$statusBerubah) {
            $statusBerubah = $tanggapan->status !== $data['status'];
            $tanggapan->fill($data);
            if ($tanggapan->isDirty()) {
                $tanggapan->fill(['diubah_pada' => now()])->save();
                Keluhan::lockForUpdate()->findOrFail($tanggapan->id_keluhan)->selaraskan();
            }
        });
        if ($statusBerubah) {
            KirimInfoStatusTiket::dispatch($tanggapan->id_tanggapan)->afterCommit();
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Perubahan disimpan.', 'response' => [
                'id' => $tanggapan->id_tanggapan,
                'status' => $tanggapan->status->kunci(),
                'body' => $tanggapan->isi,
            ]]);
        }

        return $this->selesai($request, 'Perubahan disimpan.', route('pic.detail', $tanggapan->keluhan));
    }

    public function destroy(Request $request, Tanggapan $tanggapan): JsonResponse|RedirectResponse
    {
        $this->authorize('ubah', $tanggapan);
        $keluhan = $tanggapan->keluhan;

        DB::transaction(function () use ($tanggapan, $keluhan) {
            $tanggapan->delete();
            $keluhan->selaraskan();
        });

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Tanggapan dihapus.']);
        }

        return $this->selesai($request, 'Tanggapan dihapus.', route('pic.detail', $keluhan));
    }

    private function periksa(Request $request): array
    {
        $data = $request->validate([
            'isi' => ['required', 'string', 'max:1000'],
            'status' => ['required', Rule::in(StatusLaporan::semuaKunci())],
        ], [
            'isi.required' => $request->input('status') === 'ditolak' ? 'Alasan wajib diisi jika laporan ditolak.' : 'Tanggapan wajib diisi.',
        ]);

        return ['isi' => $data['isi'], 'status' => StatusLaporan::dariKunci($data['status'])];
    }
}
