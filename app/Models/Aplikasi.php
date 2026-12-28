<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Aplikasi extends Model
{
    protected $table = 'aplikasi';

    protected $primaryKey = 'id_aplikasi';

    protected $fillable = ['aplikasi', 'kepanjangan', 'nama_lain', 'id_pic_internal', 'id_pic_eksternal', 'aktif'];

    protected $attributes = ['aktif' => true];

    protected $casts = ['aktif' => 'boolean', 'id_pic_internal' => 'integer', 'id_pic_eksternal' => 'integer'];

    public function picInternal(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pic_internal');
    }

    public function picEksternal(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pic_eksternal');
    }

    public function keluhan(): HasMany
    {
        return $this->hasMany(Keluhan::class, 'id_aplikasi');
    }

    public function ditanganiOleh(User $user): bool
    {
        return $user->role === User::PIC
            && $this->{User::kolomPic($user->tipe_pic)} === $user->id_user;
    }

    #[Scope]
    protected function aktif(Builder $query): void
    {
        $query->where('aktif', true);
    }
}
