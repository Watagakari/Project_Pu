<?php

namespace App\Models;

use App\Enums\StatusLaporan;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Laporan keluhan. Kolom `keluhan` berisi uraian, `permasalahan` berisi judul singkat.
 */
class Keluhan extends Model
{
    protected $table = 'keluhan';

    protected $primaryKey = 'id_keluhan';

    protected $fillable = ['id_user', 'nama_pelapor', 'id_aplikasi', 'kategori', 'permasalahan', 'keluhan', 'tanggal_keluhan'];

    protected $hidden = ['guest_token_hash'];

    protected $attributes = ['status' => 'open'];

    protected $casts = [
        'status' => StatusLaporan::class,
        'tanggal_keluhan' => 'datetime',
        'tanggal_selesai' => 'datetime',
        'ditanggapi_pada' => 'datetime',
        'is_processed' => 'boolean',
    ];

    /** Nomor laporan yang dilihat pengguna, misalnya HD-0148. */
    public function getNomorAttribute(): string
    {
        return sprintf('HD-%04d', $this->id_keluhan);
    }

    public function getRouteKey(): string
    {
        return $this->nomor;
    }

    public function resolveRouteBinding($value, $field = null): ?Model
    {
        if (request()->is('api/*') && is_numeric($value)) {
            return $this->find((int) $value);
        }

        return preg_match('/^HD-(\d{1,9})$/i', $value, $m) ? $this->find((int) $m[1]) : null;
    }

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function aplikasi(): BelongsTo
    {
        return $this->belongsTo(Aplikasi::class, 'id_aplikasi');
    }

    /** Dinamai berbeda karena tabel keluhan sudah punya kolom `tanggapan`. */
    public function daftarTanggapan(): HasMany
    {
        return $this->hasMany(Tanggapan::class, 'id_keluhan')->orderBy('created_at')->orderBy('id_tanggapan');
    }

    public function diskusiPic(): HasMany
    {
        return $this->hasMany(DiskusiPic::class, 'id_keluhan')->orderBy('created_at')->orderBy('id');
    }

    /** Laporan yang boleh dilihat PIC: hanya dari aplikasi yang ditanganinya. */
    #[Scope]
    protected function untukPic(Builder $query, User $pic): void
    {
        $query->whereIn('id_aplikasi', $pic->aplikasi()->select('id_aplikasi'));
    }

    #[Scope]
    protected function cari(Builder $query, ?string $kata): void
    {
        $kata = trim((string) $kata);
        if ($kata === '') {
            return;
        }

        $query->where(function ($q) use ($kata) {
            $pola = '%'.self::lolos($kata).'%';
            $q->whereRaw("permasalahan like ? escape '!'", [$pola])
                ->orWhereRaw("nama_pelapor like ? escape '!'", [$pola])
                ->orWhereHas('aplikasi', fn ($a) => $a->whereRaw("aplikasi.aplikasi like ? escape '!'", [$pola]));
            if (preg_match('/^(?:HD-?)?0*(\d{1,9})$/i', $kata, $m)) {
                $q->orWhere('id_keluhan', (int) $m[1]);
            }
        });
    }

    /** Tanda % dan _ dari pengguna dicari apa adanya, bukan sebagai wildcard. */
    public static function lolos(string $kata): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $kata);
    }

    /** Menyamakan status dan ringkasan laporan dengan tanggapan yang ada. */
    public function selaraskan(): void
    {
        $semua = $this->daftarTanggapan()->get();
        $akhir = $semua->last();

        $this->status = $akhir?->status ?? StatusLaporan::Menunggu;
        $this->tanggapan = $akhir?->isi;
        $this->ditanggapi_pada = $semua->first()?->created_at;
        $this->is_processed = $semua->isNotEmpty();
        $tutup = in_array($this->status, [StatusLaporan::Selesai, StatusLaporan::Ditolak], true);
        $this->tanggal_selesai = $tutup ? ($this->tanggal_selesai ?? now()) : null;
        $this->save();
    }
}
