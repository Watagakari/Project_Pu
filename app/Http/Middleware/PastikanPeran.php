<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Pemakaian: ->middleware('peran:pic'). Tanpa parameter, semua peran boleh asalkan akunnya aktif. */
class PastikanPeran
{
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->aktif) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            abort_if($request->expectsJson(), 401);

            return redirect()->route('masuk')->with('kabar', 'Akun Anda dinonaktifkan. Hubungi admin Helpdesk.');
        }

        abort_if($peran && ! in_array($user->peran(), $peran, true), 403);

        return $next($request);
    }
}
