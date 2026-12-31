<?php

namespace App\Http\Controllers;

use App\Models\Lampiran;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BerkasController extends Controller
{
    public function lampiran(Lampiran $lampiran): StreamedResponse
    {
        $this->authorize('view', $lampiran);
        abort_unless(Storage::disk('local')->exists($lampiran->path), 404);

        return Storage::disk('local')->response($lampiran->path, $lampiran->nama, [
            'Content-Type' => $lampiran->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'",
        ]);
    }

    public function foto(User $user): StreamedResponse
    {
        abort_unless($user->foto && Storage::disk('local')->exists($user->foto), 404);

        return Storage::disk('local')->response($user->foto, headers: [
            'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
