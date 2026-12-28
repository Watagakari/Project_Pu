<?php

namespace App\Policies;

use App\Models\Lampiran;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class LampiranPolicy
{
    public function view(User $user, Lampiran $lampiran): Response
    {
        $boleh = $lampiran->keluhan
            ? $user->can('view', $lampiran->keluhan)
            : $lampiran->id_user === $user->id_user;

        return $boleh ? Response::allow() : Response::denyAsNotFound();
    }
}
