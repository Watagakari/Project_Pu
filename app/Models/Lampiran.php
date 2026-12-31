<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Berkas disimpan di storage privat dan hanya dibuka lewat BerkasController. */
class Lampiran extends Model
{
    public const ATURAN = ['file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'];

    protected $table = 'lampiran';

    protected $primaryKey = 'id_lampiran';

    protected $fillable = ['id_user', 'conversation_id', 'id_keluhan', 'id_tanggapan', 'nama', 'path', 'mime', 'ukuran'];

    public static function simpan(UploadedFile $berkas, User $pengunggah, array $milik): self
    {
        return self::create([
            'id_user' => $pengunggah->id_user,
            'nama' => mb_substr($berkas->getClientOriginalName(), -200),
            'path' => $berkas->store('lampiran', 'local'),
            'mime' => $berkas->getMimeType(),
            'ukuran' => $berkas->getSize(),
            ...$milik,
        ]);
    }

    public function keluhan(): BelongsTo
    {
        return $this->belongsTo(Keluhan::class, 'id_keluhan');
    }

    public function gambar(): bool
    {
        return str_starts_with($this->mime, 'image/');
    }

    /** Menghapus baris sekaligus berkasnya. */
    public function buang(): void
    {
        Storage::disk('local')->delete($this->path);
        $this->delete();
    }
}
