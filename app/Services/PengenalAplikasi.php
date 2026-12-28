<?php

namespace App\Services;

use App\Models\Aplikasi;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Mencocokkan tulisan pengguna dengan daftar aplikasi aktif, termasuk nama lainnya. */
class PengenalAplikasi
{
    private const UMUM = ['aplikasi', 'sistem', 'informasi', 'data', 'saya', 'yang', 'tidak', 'bisa', 'dengan', 'untuk', 'marga', 'bina', 'jalan'];

    /** @var Collection<int, Aplikasi>|null */
    private ?Collection $aktif = null;

    /** @return Collection<int, Aplikasi> */
    public function aktif(): Collection
    {
        return $this->aktif ??= Aplikasi::aktif()->orderBy('id_aplikasi')->get();
    }

    public function cari(string $teks): ?Aplikasi
    {
        $teks = Str::lower($teks);

        // Nama terpanjang dulu, supaya "BIMA" tidak terbaca sebagai "BIM".
        return $this->aktif()
            ->flatMap(fn (Aplikasi $a) => collect($this->sebutan($a))->map(fn ($s) => [$s, $a]))
            ->sortByDesc(fn ($p) => strlen($p[0]))
            ->first(function ($p) use ($teks) {
                // "E-Monitoring", "e monitoring", dan "emonitoring" dianggap sama.
                $pola = preg_replace('/[^a-z0-9]+/', '[^a-z0-9]?', $p[0]);

                return preg_match("/(?<![a-z0-9]){$pola}(?![a-z0-9])/", $teks) === 1;
            })[1] ?? null;
    }

    /** @return list<string> Nama aplikasi terdekat, paling mirip lebih dulu. */
    public function mirip(string $teks, int $batas = 3): array
    {
        $kata = array_filter(
            preg_split('/[^a-z0-9]+/', Str::lower($teks)),
            fn ($k) => strlen($k) > 3 && ! in_array($k, self::UMUM, true),
        );

        return $this->aktif()
            ->map(function (Aplikasi $a) use ($kata) {
                $target = preg_split('/[^a-z0-9]+/', Str::lower("{$a->aplikasi} {$a->kepanjangan} {$a->nama_lain}"));
                $nilai = 0;
                foreach ($kata as $k) {
                    foreach ($target as $t) {
                        if (strlen($t) < 3) {
                            continue;
                        }
                        similar_text($k, $t, $persen);
                        $nilai = max($nilai, str_starts_with($t, substr($k, 0, 5)) ? max($persen, 85) : $persen);
                    }
                }

                return ['nama' => $a->aplikasi, 'nilai' => $nilai];
            })
            ->filter(fn ($x) => $x['nilai'] >= 75)
            ->sortByDesc('nilai')->take($batas)->pluck('nama')->values()->all();
    }

    /** @return list<string> Lima aplikasi yang paling sering dilaporkan 90 hari terakhir. */
    public function sering(): array
    {
        return Aplikasi::aktif()
            ->withCount(['keluhan' => fn ($q) => $q->where('tanggal_keluhan', '>=', now()->subDays(90))])
            ->orderByDesc('keluhan_count')->orderBy('id_aplikasi')->limit(5)->pluck('aplikasi')->all();
    }

    /** @return list<string> */
    private function sebutan(Aplikasi $a): array
    {
        $semua = [$a->aplikasi, ...explode(',', (string) $a->nama_lain)];

        return array_values(array_filter(array_map(fn ($s) => Str::lower(trim($s)), $semua), fn ($s) => preg_match('/[a-z0-9]/', $s)));
    }
}
