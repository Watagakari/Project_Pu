<?php

namespace App\Http\Controllers\Api;

use App\Enums\StatusLaporan;
use App\Http\Controllers\Controller;
use App\Models\Keluhan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KeluhanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');
        abort_if($user && ! $user->aktif, 401, 'Akun ini dinonaktifkan.');
        $guestHash = $this->guestHash($request);
        abort_unless($user || $guestHash, 401, 'Masuk atau kirim X-Guest-Token.');

        $query = $user
            ? match ($user->role) {
                User::PELAPOR => Keluhan::where('id_user', $user->id_user),
                User::PIC => Keluhan::untukPic($user),
                default => Keluhan::query(),
            }
        : Keluhan::whereNull('id_user')->where('guest_token_hash', $guestHash);
        $filters = $request->validate([
            'status' => ['nullable', 'string', Rule::in(StatusLaporan::semuaKunci())],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $status = $filters['status'] ?? null;
        $cari = $filters['search'] ?? null;

        $laporan = $query->with('aplikasi')
            ->when($status, fn (Builder $builder) => $builder->where('status', StatusLaporan::dariKunci($status)))
            ->cari(is_string($cari) ? $cari : null)
            ->orderByDesc('tanggal_keluhan')->orderByDesc('id_keluhan')->paginate(20);

        return response()->json($laporan->through(fn (Keluhan $keluhan) => $this->data($keluhan)));
    }

    public function show(Request $request, Keluhan $keluhan): JsonResponse
    {
        $user = $request->user('sanctum');
        if ($user) {
            abort_if(! $user->aktif, 401, 'Akun ini dinonaktifkan.');
            $this->authorize('view', $keluhan);
        } else {
            $guestHash = $this->guestHash($request);
            abort_unless($guestHash && $keluhan->id_user === null && hash_equals((string) $keluhan->guest_token_hash, $guestHash), 404);
        }

        return response()->json(['ticket' => $this->data($keluhan->load([
            'aplikasi', 'daftarTanggapan.pic',
        ]))]);
    }

    private function guestHash(Request $request): ?string
    {
        $token = trim((string) $request->header('X-Guest-Token'));

        return $token === '' ? null : hash('sha256', $token);
    }

    private function data(Keluhan $keluhan): array
    {
        return [
            'id' => $keluhan->id_keluhan,
            'number' => $keluhan->nomor,
            'reporter' => ['id' => $keluhan->id_user, 'name' => $keluhan->nama_pelapor],
            'application' => $keluhan->aplikasi?->aplikasi,
            'category' => $keluhan->kategori,
            'subject' => $keluhan->permasalahan,
            'description' => $keluhan->keluhan,
            'status' => $keluhan->status->kunci(),
            'created_at' => $keluhan->tanggal_keluhan,
            'responded_at' => $keluhan->ditanggapi_pada,
            'responses' => $keluhan->relationLoaded('daftarTanggapan') ? $keluhan->daftarTanggapan->map(fn ($tanggapan) => [
                'id' => $tanggapan->id_tanggapan,
                'pic' => $tanggapan->pic?->nama,
                'body' => $tanggapan->isi,
                'status' => $tanggapan->status->kunci(),
                'created_at' => $tanggapan->created_at,
            ])->values() : [],
        ];
    }
}
