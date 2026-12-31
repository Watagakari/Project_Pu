<?php

namespace App\Jobs;

use App\Contracts\WhatsAppProvider;
use App\Models\Tanggapan;
use App\Models\User;
use App\Models\WaLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class KirimInfoStatusTiket implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public int $idTanggapan) {}

    public function backoff(): array
    {
        return [30, 120];
    }

    public function handle(WhatsAppProvider $provider): void
    {
        $tanggapan = Tanggapan::with(['keluhan.aplikasi.picInternal', 'keluhan.aplikasi.picEksternal', 'pic'])->findOrFail($this->idTanggapan);
        $keluhan = $tanggapan->keluhan;
        $penerima = collect([$keluhan->aplikasi->picInternal, $keluhan->aplikasi->picEksternal])
            ->filter(fn ($user) => $user instanceof User && $user->id_user !== $tanggapan->id_user && filled($user->no_wa))
            ->unique('id_user');

        foreach ($penerima as $pic) {
            $kunci = "ticket:{$keluhan->id_keluhan}:response:{$tanggapan->id_tanggapan}:pic:{$pic->id_user}";
            $log = WaLog::firstOrCreate(['kunci_unik' => $kunci], [
                'id_keluhan' => $keluhan->id_keluhan,
                'id_user' => $pic->id_user,
                'no_wa' => $pic->no_wa,
                'arah' => 'keluar',
                'jenis' => 'info_status',
                'isi' => "{$keluhan->nomor} berubah menjadi {$tanggapan->status->kunci()}.",
            ]);
            if ($log->status === 'terkirim') {
                continue;
            }

            try {
                $result = $provider->send([
                    'to' => $pic->no_wa,
                    'type' => 'ticket_status_changed',
                    'idempotency_key' => $kunci,
                    'ticket' => ['number' => $keluhan->nomor, 'status' => $tanggapan->status->kunci()],
                    'response' => ['by' => $tanggapan->pic?->nama, 'body' => $tanggapan->isi],
                ], $kunci);
                if (($result['success'] ?? true) !== true) {
                    throw new \RuntimeException('n8n melaporkan pengiriman WhatsApp gagal.');
                }
                $log->forceFill(['status' => 'terkirim', 'percobaan' => $log->percobaan + 1, 'message_id' => $result['message_id'] ?? null])->save();
            } catch (Throwable $exception) {
                $log->forceFill(['status' => 'gagal', 'percobaan' => $log->percobaan + 1])->save();
                throw $exception;
            }
        }
    }
}
