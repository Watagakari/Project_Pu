<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu percakapan untuk satu laporan. `data` menyimpan tahap dan isian yang sudah terkumpul.
 */
class Conversation extends Model
{
    protected $fillable = ['id_user', 'session_id', 'title', 'data'];

    protected $casts = ['data' => 'array'];

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('id');
    }

    public function lampiran(): HasMany
    {
        return $this->hasMany(Lampiran::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function isian(string $kunci): mixed
    {
        return $this->data[$kunci] ?? null;
    }

    public function isi(array $baru): void
    {
        $this->update(['data' => [...($this->data ?? []), ...$baru]]);
    }
}
