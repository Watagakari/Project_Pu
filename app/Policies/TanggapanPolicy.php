<?php

namespace App\Policies;

use App\Models\Tanggapan;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TanggapanPolicy
{
    /** Hanya penulisnya, selama masih menangani aplikasi tersebut. */
    public function ubah(User $user, Tanggapan $tanggapan): Response
    {
        return $tanggapan->id_user === $user->id_user && $tanggapan->keluhan->aplikasi->ditanganiOleh($user)
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
