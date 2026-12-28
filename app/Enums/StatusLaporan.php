<?php

namespace App\Enums;

/** Nilai di database mengikuti migration awal; nama yang tampil mengikuti desain. */
enum StatusLaporan: string
{
    case Menunggu = 'open';
    case Diproses = 'proses';
    case Selesai = 'selesai';
    case Ditolak = 'ditolak';

    /** Dipakai di URL, formulir, dan komponen x-status. */
    public function kunci(): string
    {
        return strtolower($this->name);
    }

    public static function dariKunci(?string $kunci): ?self
    {
        return collect(self::cases())->first(fn (self $s) => $s->kunci() === $kunci);
    }

    /** @return list<string> */
    public static function semuaKunci(): array
    {
        return array_map(fn (self $s) => $s->kunci(), self::cases());
    }
}
