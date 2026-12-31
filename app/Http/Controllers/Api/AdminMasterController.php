<?php

namespace App\Http\Controllers\Api;

use App\Enums\StatusLaporan;
use App\Http\Controllers\Controller;
use App\Jobs\KirimInfoStatusTiket;
use App\Models\Aplikasi;
use App\Models\Keluhan;
use App\Models\Tanggapan;
use App\Models\User;
use App\Services\StatistikLaporan;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminMasterController extends Controller
{
    public function users(Request $request): JsonResponse
    {
        $role = $request->query('role');
        $users = User::query()->when(is_string($role), fn ($query) => $query->where('role', User::PERAN[$role] ?? -1))
            ->orderBy('nama')->paginate(20);

        return response()->json($users->through(fn (User $user) => [
            'id' => $user->id_user,
            'name' => $user->nama,
            'email' => $user->email,
            'phone' => $user->no_wa,
            'role' => $user->peran(),
            'pic_type' => $user->tipe_pic,
            'active' => $user->aktif,
        ]));
    }

    public function aplikasi(): JsonResponse
    {
        $applications = Aplikasi::with(['picInternal', 'picEksternal'])->orderBy('aplikasi')->paginate(20);

        return response()->json($applications->through(fn (Aplikasi $application) => [
            'id' => $application->id_aplikasi,
            'name' => $application->aplikasi,
            'full_name' => $application->kepanjangan,
            'aliases' => $application->nama_lain,
            'active' => $application->aktif,
            'internal_pic' => $application->picInternal?->only(['id_user', 'nama', 'no_wa']),
            'external_pic' => $application->picEksternal?->only(['id_user', 'nama', 'no_wa']),
        ]));
    }

    public function dashboard(Request $request, StatistikLaporan $statistik): JsonResponse
    {
        $month = $request->query('month');
        $month = is_string($month) && preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $month)
            ? $month
            : now()->format('Y-m');
        $period = CarbonImmutable::createFromFormat('!Y-m', $month);

        return response()->json([
            'month' => $month,
            'report' => $statistik->bulanan($period),
            'applications' => $statistik->perAplikasi($period),
            'pending_notifications' => Keluhan::where('is_processed', false)->with('aplikasi')
                ->orderByDesc('tanggal_keluhan')->limit(50)->get()
                ->map(fn (Keluhan $keluhan) => [
                    'id' => $keluhan->id_keluhan,
                    'number' => $keluhan->nomor,
                    'application' => $keluhan->aplikasi?->aplikasi,
                    'subject' => $keluhan->permasalahan,
                ]),
        ]);
    }

    public function updateStatus(Request $request, Keluhan $keluhan): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(StatusLaporan::semuaKunci())],
            'isi' => ['nullable', 'required_if:status,ditolak', 'string', 'max:1000'],
        ]);
        $tanggapan = DB::transaction(function () use ($request, $keluhan, $data): Tanggapan {
            $locked = Keluhan::query()->lockForUpdate()->findOrFail($keluhan->id_keluhan);
            $tanggapan = $locked->daftarTanggapan()->create([
                'id_user' => $request->user('sanctum')->id_user,
                'isi' => trim((string) ($data['isi'] ?? 'Status diubah oleh admin.')),
                'status' => StatusLaporan::dariKunci($data['status']),
            ]);
            $locked->selaraskan();

            return $tanggapan;
        });
        KirimInfoStatusTiket::dispatch($tanggapan->id_tanggapan)->afterCommit();

        return response()->json(['ticket' => ['id' => $keluhan->id_keluhan, 'status' => $data['status']]]);
    }
}
