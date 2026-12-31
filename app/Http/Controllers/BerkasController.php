<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BerkasController extends Controller
{
    public function foto(User $user): StreamedResponse
    {
        abort_unless($user->foto && Storage::disk('local')->exists($user->foto), 404);

        return Storage::disk('local')->response($user->foto, headers: [
            'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
