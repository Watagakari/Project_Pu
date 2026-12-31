<?php

namespace App\Models;

use App\Enums\StatusLaporan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tanggapan extends Model
{
    protected $table = 'tanggapan';

    protected $primaryKey = 'id_tanggapan';

    protected $fillable = ['id_user', 'isi', 'status', 'diubah_pada'];

    protected $casts = ['status' => StatusLaporan::class, 'diubah_pada' => 'datetime'];

    public function keluhan(): BelongsTo
    {
        return $this->belongsTo(Keluhan::class, 'id_keluhan');
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function lampiran(): HasMany
    {
        return $this->hasMany(Lampiran::class, 'id_tanggapan');
    }
}
