<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Lampiran;
use App\Services\AsistenAi;
use App\Services\AsistenLaporan;
use App\Services\PengenalAplikasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatController extends Controller
{
    public function __construct(private AsistenLaporan $asisten, private PengenalAplikasi $pengenal) {}

    public function tampil(AsistenAi $ai): View
    {
        return view('user.buat', [
            'pakaiAi' => $ai->aktif(),
            'aplikasi' => $this->pengenal->aktif()->map(fn ($a) => ['nama' => $a->aplikasi, 'kepanjangan' => $a->kepanjangan])->all(),
        ]);
    }

    public function mulai(Request $request): JsonResponse
    {
        return $this->keadaan($this->asisten->buka($request->user(), $request->boolean('baru')));
    }

    public function pesan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'percakapan' => ['required', 'string'],
            'pesan' => ['required_without:lampiran', 'nullable', 'string', 'max:2000'],
            'lampiran' => ['nullable', ...Lampiran::ATURAN],
        ], ['lampiran.max' => 'Lampiran lebih dari 5 MB.', 'lampiran.mimes' => 'Lampiran harus JPG, PNG, atau PDF.', 'pesan.max' => 'Pesan maksimal 2.000 karakter.']);

        $c = $this->milik($request, $data['percakapan']);
        abort_if($c->id_keluhan !== null, 409, 'Laporan ini sudah terkirim. Tekan Mulai ulang untuk membuat laporan lain.');
        abort_if($request->hasFile('lampiran') && $c->lampiran()->count() >= 5, 422, 'Maksimal 5 lampiran untuk satu laporan.');

        $lampiran = $request->hasFile('lampiran')
            ? Lampiran::simpan($request->file('lampiran'), $request->user(), ['conversation_id' => $c->id])
            : null;
        $this->asisten->terima($c, trim((string) ($data['pesan'] ?? '')), $lampiran);

        return $this->keadaan($c);
    }

    public function kirim(Request $request): JsonResponse
    {
        $c = $this->milik($request, (string) $request->input('percakapan'));
        $this->asisten->kirim($c, $request->user());

        return $this->keadaan($c);
    }

    private function milik(Request $request, string $sesi): Conversation
    {
        return Conversation::where('id_user', $request->user()->id_user)->where('session_id', $sesi)->firstOrFail();
    }

    private function keadaan(Conversation $c): JsonResponse
    {
        $c->refresh();

        return response()->json([
            'percakapan' => $c->session_id,
            'tahap' => $c->isian('tahap'),
            'isi' => [
                'pelapor' => $c->user->nama,
                'aplikasi' => $this->pengenal->aktif()->firstWhere('id_aplikasi', $c->isian('id_aplikasi'))?->aplikasi,
                'permasalahan' => $c->isian('permasalahan'),
            ],
            'pesan' => $c->messages->map(fn ($m) => ['id' => $m->id, 'role' => $m->role, 'teks' => $m->content, ...($m->metadata ?? [])]),
        ]);
    }
}
