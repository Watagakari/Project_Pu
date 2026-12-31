<?php

namespace App\Services;

use App\Models\Aplikasi;
use App\Models\Conversation;
use App\Models\Keluhan;
use App\Models\Lampiran;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Alur "Buat laporan lewat chat AI".
 * Tahap: aplikasi → kendala → lanjut → periksa → terkirim.
 */
class AsistenLaporan
{
    public function __construct(private PengenalAplikasi $pengenal, private AsistenAi $ai) {}

    /** Melanjutkan percakapan yang belum terkirim dalam 24 jam terakhir, atau memulai yang baru. */
    public function buka(User $user, bool $baru = false): Conversation
    {
        $lama = Conversation::where('id_user', $user->id_user)->whereNull('id_keluhan');

        if ($baru) {
            $lama->get()->each(fn ($c) => self::buang($c));
        } elseif ($ada = $lama->where('updated_at', '>=', now()->subDay())->latest('updated_at')->first()) {
            return $ada;
        }

        $percakapan = Conversation::create([
            'id_user' => $user->id_user,
            'session_id' => (string) Str::uuid(),
            'data' => ['tahap' => 'aplikasi'],
        ]);
        $jam = now()->hour;
        $waktu = match (true) {
            $jam < 11 => 'pagi', $jam < 15 => 'siang', $jam < 18 => 'sore', default => 'malam',
        };
        $this->tulis($percakapan, "Selamat {$waktu}, {$user->nama}. Aplikasi apa yang mengalami kendala? Tulis namanya atau pilih yang sering dilaporkan.", [
            'pilihan' => $this->pengenal->sering(), 'semua' => true,
        ]);

        return $percakapan;
    }

    public function terima(Conversation $percakapan, string $teks, ?Lampiran $lampiran = null): void
    {
        $percakapan->messages()->create([
            'role' => 'user',
            'content' => $teks,
            'metadata' => $lampiran ? ['lampiran' => ['id' => $lampiran->id_lampiran, 'nama' => $lampiran->nama]] : null,
        ]);

        if ($this->ai->aktif()) {
            try {
                $this->denganAi($percakapan);

                return;
            } catch (Throwable $e) {
                // AI gangguan: percakapan tetap berjalan dengan pertanyaan terstruktur.
                report($e);
            }
        }

        $this->tanpaAi($percakapan, $teks, $lampiran !== null);
    }

    /** Hanya dipanggil saat pengguna menekan "Kirim laporan". */
    public function kirim(Conversation $percakapan, User $user): Keluhan
    {
        return DB::transaction(function () use ($percakapan, $user) {
            // Dikunci supaya klik ganda tidak membuat dua laporan.
            $c = Conversation::lockForUpdate()->findOrFail($percakapan->id);
            if ($c->id_keluhan) {
                return Keluhan::findOrFail($c->id_keluhan);
            }

            $aplikasi = Aplikasi::aktif()->find($c->isian('id_aplikasi'));
            if ($c->isian('tahap') !== 'periksa' || ! $aplikasi || ! $c->isian('permasalahan') || ! $c->isian('uraian')) {
                throw ValidationException::withMessages(['pesan' => 'Isi laporan belum lengkap.']);
            }

            $keluhan = Keluhan::create([
                'id_user' => $user->id_user,
                'nama_pelapor' => $user->nama,
                'id_aplikasi' => $aplikasi->id_aplikasi,
                'permasalahan' => $c->isian('permasalahan'),
                'keluhan' => $c->isian('uraian'),
                'tanggal_keluhan' => now(),
            ]);
            $c->lampiran()->update(['id_keluhan' => $keluhan->id_keluhan]);
            $c->forceFill(['id_keluhan' => $keluhan->id_keluhan, 'title' => $keluhan->permasalahan])->save();
            $c->isi(['tahap' => 'terkirim']);

            $c->messages()->create(['role' => 'user', 'content' => 'Kirim laporan']);
            $this->tulis($c, "Laporan terkirim dan sudah masuk ke PIC {$aplikasi->aplikasi}. Tanggapannya dapat Anda pantau di Laporan saya.", [
                'kartu' => 'terkirim',
                'isi' => [
                    'nomor' => $keluhan->nomor, 'pelapor' => $user->nama, 'aplikasi' => $aplikasi->aplikasi,
                    'permasalahan' => $keluhan->permasalahan, 'pic' => $aplikasi->picInternal?->nama ?? 'Belum ditentukan',
                    'url' => route('user.detail', $keluhan),
                ],
            ]);

            return $keluhan;
        });
    }

    /** Menghapus percakapan yang tidak jadi dikirim beserta berkasnya. */
    public static function buang(Conversation $percakapan): void
    {
        $percakapan->lampiran()->whereNull('id_keluhan')->get()->each->buang();
        $percakapan->delete();
    }

    private function denganAi(Conversation $c): void
    {
        $h = $this->ai->olah($c);
        $c->isi(array_filter([
            'id_aplikasi' => $h['id_aplikasi'], 'permasalahan' => $h['permasalahan'], 'uraian' => $h['uraian'],
        ], fn ($v) => $v !== null));

        $terisi = $c->isian('id_aplikasi') && $c->isian('permasalahan') && $c->isian('uraian');
        if ($h['lengkap'] && $terisi) {
            $this->periksa($c);

            return;
        }

        $c->isi(['tahap' => match (true) {
            ! $c->isian('id_aplikasi') => 'aplikasi',
            ! $terisi => 'kendala',
            default => 'lanjut',
        }]);
        $this->tulis($c, $h['balasan'], ['pilihan' => $h['pilihan'], 'semua' => ! $c->isian('id_aplikasi')]);
    }

    private function tanpaAi(Conversation $c, string $teks, bool $adaBerkas): void
    {
        $jumlahKata = count(preg_split('/\s+/', trim($teks), -1, PREG_SPLIT_NO_EMPTY));

        switch ($c->isian('tahap')) {
            case 'aplikasi':
                $aplikasi = $this->pengenal->cari($teks);
                if (! $aplikasi) {
                    $this->tulis($c, 'Saya belum menemukan aplikasi dengan nama itu. Apakah yang Anda maksud salah satu dari ini?', [
                        'pilihan' => $this->pengenal->mirip($teks) ?: $this->pengenal->sering(), 'semua' => true,
                    ]);

                    return;
                }
                $c->isi(['id_aplikasi' => $aplikasi->id_aplikasi, 'tahap' => 'kendala']);
                $this->tulis($c, "Baik, {$aplikasi->aplikasi}. Apa yang terjadi? Mohon jelaskan kendalanya.");

                return;

            case 'kendala':
                if ($jumlahKata < 3) {
                    $this->tulis($c, ($adaBerkas ? 'Lampirannya sudah masuk. ' : '').'Mohon ceritakan sedikit lebih lengkap, misalnya apa yang Anda lakukan dan pesan apa yang muncul.');

                    return;
                }
                $c->isi(['permasalahan' => $this->judul($teks), 'uraian' => $teks, 'tahap' => 'lanjut']);
                $this->tulis($c, 'Terima kasih'.($adaBerkas ? ', lampirannya sudah masuk' : '').'. Apakah Anda sudah mencoba di komputer lain?', [
                    'pilihan' => ['Sudah, sama saja', 'Belum', 'Lewati'],
                ]);

                return;

            case 'lanjut':
                if ($teks !== '' && Str::lower($teks) !== 'lewati') {
                    $c->isi(['uraian' => rtrim($c->isian('uraian'), " .\n").'. Dicoba di komputer lain: '.rtrim(Str::lcfirst($teks), '.').'.']);
                }
                $this->periksa($c);

                return;

            default: // periksa: pengguna memperbaiki isian
                $aplikasi = $jumlahKata <= 5 ? $this->pengenal->cari($teks) : null;
                if ($aplikasi) {
                    $c->isi(['id_aplikasi' => $aplikasi->id_aplikasi]);
                } elseif ($jumlahKata >= 3) {
                    $c->isi(['permasalahan' => $this->judul($teks), 'uraian' => $teks]);
                } elseif ($teks !== '') {
                    $this->tulis($c, 'Tulis nama aplikasi yang benar, atau jelaskan ulang kendalanya dalam satu kalimat.');

                    return;
                }
                $this->periksa($c);
        }
    }

    private function periksa(Conversation $c): void
    {
        $c->isi(['tahap' => 'periksa']);
        $this->tulis($c, 'Laporan sudah lengkap. Silakan periksa. Laporan baru terkirim setelah Anda menekan Kirim laporan.', [
            'kartu' => 'periksa',
            'isi' => [
                'pelapor' => $c->user->nama,
                'aplikasi' => $this->pengenal->aktif()->firstWhere('id_aplikasi', $c->isian('id_aplikasi'))?->aplikasi,
                'permasalahan' => $c->isian('permasalahan'),
                'uraian' => $c->isian('uraian'),
            ],
        ]);
    }

    private function tulis(Conversation $c, string $teks, array $metadata = []): Message
    {
        return $c->messages()->create(['role' => 'assistant', 'content' => $teks, 'metadata' => $metadata ?: null]);
    }

    private function judul(string $teks): string
    {
        $kalimat = trim(preg_split('/[.!?\n]/', trim($teks), 2)[0]) ?: trim($teks);

        return Str::ucfirst(Str::limit($kalimat, 80, '…', preserveWords: true));
    }
}
