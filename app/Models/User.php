<?php

namespace App\Models;

use App\Notifications\TautanSandi;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * role, tipe_pic, dan aktif sengaja tidak fillable supaya tidak bisa diubah lewat formulir biasa.
 */
#[Fillable(['nama', 'email', 'no_wa', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const PELAPOR = 1;

    public const PIC = 2;

    public const ADMIN = 3;

    /** Nama peran di URL dan formulir. */
    public const PERAN = ['user' => self::PELAPOR, 'pic' => self::PIC, 'admin' => self::ADMIN];

    protected $table = 'user';

    protected $primaryKey = 'id_user';

    protected $attributes = ['role' => self::PELAPOR, 'aktif' => true];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'role' => 'integer', 'aktif' => 'boolean'];
    }

    public function peran(): string
    {
        return array_search($this->role, self::PERAN, true);
    }

    public function labelPeran(): string
    {
        return match ($this->role) {
            self::PIC => 'PIC '.$this->tipe_pic,
            self::ADMIN => 'Admin',
            default => 'User',
        };
    }

    /** Halaman pertama setelah masuk. */
    public function rutePertama(): string
    {
        return route(match ($this->role) {
            self::PIC => 'pic.laporan',
            self::ADMIN => 'admin.bulanan',
            default => 'user.laporan',
        });
    }

    /** Kolom di tabel aplikasi yang menunjuk ke PIC ini. */
    public static function kolomPic(?string $tipe): string
    {
        return $tipe === 'eksternal' ? 'id_pic_eksternal' : 'id_pic_internal';
    }

    /** Aplikasi yang ditangani PIC ini, baik internal maupun eksternal. */
    public function aplikasi(): HasMany
    {
        return $this->hasMany(Aplikasi::class, self::kolomPic($this->tipe_pic));
    }

    public function keluhan(): HasMany
    {
        return $this->hasMany(Keluhan::class, 'id_user');
    }

    #[Scope]
    protected function picAktif(Builder $query, ?string $tipe = null): void
    {
        $query->where('role', self::PIC)->where('aktif', true)
            ->when($tipe, fn ($q) => $q->where('tipe_pic', $tipe))->orderBy('nama');
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new TautanSandi($token));
    }
}
