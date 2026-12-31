<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaLog extends Model
{
    protected $table = 'wa_logs';

    protected $fillable = [
        'id_keluhan', 'id_user', 'no_wa', 'arah', 'jenis', 'isi', 'status',
        'percobaan', 'message_id', 'kunci_unik',
    ];

    public function keluhan(): BelongsTo
    {
        return $this->belongsTo(Keluhan::class, 'id_keluhan');
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }
}
