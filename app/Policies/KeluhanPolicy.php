<?php

namespace App\Policies;

use App\Models\Keluhan;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** Yang tidak berhak menerima 404, supaya keberadaan laporan orang lain tidak bocor. */
class KeluhanPolicy
{
    public function view(User $user, Keluhan $keluhan): Response
    {
        $boleh = match ($user->role) {
            User::PELAPOR => $keluhan->id_user === $user->id_user,
            User::PIC => $keluhan->aplikasi->ditanganiOleh($user),
            User::ADMIN => true,
            default => false,
        };

        return $boleh ? Response::allow() : Response::denyAsNotFound();
    }

    public function tanggapi(User $user, Keluhan $keluhan): Response
    {
        return $keluhan->aplikasi->ditanganiOleh($user) ? Response::allow() : Response::denyAsNotFound();
    }

    public function diskusikan(User $user, Keluhan $keluhan): Response
    {
        return $keluhan->aplikasi->ditanganiOleh($user) ? Response::allow() : Response::denyAsNotFound();
    }
}
