<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiskusiPic extends Model
{
    protected $table = 'diskusi_pic';

    protected $fillable = ['id_user', 'isi'];

    public function keluhan(): BelongsTo
    {
        return $this->belongsTo(Keluhan::class, 'id_keluhan');
    }

    public function pengirim(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }
}
