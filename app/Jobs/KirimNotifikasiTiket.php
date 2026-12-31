<?php

namespace App\Jobs;

use App\Contracts\WhatsAppProvider;
use App\Models\Keluhan;
use App\Models\User;
use App\Models\WaLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class KirimNotifikasiTiket implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public int $idKeluhan) {}

    public function backoff(): array
    {
        return [30, 120];
    }

    public function handle(WhatsAppProvider $provider): void
    {
        $keluhan = Keluhan::with(['aplikasi.picInternal', 'aplikasi.picEksternal'])->findOrFail($this->idKeluhan);
        $semuaPic = collect([$keluhan->aplikasi->picInternal, $keluhan->aplikasi->picEksternal])
            ->filter(fn ($user) => $user instanceof User)
            ->unique('id_user');
        $penerima = $semuaPic->filter(fn (User $user) => filled($user->no_wa));

        foreach ($penerima as $pic) {
            $kunci = "ticket:{$keluhan->id_keluhan}:pic:{$pic->id_user}:ticket_baru";
            $log = WaLog::firstOrCreate(['kunci_unik' => $kunci], [
                'id_keluhan' => $keluhan->id_keluhan,
                'id_user' => $pic->id_user,
                'no_wa' => $pic->no_wa,
                'arah' => 'keluar',
                'jenis' => 'tiket_baru',
                'isi' => "{$keluhan->nomor} — {$keluhan->aplikasi->aplikasi}: {$keluhan->permasalahan}",
            ]);
            if ($log->status === 'terkirim') {
                continue;
            }

            try {
                $result = $provider->send([
                    'to' => $pic->no_wa,
                    'type' => 'ticket_created',
                    'idempotency_key' => $kunci,
                    'ticket' => [
                        'number' => $keluhan->nomor,
                        'application' => $keluhan->aplikasi->aplikasi,
                        'subject' => $keluhan->permasalahan,
                        'description' => $keluhan->keluhan,
                        'created_at' => $keluhan->tanggal_keluhan?->toIso8601String(),
                    ],
                ], $kunci);
                if (($result['success'] ?? true) !== true) {
                    throw new \RuntimeException('n8n melaporkan pengiriman WhatsApp gagal.');
                }
                $log->forceFill([
                    'status' => 'terkirim',
                    'percobaan' => $log->percobaan + 1,
                    'message_id' => $result['message_id'] ?? null,
                ])->save();
            } catch (Throwable $exception) {
                $log->forceFill(['status' => 'gagal', 'percobaan' => $log->percobaan + 1])->save();
                throw $exception;
            }
        }

        $adaPenerima = $penerima->isNotEmpty();
        $semuaTerkirim = $adaPenerima && $semuaPic->count() === $penerima->count() && WaLog::where('id_keluhan', $keluhan->id_keluhan)
            ->where('jenis', 'tiket_baru')->where('status', '!=', 'terkirim')->doesntExist();
        $keluhan->forceFill(['is_processed' => $semuaTerkirim])->save();
    }
}
