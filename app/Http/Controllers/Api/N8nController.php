<?php

namespace App\Http\Controllers\Api;

use App\Enums\StatusLaporan;
use App\Http\Controllers\Controller;
use App\Jobs\KirimInfoStatusTiket;
use App\Models\Keluhan;
use App\Models\Tanggapan;
use App\Models\User;
use App\Models\WaLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class N8nController extends Controller
{
    public function open(Request $request): JsonResponse
    {
        $data = $request->validate(['no_wa' => ['required', 'string', 'max:20']]);
        $pic = User::where('no_wa', $data['no_wa'])->where('role', User::PIC)->where('aktif', true)->firstOrFail();
        $laporan = Keluhan::untukPic($pic)->whereIn('status', [StatusLaporan::Menunggu, StatusLaporan::Diproses])
            ->with('aplikasi')->orderBy('tanggal_keluhan')->get()
            ->map(fn (Keluhan $keluhan) => [
                'id' => $keluhan->id_keluhan,
                'number' => $keluhan->nomor,
                'application' => $keluhan->aplikasi->aplikasi,
                'subject' => $keluhan->permasalahan,
                'status' => $keluhan->status->kunci(),
                'created_at' => $keluhan->tanggal_keluhan,
            ]);

        return response()->json(['tickets' => $laporan]);
    }

    public function log(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_keluhan' => ['nullable', 'integer', 'exists:keluhan,id_keluhan'],
            'id_user' => ['nullable', 'integer', 'exists:user,id_user'],
            'no_wa' => ['required', 'string', 'max:20'],
            'arah' => ['required', Rule::in(['keluar', 'masuk'])],
            'jenis' => ['required', Rule::in(['tiket_baru', 'follow_up', 'balasan_pic', 'konfirmasi', 'info_status'])],
            'isi' => ['required', 'string', 'max:10000'],
            'status' => ['sometimes', Rule::in(['menunggu', 'terkirim', 'gagal', 'diterima'])],
            'message_id' => ['nullable', 'string', 'max:255'],
            'kunci_unik' => ['required_without:message_id', 'nullable', 'string', 'max:100'],
        ]);

        $messageId = $data['message_id'] ?? null;
        $kunci = $messageId ? ['message_id' => $messageId] : ['kunci_unik' => $data['kunci_unik']];
        $log = WaLog::firstOrCreate($kunci, $data);

        return response()->json(['id' => $log->id, 'status' => $log->status], $log->wasRecentlyCreated ? 201 : 200);
    }

    public function updateLog(Request $request, WaLog $waLog): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['menunggu', 'terkirim', 'gagal', 'diterima'])],
            'percobaan' => ['sometimes', 'integer', 'min:0', 'max:255'],
            'message_id' => ['nullable', 'string', 'max:255', Rule::unique('wa_logs', 'message_id')->ignore($waLog->id)],
        ]);
        $waLog->fill($data)->save();

        return response()->json(['id' => $waLog->id, 'status' => $waLog->status]);
    }

    public function tanggapi(Request $request, Keluhan $keluhan): JsonResponse
    {
        $data = $request->validate([
            'no_wa' => ['required', 'string', 'max:20'],
            'isi' => ['required', 'string', 'max:1000'],
            'status' => ['required', Rule::in(StatusLaporan::semuaKunci())],
            'message_id' => ['required', 'string', 'max:255'],
        ]);
        $pic = User::where('no_wa', $data['no_wa'])->where('role', User::PIC)->where('aktif', true)->firstOrFail();
        abort_unless($keluhan->aplikasi->ditanganiOleh($pic), 404);
        $tanggapan = DB::transaction(function () use ($keluhan, $pic, $data): Tanggapan {
            $locked = Keluhan::query()->lockForUpdate()->findOrFail($keluhan->id_keluhan);
            $tanggapan = $locked->daftarTanggapan()->firstOrCreate(['wa_message_id' => $data['message_id']], [
                'id_user' => $pic->id_user,
                'isi' => $data['isi'],
                'status' => StatusLaporan::dariKunci($data['status']),
            ]);
            if ($tanggapan->wasRecentlyCreated) {
                $locked->selaraskan();
            }

            return $tanggapan;
        });
        if ($tanggapan->wasRecentlyCreated) {
            KirimInfoStatusTiket::dispatch($tanggapan->id_tanggapan)->afterCommit();
        }

        return response()->json(['response' => ['id' => $tanggapan->id_tanggapan, 'status' => $tanggapan->status->kunci()]], $tanggapan->wasRecentlyCreated ? 201 : 200);
    }
}
